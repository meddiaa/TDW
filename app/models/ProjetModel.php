<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Modèle métier des projets universitaires, des membres d'équipes et des propositions initiales.
 */
class ProjetModel extends Model
{
    /**
     * Récupère les membres des équipes de projets non confidentiels et non archivés,
     * ordonnés pour permettre la fusion des cellules communes (projet, grade, rôle) dans TableView (Objectif 1.5).
     */
    public function listerMembresEquipesPublics(array $filtres = []): array
    {
        $conditions = [
            'p.archived_at IS NULL',
            'p.est_confidentiel = 0',
        ];
        $params = [];

        if (!empty($filtres['filtre_prog'])) {
            $conditions[] = 'LOWER(pf.code) = LOWER(:prog)';
            $params[':prog'] = (string) $filtres['filtre_prog'];
        }
        if (!empty($filtres['portee'])) {
            $conditions[] = 'LOWER(po.code) = LOWER(:portee)';
            $params[':portee'] = (string) $filtres['portee'];
        }
        if (!empty($filtres['nature'])) {
            $conditions[] = 'LOWER(na.code) = LOWER(:nature)';
            $params[':nature'] = (string) $filtres['nature'];
        }

        $whereSql = implode(' AND ', $conditions);

        return $this->fetchAll(
            "SELECT p.id_projet, p.code_interne, p.acronyme, p.titre,
                    e.sigle AS etablissement_sigle,
                    COALESCE(pf.nom, 'Programme à préciser') AS programme_nom,
                    po.libelle AS portee_libelle,
                    na.libelle AS nature_libelle,
                    st.libelle AS statut_libelle, st.couleur_badge,
                    mp.id_membre,
                    COALESCE(mp.nom_complet, '—') AS nom_complet,
                    COALESCE(mp.grade, '—') AS grade,
                    COALESCE(mp.role_projet, '—') AS role_projet,
                    COALESCE(mp.etablissement_origine, e.sigle) AS etablissement_origine
             FROM projet p
             LEFT JOIN membre_projet mp ON mp.id_projet = p.id_projet AND mp.archived_at IS NULL
             INNER JOIN etablissement e ON e.id_etablissement = p.id_etablissement
             INNER JOIN portee_projet po ON po.id_portee = p.id_portee
             INNER JOIN nature_projet na ON na.id_nature = p.id_nature
             INNER JOIN statut_projet st ON st.id_statut = p.id_statut
             LEFT JOIN programme_financement pf ON pf.id_programme = p.id_programme AND (p.est_confidentiel=0 OR p.officiellement_assigne=1)
             WHERE {$whereSql}
             ORDER BY p.id_projet ASC, mp.grade ASC, mp.role_projet ASC, mp.ordre_affichage ASC",
            $params
        );
    }

    /**
     * Liste publique des projets non confidentiels enrichis avec leurs équipes et partenaires.
     */
    public function listerProjetsPublics(): array
    {
        $projets = $this->fetchAll(
            "SELECT p.id_projet, p.code_interne, p.acronyme, p.titre, p.resume,
                    p.date_intention, p.date_soumission,
                    e.sigle AS etablissement_sigle, e.nom AS etablissement_nom,
                    pf.code AS programme_code, pf.nom AS programme_nom,
                    po.code AS portee_code, po.libelle AS portee_libelle,
                    na.code AS nature_code, na.libelle AS nature_libelle,
                    st.code AS statut_code, st.libelle AS statut_libelle, st.couleur_badge
             FROM projet p
             INNER JOIN etablissement e ON e.id_etablissement = p.id_etablissement
             INNER JOIN portee_projet po ON po.id_portee = p.id_portee
             INNER JOIN nature_projet na ON na.id_nature = p.id_nature
             INNER JOIN statut_projet st ON st.id_statut = p.id_statut
             LEFT JOIN programme_financement pf ON pf.id_programme = p.id_programme
             WHERE p.archived_at IS NULL AND p.est_confidentiel = 0
             ORDER BY COALESCE(p.date_soumission, p.date_intention) DESC, p.id_projet DESC"
        );
        if (!$projets) {
            return [];
        }

        $membresRows = $this->fetchAll(
            "SELECT mp.id_projet, mp.nom_complet, mp.role_projet
             FROM membre_projet mp
             INNER JOIN projet p ON p.id_projet = mp.id_projet
             WHERE mp.archived_at IS NULL AND p.archived_at IS NULL AND p.est_confidentiel = 0
             ORDER BY mp.ordre_affichage ASC, mp.id_membre ASC"
        );
        $partenairesRows = $this->fetchAll(
            "SELECT pp.id_projet, pa.nom
             FROM projet_partenaire pp
             INNER JOIN partenaire pa ON pa.id_partenaire = pp.id_partenaire
             INNER JOIN projet p ON p.id_projet = pp.id_projet
             WHERE pp.archived_at IS NULL AND pa.archived_at IS NULL AND p.archived_at IS NULL AND p.est_confidentiel = 0
             ORDER BY pa.nom ASC"
        );

        $membresParProjet = [];
        foreach ($membresRows as $row) {
            $membresParProjet[(int) $row['id_projet']][] = (string) $row['nom_complet'];
        }
        $partenairesParProjet = [];
        foreach ($partenairesRows as $row) {
            $partenairesParProjet[(int) $row['id_projet']][] = (string) $row['nom'];
        }

        foreach ($projets as &$p) {
            $id = (int) $p['id_projet'];
            $p['membres_liste'] = $membresParProjet[$id] ?? [];
            $p['partenaires_liste'] = $partenairesParProjet[$id] ?? [];
        }
        unset($p);

        return $projets;
    }

    /**
     * Liste synthétique des projets pour le tableau de suivi (filtré selon l'espace ou public).
     */
    public function listerProjetsSynthese(array $options = []): array
    {
        $conditions = [];
        $params = [];

        if (empty($options['include_archived'])) {
            $conditions[] = 'p.archived_at IS NULL';
        }

        if (!empty($options['public_only'])) {
            $conditions[] = 'p.est_confidentiel = 0';
        }
        if (!empty($options['id_porteur'])) {
            $conditions[] = 'p.id_porteur = :id_porteur';
            $params[':id_porteur'] = (int) $options['id_porteur'];
        }
        if (array_key_exists('id_etablissement', $options)) {
            $conditions[] = 'p.id_etablissement = :id_etab';
            $params[':id_etab'] = (int) $options['id_etablissement'];
        }

        $whereSql = implode(' AND ', $conditions);

        return $this->fetchAll(
            "SELECT p.id_projet, p.code_interne, p.titre, p.acronyme,
                    p.est_confidentiel, p.officiellement_assigne, p.budget_estime, p.devise,
                    p.date_intention, p.date_soumission, p.date_decision_attendue, p.created_at, p.archived_at,
                    po.libelle AS portee_libelle,
                    na.libelle AS nature_libelle, na.budget_requis AS nature_budget_requis,
                    e.sigle AS etablissement_sigle, e.nom AS etablissement_nom,
                    CONCAT(u.prenom, ' ', u.nom) AS porteur_nom,
                    COALESCE(pf.nom, 'Non rattaché') AS programme_nom,
                    COALESCE(ap.intitule, '—') AS appel_intitule,
                    CASE WHEN ap.date_cloture IS NOT NULL AND ap.date_cloture >= CURDATE() THEN 1 ELSE 0 END AS appel_ouvert,
                    st.code AS statut_code, st.libelle AS statut_libelle, st.couleur_badge
             FROM projet p
             INNER JOIN portee_projet po ON po.id_portee = p.id_portee
             INNER JOIN nature_projet na ON na.id_nature = p.id_nature
             INNER JOIN etablissement e ON e.id_etablissement = p.id_etablissement
             INNER JOIN utilisateur u ON u.id_utilisateur = p.id_porteur
             INNER JOIN statut_projet st ON st.id_statut = p.id_statut
             LEFT JOIN programme_financement pf ON pf.id_programme = p.id_programme AND (p.est_confidentiel=0 OR p.officiellement_assigne=1)
             LEFT JOIN appel_projet ap ON ap.id_appel = p.id_appel AND (p.est_confidentiel=0 OR p.officiellement_assigne=1)
             WHERE " . ($conditions ? implode(' AND ', $conditions) : '1 = 1') . "
             ORDER BY appel_ouvert DESC, p.created_at DESC, p.id_projet DESC",
            $params
        );
    }

    /**
     * Enregistre une nouvelle proposition ou intention depuis le formulaire porteur (Objectif 1.4 & Objectif 7).
     * Gère : idée confidentielle, brouillon vs soumission directe, dédoublonnage partenaire, besoin, membre et document.
     */
    public function creerPropositionInitiale(array $data, array $porteur, ?array $fichierDocument = null): array
    {
        $estConfidentiel = !empty($data['est_confidentiel']);
        $actionSoumission = ($data['action_depot'] ?? 'brouillon') === 'soumettre' && !$estConfidentiel;

        if ($estConfidentiel) {
            $statutCode = 'intention';
            $modeDeclaration = 'intention';
        } elseif ($actionSoumission) {
            $statutCode = 'soumis';
            $modeDeclaration = 'direct_soumission';
        } else {
            $statutCode = !empty($data['en_tant_qu_intention']) ? 'intention' : 'brouillon';
            $modeDeclaration = ($statutCode === 'intention') ? 'intention' : 'direct_projet';
        }

        $idStatut = (int) $this->fetchScalar(
            'SELECT id_statut FROM statut_projet WHERE code = :code LIMIT 1',
            [':code' => $statutCode]
        );

        // Le verrou du dépôt ne prend effet qu'après l'ajout de ses pièces initiales.
        $statutInitial = $actionSoumission
            ? (int) $this->fetchScalar("SELECT id_statut FROM statut_projet WHERE code = 'brouillon'")
            : $idStatut;
        $idEtab = (int) ($porteur['id_etablissement'] ?? 0);
        $sigleEtab = $this->fetchScalar(
            'SELECT sigle FROM etablissement WHERE id_etablissement = :id AND archived_at IS NULL',
            [':id' => $idEtab]
        );
        if (!$sigleEtab) throw new InvalidArgumentException('Établissement indisponible.');

        // Le numéro définitif est attribué par MySQL, même en cas de dépôts simultanés.
        $codeInterne = 'TMP-' . bin2hex(random_bytes(12));
        $this->db->beginTransaction();

        try {
            $this->executeStatement(
                'INSERT INTO projet
                    (code_interne, titre, acronyme, resume, id_portee, id_nature,
                     id_programme, id_appel, id_etablissement, id_porteur, id_statut,
                     est_confidentiel, officiellement_assigne, mode_declaration,
                     budget_estime, devise, date_intention, date_soumission)
                 VALUES
                    (:code, :titre, :acronyme, :resume, :id_portee, :id_nature,
                     :id_prog, :id_appel, :id_etab, :id_porteur, :id_statut,
                     :confidentiel, :assigne, :mode_decl,
                     :budget, :devise, :date_intention, :date_soum)',
                [
                    ':code' => $codeInterne,
                    ':titre' => $data['titre'],
                    ':acronyme' => $data['acronyme'] !== '' ? $data['acronyme'] : null,
                    ':resume' => (!$estConfidentiel && $data['resume'] !== '') ? $data['resume'] : null,
                    ':id_portee' => (int) $data['id_portee'],
                    ':id_nature' => (int) $data['id_nature'],
                    ':id_prog' => !empty($data['id_programme']) ? (int) $data['id_programme'] : null,
                    ':id_appel' => !empty($data['id_appel']) ? (int) $data['id_appel'] : null,
                    ':id_etab' => $idEtab,
                    ':id_porteur' => (int) $porteur['id_utilisateur'],
                    ':id_statut' => $statutInitial,
                    ':confidentiel' => $estConfidentiel ? 1 : 0,
                    ':assigne' => $estConfidentiel ? 0 : 1,
                    ':mode_decl' => $modeDeclaration,
                    ':budget' => (!$estConfidentiel && $data['budget_estime'] !== '') ? (string) $data['budget_estime'] : null,
                    ':devise' => $data['devise'] ?: 'DZD',
                    ':date_intention' => $actionSoumission ? ($data['date_soumission'] ?: date('Y-m-d')) : date('Y-m-d'),
                    ':date_soum' => $actionSoumission ? ($data['date_soumission'] ?: date('Y-m-d')) : null,
                ]
            );

            $idProjet = $this->lastInsertId();

            // Ajout automatique du porteur comme premier membre de l'équipe du projet
            $nomCompletPorteur = trim(($porteur['grade'] ? $porteur['grade'] . ' ' : '') . $porteur['prenom'] . ' ' . $porteur['nom']);
            $this->executeStatement(
                'INSERT INTO membre_projet
                    (id_projet, id_utilisateur, nom_complet, grade, role_projet, etablissement_origine, ordre_affichage)
                 VALUES
                    (:id_projet, :id_user, :nom_complet, :grade, :role_projet, :etab_orig, 1)',
                [
                    ':id_projet' => $idProjet,
                    ':id_user' => (int) $porteur['id_utilisateur'],
                    ':nom_complet' => $nomCompletPorteur,
                    ':grade' => $porteur['grade'] ?: 'Enseignant-Chercheur',
                    ':role_projet' => 'Porteur du projet',
                    ':etab_orig' => $sigleEtab,
                ]
            );

            // Association d'un partenaire international avec dédoublonnage strict (Volet 6 : n'ajouter que s'il n'existe pas)
            if (!$estConfidentiel && !empty($data['partenaire_nom']) && !empty($data['partenaire_id_pays'])) {
                $idPartenaire = $this->trouverOuCreerPartenaire(
                    (string) $data['partenaire_nom'],
                    (int) $data['partenaire_id_pays'],
                    $data['partenaire_ville'], $data['etablissement_associe']
                );
                $this->executeStatement(
                    'INSERT INTO projet_partenaire (id_projet, id_partenaire, role_partenaire)
                     VALUES (:id_projet, :id_part, :role_part)',
                    [
                        ':id_projet' => $idProjet,
                        ':id_part' => $idPartenaire,
                        ':role_part' => 'Partenaire international pressenti',
                    ]
                );
            }

            if (!$estConfidentiel && $data['id_type_besoin'] !== '') {
                $this->demanderAccompagnement($idProjet, (int) $porteur['id_utilisateur'],
                    (int) $data['id_type_besoin'], $data['besoin_description'], $data['priorite']);
            }

            // Pièce jointe éventuelle
            if ($fichierDocument !== null) {
                (new DocumentModel())->joindre($idProjet, (int) $porteur['id_utilisateur'], $fichierDocument);
            }

            $codeInterne = sprintf('PRJ-%s-%s-%02d', date('Y'), strtoupper(mb_substr($sigleEtab, 0, 20)), $idProjet);
            $this->executeStatement('UPDATE projet SET code_interne=:code, id_statut=:statut WHERE id_projet=:id',
                [':code' => $codeInterne, ':statut' => $idStatut, ':id' => $idProjet]);

            // Journalisation dans historique_statut
            $commentaireHist = $estConfidentiel
                ? 'Déclaration d\'intention confidentielle (titre et classification uniquement en attente d\'assignation).'
                : ($actionSoumission
                    ? 'Soumission déclarée par le porteur.'
                    : 'Création initiale du dossier par le porteur.');

            $this->executeStatement(
                'INSERT INTO historique_statut (id_projet, id_ancien_statut, id_nouveau_statut, id_auteur, commentaire)
                 VALUES (:id_projet, NULL, :id_nouveau, :id_auteur, :comm)',
                [
                    ':id_projet' => $idProjet,
                    ':id_nouveau' => $idStatut,
                    ':id_auteur' => (int) $porteur['id_utilisateur'],
                    ':comm' => $commentaireHist,
                ]
            );

            $this->db->commit();

            return [
                'id_projet' => $idProjet,
                'code_interne' => $codeInterne,
                'statut_code' => $statutCode,
            ];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * N'ajoute le partenaire international que s'il n'existe pas encore (comparaison normalisée sous utf8mb4_bin).
     */
    private function trouverOuCreerPartenaire(string $nom, int $idPays, string $ville, string $associe): int
    {
        $nomPropre = trim($nom);
        $nomNormalise = FormatHelper::normaliserTexte($nomPropre);

        $existant = $this->fetchOne(
            'SELECT id_partenaire FROM partenaire
             WHERE nom_normalise = :nom_norm AND id_pays = :id_pays
             LIMIT 1',
            [
                ':nom_norm' => $nomNormalise,
                ':id_pays' => $idPays,
            ]
        );

        if ($existant !== null) {
            return (int) $existant['id_partenaire'];
        }

        $this->executeStatement(
            'INSERT INTO partenaire (nom, nom_normalise, id_pays, ville, etablissement_associe, type_partenaire)
             VALUES (:nom, :nom_norm, :id_pays, :ville, :associe, :type_part)',
            [
                ':nom' => $nomPropre,
                ':nom_norm' => $nomNormalise,
                ':id_pays' => $idPays,
                ':ville' => $ville, ':associe' => $associe !== '' ? $associe : null,
                ':type_part' => 'Université',
            ]
        );

        return $this->lastInsertId();
    }

    public static function modifiable(array $p, int $porteur): bool
    {
        return (int) $p['id_porteur'] === $porteur && !$p['archived_at']
            && (!$p['est_confidentiel'] || $p['officiellement_assigne'])
            && ((int) $p['ordre_pipeline'] < 4 || $p['statut_code'] === 'revision_demandee');
    }

    public static function echeance(array $projet, int $jours): ?DateTimeImmutable
    {
        if ($projet['archived_at'] || !in_array($projet['statut_code'], ['soumis', 'evaluation'], true)) {
            return null;
        }
        $base = $projet['date_decision_attendue'] ?: $projet['date_soumission'];
        return (new DateTimeImmutable($base ?: 'today'))->modify("+$jours days");
    }

    public function trouverPourEspace(int $idProjet, array $user): ?array
    {
        $conditions = ['p.id_projet = :id_projet'];
        $params = [':id_projet' => $idProjet];
        $role = (string) ($user['role_code'] ?? '');

        if ($role !== 'porteur') $conditions[] = 'p.archived_at IS NULL';
        if ($role === 'porteur') {
            $conditions[] = 'p.id_porteur = :id_porteur';
            $params[':id_porteur'] = (int) $user['id_utilisateur'];
        } elseif ($role === 'gestionnaire') {
            $conditions[] = 'p.id_etablissement = :id_etablissement';
            $params[':id_etablissement'] = (int) $user['id_etablissement'];
        } elseif (!in_array($role, ['admin', 'ministere'], true)) {
            return null;
        }

        return $this->fetchOne(
            'SELECT p.*, po.libelle AS portee_libelle, na.libelle AS nature_libelle,
                    e.sigle AS etablissement_sigle, e.nom AS etablissement_nom,
                    CONCAT(u.prenom, \' \', u.nom) AS porteur_nom,
                    st.code AS statut_code, st.libelle AS statut_libelle,
                    st.ordre_pipeline, st.verrouille_edition, st.couleur_badge,
                    COALESCE(pf.nom, \'Non rattaché\') AS programme_nom,
                    COALESCE(ap.intitule, \'Non rattaché\') AS appel_intitule
             FROM projet p
             INNER JOIN portee_projet po ON po.id_portee = p.id_portee
             INNER JOIN nature_projet na ON na.id_nature = p.id_nature
             INNER JOIN etablissement e ON e.id_etablissement = p.id_etablissement
             INNER JOIN utilisateur u ON u.id_utilisateur = p.id_porteur
             INNER JOIN statut_projet st ON st.id_statut = p.id_statut
             LEFT JOIN programme_financement pf ON pf.id_programme = p.id_programme AND (p.est_confidentiel=0 OR p.officiellement_assigne=1)
             LEFT JOIN appel_projet ap ON ap.id_appel = p.id_appel AND (p.est_confidentiel=0 OR p.officiellement_assigne=1)
             WHERE ' . implode(' AND ', $conditions) . '
             LIMIT 1',
            $params
        );
    }

    public function nonLues(int $porteur): int
    {
        return (int) $this->fetchScalar('SELECT COUNT(*) FROM historique_statut h JOIN projet p ON p.id_projet=h.id_projet
            WHERE p.id_porteur=:porteur AND p.archived_at IS NULL AND h.masque_porteur_le IS NULL AND h.lu_porteur_le IS NULL',
            ['porteur' => $porteur]);
    }

    public function notifications(int $porteur): array
    {
        return $this->fetchAll("SELECT h.id_historique, p.id_projet, p.titre, s.libelle, h.created_at, h.lu_porteur_le
            FROM historique_statut h JOIN projet p ON p.id_projet=h.id_projet
            JOIN statut_projet s ON s.id_statut=h.id_nouveau_statut
            WHERE p.id_porteur=:porteur AND p.archived_at IS NULL AND h.masque_porteur_le IS NULL
            ORDER BY h.created_at DESC,h.id_historique DESC", ['porteur' => $porteur]);
    }

    public function marquerNotification(int $porteur, int $id, bool $masquer): void
    {
        $champ = $masquer ? 'masque_porteur_le' : 'lu_porteur_le';
        $sql = "UPDATE historique_statut h JOIN projet p ON p.id_projet=h.id_projet
            SET h.$champ=NOW() WHERE p.id_porteur=:porteur AND p.archived_at IS NULL AND h.masque_porteur_le IS NULL";
        $params = ['porteur' => $porteur];
        if ($id > 0) {
            $sql .= ' AND h.id_historique=:id';
            $params['id'] = $id;
        } elseif ($masquer) {
            $sql .= ' AND h.lu_porteur_le IS NOT NULL';
        } else {
            $sql .= ' AND h.lu_porteur_le IS NULL';
        }
        $this->executeStatement($sql, $params);
    }

    public function listerHistorique(int $idProjet): array
    {
        return $this->fetchAll(
            'SELECT h.created_at, h.commentaire,
                    ancien.libelle AS ancien_libelle, nouveau.libelle AS nouveau_libelle,
                    CONCAT(u.prenom, \' \', u.nom) AS auteur_nom
             FROM historique_statut h
             LEFT JOIN statut_projet ancien ON ancien.id_statut = h.id_ancien_statut
             INNER JOIN statut_projet nouveau ON nouveau.id_statut = h.id_nouveau_statut
             INNER JOIN utilisateur u ON u.id_utilisateur = h.id_auteur
             WHERE h.id_projet = :id_projet
             ORDER BY h.created_at ASC, h.id_historique ASC',
            [':id_projet' => $idProjet]
        );
    }

    public function listerMembresProjet(int $idProjet): array
    {
        return $this->fetchAll(
            'SELECT id_membre, id_utilisateur, nom_complet, grade, role_projet, etablissement_origine
             FROM membre_projet WHERE id_projet = :id_projet AND archived_at IS NULL ORDER BY ordre_affichage, id_membre',
            [':id_projet' => $idProjet]
        );
    }

    public function listerPartenairesProjet(int $idProjet): array
    {
        return $this->fetchAll(
            'SELECT p.id_partenaire, p.nom, p.ville, p.etablissement_associe, p.type_partenaire,
                    pp.role_partenaire, pa.nom AS pays_nom, c.nom AS continent_nom
             FROM projet_partenaire pp
             INNER JOIN partenaire p ON p.id_partenaire = pp.id_partenaire
             INNER JOIN pays pa ON pa.id_pays = p.id_pays
             INNER JOIN continent c ON c.id_continent = pa.id_continent
             WHERE pp.id_projet = :projet AND pp.archived_at IS NULL AND p.archived_at IS NULL
             ORDER BY p.nom ASC',
            [':projet' => $idProjet]
        );
    }

    public function ajouterPartenaireAuProjet(int $idProjet, int $idPorteur, string $nom, int $idPays, string $ville, string $role, string $associe): bool
    {
        $projet = $this->fetchOne(
            'SELECT p.id_projet, st.ordre_pipeline, st.code FROM projet p
             INNER JOIN statut_projet st ON st.id_statut = p.id_statut
             WHERE p.id_projet = :projet AND p.id_porteur = :porteur
               AND p.archived_at IS NULL AND (p.est_confidentiel = 0 OR p.officiellement_assigne = 1) LIMIT 1',
            [':projet' => $idProjet, ':porteur' => $idPorteur]
        );
        if ($projet === null || ((int) $projet['ordre_pipeline'] >= 4 && $projet['code'] !== 'revision_demandee')) {
            return false;
        }
        $idPartenaire = $this->trouverOuCreerPartenaire($nom, $idPays, $ville, $associe);
        $this->executeStatement(
            'INSERT INTO projet_partenaire (id_projet, id_partenaire, role_partenaire)
             VALUES (:projet, :partenaire, :role)
             ON DUPLICATE KEY UPDATE role_partenaire = :role_maj, archived_at = NULL',
            [':projet' => $idProjet, ':partenaire' => $idPartenaire, ':role' => $role ?: 'Partenaire scientifique',
                ':role_maj' => $role ?: 'Partenaire scientifique']
        );
        return true;
    }

    public function demanderAccompagnement(int $id, int $porteur, int $type, string $description, string $priorite): void
    {
        if (trim($description) === '' || mb_strlen($description) > 3000 || !in_array($priorite, ['normale', 'haute'], true)) {
            throw new InvalidArgumentException('Précisez le besoin en 3 000 caractères maximum et sa priorité.');
        }
        $ok = $this->executeStatement("INSERT INTO besoin_accompagnement (id_projet, id_type_besoin, description, priorite)
            SELECT p.id_projet, t.id_type_besoin, :description, :priorite
            FROM projet p JOIN type_besoin t ON t.id_type_besoin=:type
            JOIN statut_projet s ON s.id_statut=p.id_statut
            WHERE p.id_projet=:id AND p.id_porteur=:porteur AND p.archived_at IS NULL
              AND (p.est_confidentiel=0 OR p.officiellement_assigne=1)
              AND (s.ordre_pipeline < 4 OR s.code='revision_demandee')",
            [':description' => $description, ':priorite' => $priorite, ':id' => $id, ':porteur' => $porteur, ':type' => $type]);
        if ($ok !== 1) throw new InvalidArgumentException('Dossier ou type de besoin indisponible.');
    }

    public function besoins(int $id): array
    {
        return $this->fetchAll('SELECT t.libelle, b.description, b.priorite FROM besoin_accompagnement b
            JOIN type_besoin t ON t.id_type_besoin = b.id_type_besoin WHERE b.id_projet = :id', [':id' => $id]);
    }

    public function motifs(int $id): array
    {
        return $this->fetchAll('SELECT c.libelle, pc.type_echec FROM projet_cause_echec pc
            JOIN cause_echec c ON c.id_cause = pc.id_cause WHERE pc.id_projet = :id', [':id' => $id]);
    }

    public function listerRetoursExternes(int $idProjet): array
    {
        return $this->fetchAll(
            'SELECT r.*, CONCAT(u.prenom, \' \', u.nom) AS auteur_nom
             FROM retour_externe r INNER JOIN utilisateur u ON u.id_utilisateur = r.saisi_par
             WHERE r.id_projet = :id_projet ORDER BY r.date_retour DESC, r.id_retour DESC',
            [':id_projet' => $idProjet]
        );
    }

    public function assigner(int $id, int $auteur, ?int $etablissement): bool
    {
        $sql = 'UPDATE projet SET officiellement_assigne = 1, assigne_par = :auteur, assigne_le = NOW()
                WHERE id_projet = :id AND est_confidentiel = 1 AND officiellement_assigne = 0
                  AND archived_at IS NULL AND date_soumission IS NULL';
        $params = [':id' => $id, ':auteur' => $auteur];
        if ($etablissement !== null) {
            $sql .= ' AND id_etablissement = :etab';
            $params[':etab'] = $etablissement;
        }
        return $this->executeStatement($sql, $params) === 1;
    }

    public function changerStatut(int $idProjet, int $idAuteur, string $nouveauCode, string $commentaire, int $cause, string $issue): bool
    {
        $transitions = [
            'intention' => ['brouillon', 'abandonne'],
            'brouillon' => ['preparation', 'abandonne'],
            'preparation' => ['soumis', 'abandonne'],
            'soumis' => ['evaluation'],
            'revision_demandee' => ['preparation'],
        ];
        $this->db->beginTransaction();
        try {
            $projet = $this->fetchOne(
                'SELECT p.*, st.code AS ancien_code
                 FROM projet p INNER JOIN statut_projet st ON st.id_statut = p.id_statut
                 WHERE p.id_projet = :id AND p.id_porteur = :auteur AND p.archived_at IS NULL
                   AND (p.est_confidentiel = 0 OR p.officiellement_assigne = 1) FOR UPDATE',
                [':id' => $idProjet, ':auteur' => $idAuteur]
            );
            if ($projet === null || !in_array($nouveauCode, $transitions[$projet['ancien_code']] ?? [], true)) {
                $this->db->rollBack();
                return false;
            }
            if ($nouveauCode === 'abandonne') {
                if ($projet['date_soumission'] || !in_array($issue, ['abandon', 'non_soumission'], true)
                    || !$this->ajouterCause($idProjet, $cause, $issue, $commentaire)) {
                    $this->db->rollBack();
                    return false;
                }
            }
            if ($nouveauCode === 'soumis' && (new ReferentielModel())->erreurProjet($projet, true)) {
                $this->db->rollBack();
                return false;
            }
            $idNouveau = (int) $this->fetchScalar(
                'SELECT id_statut FROM statut_projet WHERE code = :code LIMIT 1',
                [':code' => $nouveauCode]
            );
            // Les retours des dépôts précédents restent dans l’historique.
            $dates = '';
            if ($nouveauCode === 'soumis') {
                $dates = ', date_soumission = CURRENT_DATE, date_decision = NULL,
                    date_decision_attendue = CASE WHEN date_decision_attendue >= CURRENT_DATE
                        THEN date_decision_attendue ELSE NULL END';
            }
            $this->executeStatement(
                'UPDATE projet SET id_statut = :id_statut' . $dates . ' WHERE id_projet = :id_projet',
                [':id_statut' => $idNouveau, ':id_projet' => $idProjet]
            );
            $this->executeStatement(
                'INSERT INTO historique_statut
                    (id_projet, id_ancien_statut, id_nouveau_statut, id_auteur, commentaire)
                 VALUES (:projet, :ancien, :nouveau, :auteur, :commentaire)',
                [':projet' => $idProjet, ':ancien' => (int) $projet['id_statut'],
                 ':nouveau' => $idNouveau, ':auteur' => $idAuteur, ':commentaire' => $commentaire]
            );
            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    public function mettreAJourDetails(int $idProjet, int $idPorteur, array $data): bool
    {
        $editable = $this->fetchOne(
            'SELECT p.id_projet FROM projet p INNER JOIN statut_projet st ON st.id_statut = p.id_statut
             WHERE p.id_projet = :projet AND p.id_porteur = :porteur
               AND p.archived_at IS NULL AND (p.est_confidentiel = 0 OR p.officiellement_assigne = 1)
               AND (st.ordre_pipeline < 4 OR st.code = :revision) LIMIT 1',
            [':projet' => $idProjet, ':porteur' => $idPorteur, ':revision' => 'revision_demandee']
        );
        if ($editable === null) {
            return false;
        }
        $this->executeStatement(
            'UPDATE projet p INNER JOIN statut_projet st ON st.id_statut = p.id_statut
             SET p.titre = :titre, p.acronyme = :acronyme, p.resume = :resume,
                 p.id_portee = :portee, p.id_nature = :nature, p.id_programme = :programme,
                 p.id_appel = :appel, p.budget_estime = :budget, p.devise = :devise,
                 p.date_decision_attendue = :decision_attendue, p.date_debut = :debut,
                 p.date_fin = :fin
             WHERE p.id_projet = :projet AND p.id_porteur = :porteur
               AND p.archived_at IS NULL AND (p.est_confidentiel = 0 OR p.officiellement_assigne = 1)
               AND (st.ordre_pipeline < 4 OR st.code = :revision)',
            [':titre' => $data['titre'], ':acronyme' => $data['acronyme'] !== '' ? $data['acronyme'] : null,
             ':resume' => $data['resume'] !== '' ? $data['resume'] : null, ':portee' => (int) $data['id_portee'],
             ':nature' => (int) $data['id_nature'], ':programme' => $data['id_programme'] !== '' ? (int) $data['id_programme'] : null,
             ':appel' => $data['id_appel'] !== '' ? (int) $data['id_appel'] : null,
             ':budget' => $data['budget_estime'] !== '' ? $data['budget_estime'] : null, ':devise' => $data['devise'],
             ':decision_attendue' => $data['date_decision_attendue'] !== '' ? $data['date_decision_attendue'] : null,
             ':debut' => $data['date_debut'] !== '' ? $data['date_debut'] : null,
             ':fin' => $data['date_fin'] !== '' ? $data['date_fin'] : null,
             ':projet' => $idProjet, ':porteur' => $idPorteur, ':revision' => 'revision_demandee']
        );
        return true;
    }

    public function archiver(int $idProjet, int $idPorteur, bool $restaurer = false): bool
    {
        $date = $restaurer ? 'NULL' : 'NOW()';
        return $this->executeStatement(
            "UPDATE projet p INNER JOIN statut_projet s ON s.id_statut = p.id_statut
             SET p.archived_at = $date
             WHERE p.id_projet = :projet AND p.id_porteur = :porteur
               AND p.date_soumission IS NULL AND s.code IN ('intention', 'brouillon', 'preparation')",
            [':projet' => $idProjet, ':porteur' => $idPorteur]
        ) === 1;
    }

    private function ajouterCause(int $projet, int $cause, string $type, string $motif): bool
    {
        return $this->executeStatement("INSERT INTO projet_cause_echec
            (id_projet, id_cause, type_echec, precision_motif)
            SELECT :projet, id_cause, :type, :motif FROM cause_echec
            WHERE id_cause=:cause AND categorie IN (:categorie, 'les_deux')",
            [':projet' => $projet, ':type' => $type, ':motif' => $motif, ':cause' => $cause,
             ':categorie' => $type === 'refus' ? 'refus' : 'non_soumission']) === 1;
    }

    public function enregistrerRetour(
        int $idProjet,
        int $idAuteur,
        string $decision,
        string $organisme,
        string $dateRetour,
        string $motif,
        string $commentaires,
        string $recommandations,
        bool $relaisGestionnaire,
        int $cause
    ): bool {
        if (!in_array($decision, ['acceptation', 'revision', 'refus'], true)) {
            return false;
        }
        $codeStatut = ['acceptation' => 'accepte', 'revision' => 'revision_demandee', 'refus' => 'refuse'][$decision];
        $this->db->beginTransaction();
        try {
            $projet = $this->fetchOne(
                'SELECT p.id_statut FROM projet p INNER JOIN statut_projet s ON s.id_statut = p.id_statut
                 WHERE p.id_projet = :projet AND p.archived_at IS NULL AND s.code IN (\'soumis\', \'evaluation\') FOR UPDATE',
                [':projet' => $idProjet]
            );
            if ($projet === null) {
                $this->db->rollBack();
                return false;
            }
            if ($decision === 'refus' && !$this->ajouterCause($idProjet, $cause, 'refus', $motif)) {
                $this->db->rollBack();
                return false;
            }
            $idNouveau = (int) $this->fetchScalar('SELECT id_statut FROM statut_projet WHERE code = :code', [':code' => $codeStatut]);
            $this->executeStatement(
                'INSERT INTO retour_externe
                    (id_projet, decision, organisme_externe, date_retour, motif_refus,
                     commentaires_evaluateurs, recommandations, saisi_par, saisi_par_relais_gestionnaire)
                 VALUES (:projet, :decision, :organisme, :date_retour, :motif, :commentaires,
                         :recommandations, :auteur, :relais)',
                [':projet' => $idProjet, ':decision' => $decision, ':organisme' => $organisme,
                 ':date_retour' => $dateRetour, ':motif' => $motif !== '' ? $motif : null,
                 ':commentaires' => $commentaires !== '' ? $commentaires : null,
                 ':recommandations' => $recommandations !== '' ? $recommandations : null,
                 ':auteur' => $idAuteur, ':relais' => $relaisGestionnaire ? 1 : 0]
            );
            $this->executeStatement('UPDATE projet SET id_statut = :nouveau, date_decision = :date_decision WHERE id_projet = :projet', [
                ':nouveau' => $idNouveau, ':date_decision' => $dateRetour, ':projet' => $idProjet,
            ]);
            $this->executeStatement(
                'INSERT INTO historique_statut
                    (id_projet, id_ancien_statut, id_nouveau_statut, id_auteur, commentaire)
                 VALUES (:projet, :ancien, :nouveau, :auteur, :commentaire)',
                [':projet' => $idProjet, ':ancien' => (int) $projet['id_statut'], ':nouveau' => $idNouveau,
                 ':auteur' => $idAuteur, ':commentaire' => 'Retour externe enregistré : ' . $decision . '.']
            );
            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }
}
