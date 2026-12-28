<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Modèle de gestion des comptes utilisateurs :
 * - Authentification (admin/admin, user/user, gestionnaires ESI/ESTIN/USTHB, ministère)
 * - Inscription réservée aux domaines institutionnels (blocage Gmail/Yahoo/Outlook + liste blanche admin)
 * - Les demandes sont approuvées par l'administration avant la première connexion
 * - Le délai d'expiration automatique des demandes est désactivé temporairement
 */
class UtilisateurModel extends Model
{
    private const PUBLIC_PROVIDERS_PREFIXES = [
        'gmail.',
        'googlemail.',
        'yahoo.',
        'outlook.',
        'hotmail.',
        'live.',
        'msn.',
        'icloud.',
        'me.com',
        'proton.',
        'protonmail.',
        'aol.',
        'gmx.',
        'yandex.',
        'mail.com',
    ];

    /**
     * Ancien point d'extension de la purge. Il reste désactivé pendant la validation manuelle.
     */
    public function purgerComptesNonConfirmesExpirant(): int
    {
        // Expiration automatique d?sactiv?e temporairement. L'administrateur confirme les demandes.
        return 0;
    }

    /**
     * Recherche un utilisateur par login ou adresse électronique (insensible à la casse malgré utf8mb4_bin).
     */
    public function trouverParIdentifiantOuEmail(string $identifiant): ?array
    {
        $norm = FormatHelper::normaliserTexte($identifiant);
        if ($norm === '') {
            return null;
        }

        return $this->fetchOne(
            'SELECT u.*, r.code AS role_code, r.libelle AS role_libelle,
                    e.sigle AS etablissement_sigle, e.nom AS etablissement_nom
             FROM utilisateur u
             INNER JOIN role r ON r.id_role = u.id_role
             LEFT JOIN etablissement e ON e.id_etablissement = u.id_etablissement
             WHERE LOWER(u.login) = :id_login OR LOWER(u.email) = :id_email
             LIMIT 1',
            [
                ':id_login' => $norm,
                ':id_email' => $norm,
            ]
        );
    }

    public function trouverParId(int $idUtilisateur): ?array
    {
        return $this->fetchOne(
            'SELECT u.*, r.code AS role_code, r.libelle AS role_libelle,
                    e.sigle AS etablissement_sigle, e.nom AS etablissement_nom
             FROM utilisateur u
             INNER JOIN role r ON r.id_role = u.id_role
             LEFT JOIN etablissement e ON e.id_etablissement = u.id_etablissement
             WHERE u.id_utilisateur = :id
             LIMIT 1',
            [':id' => $idUtilisateur]
        );
    }

    /**
     * Vérifie qu'une adresse électronique appartient à un domaine institutionnel autorisé
     * et n'appartient pas à un fournisseur grand public (Gmail, Yahoo, Outlook, etc.).
     */
    public function verifierDomaineInstitutionnel(string $email): array
    {
        $parts = explode('@', strtolower(trim($email)));
        if (count($parts) !== 2 || $parts[1] === '') {
            return [
                'valide' => false,
                'message' => 'Adresse électronique mal formée.',
                'id_etablissement' => null,
            ];
        }

        $domaine = $parts[1];

        // 1. Blocage immédiat des fournisseurs de messagerie personnels courants
        foreach (self::PUBLIC_PROVIDERS_PREFIXES as $prefix) {
            if (str_starts_with($domaine, $prefix) || $domaine === rtrim($prefix, '.')) {
                return [
                    'valide' => false,
                    'message' => sprintf(
                        'Le domaine personnel « %s » est refusé. L\'inscription est réservée aux adresses académiques institutionnelles.',
                        $domaine
                    ),
                    'id_etablissement' => null,
                ];
            }
        }

        // 2. Vérification dans la table administrable domaine_email (liste noire explicite)
        $interdit = $this->fetchOne(
            'SELECT id_domaine FROM domaine_email
             WHERE LOWER(domaine) = :domaine AND type_regle = :regle AND actif = 1
             LIMIT 1',
            [
                ':domaine' => $domaine,
                ':regle' => 'interdit',
            ]
        );

        if ($interdit !== null) {
            return [
                'valide' => false,
                'message' => sprintf(
                    'Le domaine « %s » figure dans la liste des domaines exclus par l\'administration.',
                    $domaine
                ),
                'id_etablissement' => null,
            ];
        }

        // 3. Vérification dans la liste des domaines institutionnels acceptés par l'administrateur
        $autorise = $this->fetchOne(
            'SELECT id_domaine, id_etablissement, domaine
             FROM domaine_email
             WHERE actif = 1
               AND type_regle = :regle
               AND (LOWER(domaine) = :domaine_exact OR :domaine_sous LIKE CONCAT(\'%.\', LOWER(domaine)))
             ORDER BY CHAR_LENGTH(domaine) DESC
             LIMIT 1',
            [
                ':regle' => 'autorise',
                ':domaine_exact' => $domaine,
                ':domaine_sous' => $domaine,
            ]
        );

        if ($autorise === null) {
            return [
                'valide' => false,
                'message' => sprintf(
                    'Le domaine « %s » n\'est pas encore répertorié parmi les domaines institutionnels acceptés. Contactez l\'administrateur national.',
                    $domaine
                ),
                'id_etablissement' => null,
            ];
        }

        return [
            'valide' => true,
            'message' => 'Domaine institutionnel valide.',
            'id_etablissement' => $autorise['id_etablissement'] !== null ? (int) $autorise['id_etablissement'] : null,
        ];
    }

    public function loginExiste(string $login): bool
    {
        $count = (int) $this->fetchScalar(
            'SELECT COUNT(*) FROM utilisateur WHERE LOWER(login) = :login',
            [':login' => FormatHelper::normaliserTexte($login)]
        );
        return $count > 0;
    }

    public function emailExiste(string $email): bool
    {
        $count = (int) $this->fetchScalar(
            'SELECT COUNT(*) FROM utilisateur WHERE LOWER(email) = :email',
            [':email' => FormatHelper::normaliserTexte($email)]
        );
        return $count > 0;
    }

    /**
     * Crée un nouveau compte chercheur (porteur) en attente d'approbation administrative.
     */
    public function creerCompteChercheur(array $data): array
    {
        $idRolePorteur = (int) $this->fetchScalar(
            'SELECT id_role FROM role WHERE code = :code LIMIT 1',
            [':code' => 'porteur']
        );

        $passwordHash = password_hash((string) $data['mot_de_passe'], PASSWORD_BCRYPT);

        $this->executeStatement(
            'INSERT INTO utilisateur
                (login, email, mot_de_passe, nom, prenom, grade, id_role, id_etablissement,
                 email_confirme_le, token_confirmation, statut_adhesion, actif)
             VALUES
                (:login, :email, :mdp, :nom, :prenom, :grade, :id_role, :id_etab,
                 NOW(), NULL, :statut_adh, 1)',
            [
                ':login' => strtolower(trim((string) $data['login'])),
                ':email' => strtolower(trim((string) $data['email'])),
                ':mdp' => $passwordHash,
                ':nom' => trim((string) $data['nom']),
                ':prenom' => trim((string) $data['prenom']),
                ':grade' => trim((string) $data['grade']),
                ':id_role' => $idRolePorteur,
                ':id_etab' => (int) $data['id_etablissement'],
                ':statut_adh' => 'en_attente',
            ]
        );

        return [
            'id_utilisateur' => $this->lastInsertId(),
            'token' => '',
        ];
    }

    /**
     * Conserve la compatibilité avec les anciens liens de confirmation.
     */
    public function confirmerEmailParToken(string $token): array
    {

        $cleanToken = trim($token);
        if ($cleanToken === '' || strlen($cleanToken) < 16) {
            return ['succes' => false, 'message' => 'Lien de confirmation invalide.'];
        }

        $user = $this->fetchOne(
            'SELECT id_utilisateur, prenom, nom, email, email_confirme_le
             FROM utilisateur
             WHERE actif = 1 AND archived_at IS NULL AND token_confirmation = :token
             LIMIT 1',
            [':token' => $cleanToken]
        );

        if ($user === null) {
            return [
                'succes' => false,
                'message' => 'Ce lien de confirmation est invalide ou déjà utilisé.',
            ];
        }

        $this->executeStatement(
            'UPDATE utilisateur
             SET email_confirme_le = NOW(), token_confirmation = NULL
             WHERE id_utilisateur = :id',
            [':id' => (int) $user['id_utilisateur']]
        );

        return [
            'succes' => true,
            'message' => sprintf(
                'Adresse électronique confirmée pour %s %s. Votre adhésion est désormais transmise au gestionnaire de votre établissement pour approbation.',
                $user['prenom'],
                $user['nom']
            ),
        ];
    }

    public function getDomainesAutorises(): array
    {
        return $this->fetchAll(
            'SELECT de.domaine, e.sigle AS etablissement_sigle, e.nom AS etablissement_nom
             FROM domaine_email de
             LEFT JOIN etablissement e ON e.id_etablissement = de.id_etablissement
             WHERE de.type_regle = :regle AND de.actif = 1
             ORDER BY de.domaine ASC',
            [':regle' => 'autorise']
        );
    }

    /**
     * Liste les chercheurs ayant confirmé leur courriel et en attente d'approbation par leur établissement.
     */
    public function listerAdhesionsEnAttente(?int $idEtablissement = null): array
    {
        $sql = 'SELECT u.id_utilisateur, u.login, u.email, u.nom, u.prenom, u.grade,
                       u.email_confirme_le, u.created_at, u.statut_adhesion,
                       e.id_etablissement, e.sigle AS etablissement_sigle, e.nom AS etablissement_nom
                FROM utilisateur u
                INNER JOIN role r ON r.id_role = u.id_role
                LEFT JOIN etablissement e ON e.id_etablissement = u.id_etablissement
                WHERE r.code = :role_code
                  AND u.actif = 1 AND u.archived_at IS NULL
                  AND u.statut_adhesion = :statut';

        $params = [
            ':role_code' => 'porteur',
            ':statut' => 'en_attente',
        ];

        if ($idEtablissement !== null) {
            $sql .= ' AND u.id_etablissement = :id_etab';
            $params[':id_etab'] = $idEtablissement;
        }

        $sql .= ' ORDER BY u.created_at ASC';
        return $this->fetchAll($sql, $params);
    }

    /**
     * Approuve ou refuse l'adhésion d'un chercheur à son établissement.
     */
    public function statuerAdhesion(
        int $idUtilisateurCible,
        string $nouveauStatut,
        int $idApprobateur,
        ?int $idEtablissementGestionnaire = null
    ): bool {
        if (!in_array($nouveauStatut, ['approuvee', 'refusee'], true)) {
            return false;
        }

        $sql = 'UPDATE utilisateur
                SET statut_adhesion = :statut,
                    approuve_par = :approbateur,
                    approuve_le = NOW()
                WHERE id_utilisateur = :id_cible AND actif = 1 AND archived_at IS NULL
                  AND statut_adhesion = \'en_attente\'';

        $params = [
            ':statut' => $nouveauStatut,
            ':approbateur' => $idApprobateur,
            ':id_cible' => $idUtilisateurCible,
        ];

        if ($idEtablissementGestionnaire !== null) {
            $sql .= ' AND id_etablissement = :id_etab';
            $params[':id_etab'] = $idEtablissementGestionnaire;
        }

        return $this->executeStatement($sql, $params) > 0;
    }
}
