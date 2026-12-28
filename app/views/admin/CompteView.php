<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class CompteView extends GestionView
{
    public function __construct(private array $filtres) {}

    private const ROLES = ['gestionnaire' => 'Gestionnaire', 'ministere' => 'Ministère',
        'porteur' => 'Chercheur', 'admin' => 'Administrateur'];

    public function formulaire(array $context, array $user, array $etabs, bool $profil): void
    {
        $id = (int) ($user['id_utilisateur'] ?? 0);
        $titre = $profil ? 'Mon compte' : ($id ? 'Modifier le compte' : 'Nouvel utilisateur');
        $url = $profil ? self::url('compte') : self::url('compte', 'edition', ['id' => $id] + $this->filtres);
        $retour = $profil ? Auth::dashboardUrl() : self::url('compte', 'liste', $this->filtres);
        $fixe = in_array($user['login'] ?? '', ['admin','user'], true);
        $html = self::debut($url) . '<h2>Identité</h2>';
        foreach (['prenom' => 'Prénom', 'nom' => 'Nom', 'grade' => 'Grade ou fonction'] as $cle => $label) {
            $html .= self::champ($cle, $label, $user[$cle] ?? '', 'text', $cle !== 'grade');
        }
        if ($id) {
            $html .= self::champ('photo', 'Photo de profil', $user['photo'], 'image', false);
            if ($user['photo']) $html .= '<label><input type="checkbox" name="retirer_photo"> Retirer la photo</label>';
        }
        if ($id && ($profil || $fixe || $user['role_code'] === 'porteur')) {
            $html .= '<p class="gestion-large">' . self::e($user['email']) . ' · ' . self::e($user['role_libelle'])
                . ' · ' . self::e($user['etablissement_sigle'] ?: 'National') . '</p>';
        } else {
            $roles = self::ROLES;
            if ($id) unset($roles['porteur']);
            $html .= self::champ('email', 'Adresse électronique', $user['email'] ?? '', 'email')
                . self::champ('role', 'Type de compte', $user['role_code'] ?? 'gestionnaire', 'select', true, $roles)
                . self::champ('id_etablissement', 'Établissement', $user['id_etablissement'] ?? '', 'select', false,
                    ['' => 'Sélectionner'] + array_column($etabs, 'sigle', 'id_etablissement'))
                . ($id ? '<p class="gestion-large">Pour modifier le rôle, le rattachement ou le courriel, confirmez avec votre mot de passe.</p>'
                    : '<p class="gestion-large">Les chercheurs doivent confirmer leur adresse sous 24 h et obtenir l’accord de leur établissement.</p>');
        }
        $html .= '<h2>Connexion</h2>';
        if ($fixe) {
            $html .= '<p class="gestion-large">Le compte protégé <strong>' . self::e($user['login'])
                . '</strong> conserve son identifiant et son mot de passe.</p>'
                . '<input type="hidden" name="login" value="' . self::e($user['login']) . '">';
        } else {
            $html .= self::champ('login', 'Identifiant', $user['login'] ?? '')
                . self::champ('actuel', 'Votre mot de passe actuel', '', 'password', !$id)
                . self::champ('nouveau', 'Nouveau mot de passe', '', 'password', !$id)
                . self::champ('confirmation', 'Confirmer le nouveau mot de passe', '', 'password', !$id)
                . '<p class="gestion-large">Minimum 8 caractères. '
                . ($id ? 'Pour changer les accès, saisissez votre mot de passe actuel. Laissez les deux derniers champs vides pour conserver le mot de passe.' : 'Confirmez la création avec votre mot de passe administrateur.') . '</p>';
        }
        $html .= self::fin($retour, $id ? 'Enregistrer' : 'Créer le compte');
        self::page($context, $profil ? 'profil' : 'comptes', $titre, $html, self::bouton($retour, $profil ? 'Retour à mon espace' : 'Retour aux utilisateurs'));
    }

    private function etat(array $u): string
    {
        if ($u['archived_at']) return 'Archivé';
        if (!$u['actif']) return 'Suspendu';
        if (!$u['email_confirme_le']) return 'À confirmer';
        return match ($u['statut_adhesion']) {
            'approuvee' => 'Actif', 'refusee' => 'Refusé', default => 'En attente'
        };
    }

    public function liste(array $context, array $users): void
    {
        $filtres = ['role' => 'Rôle', 'etat' => 'État', 'etab' => 'Établissement', 'grade' => 'Grade'];
        $choix = array_fill_keys(array_keys($filtres), []);
        $q = $this->filtres['q'] ?? '';
        $rows = [];
        foreach ($users as $u) {
            $etat = $this->etat($u);
            $role = self::ROLES[$u['role_code']];
            $etab = $u['sigle'] ?: 'National';
            $grade = $u['grade'] ?: 'Non renseigné';
            $visible = true;
            foreach (compact('role', 'etat', 'etab', 'grade') as $key => $val) {
                $choix[$key][$val] = $val;
                if (isset($this->filtres[$key]) && $this->filtres[$key] !== $val) $visible = false;
            }
            $texte = implode(' ', [$u['prenom'], $u['nom'], $u['email'], $u['login']]);
            if (!$visible || ($q !== '' && mb_stripos($texte, $q) === false)) continue;
            $photo = $u['photo'] ? '<img alt="" class="profil-photo" src="' . self::e($u['photo']) . '">' : '';
            $rows[] = [
                'identite' => $photo . '<strong>' . self::e($u['prenom'] . ' ' . $u['nom']) . '</strong><small>'
                    . self::e($u['login']) . ' · ' . self::e($u['email']) . '</small>',
                'role' => self::e($role) . '<small>' . self::e($etab) . '</small>',
                'etat' => $etat,
                'actions' => $this->actions($u),
            ];
        }
        $html = '<form class="gestion-filtres" method="get"><input type="hidden" name="c" value="compte">'
            . '<input type="hidden" name="a" value="liste">' . self::champ('q', 'Nom, identifiant ou courriel', $q, 'search', false);
        foreach ($filtres as $key => $label) {
            if (isset($this->filtres[$key])) $choix[$key][$this->filtres[$key]] = $this->filtres[$key];
            asort($choix[$key]);
            $html .= self::champ($key, $label, $this->filtres[$key] ?? '', 'select', false,
                ['' => 'Tous'] + $choix[$key]);
        }
        $html .= '<button class="btn tdw-btn-primary">Filtrer</button>' . self::bouton(self::url('compte', 'liste'), 'Réinitialiser')
            . '</form><div class="gestion-barre"><strong>' . count($rows) . (count($rows) === 1 ? ' compte' : ' comptes') . '</strong>'
            . self::bouton(self::url('auth', 'adhesions'), 'Examiner les adhésions') . '</div>';
        $html .= (new TableView('comptes', [
            ['key' => 'identite', 'label' => 'Utilisateur', 'is_safe_html' => true],
            ['key' => 'role', 'label' => 'Rôle et périmètre', 'is_safe_html' => true],
            ['key' => 'etat', 'label' => 'État'],
            ['key' => 'actions', 'label' => 'Actions', 'is_safe_html' => true, 'sortable' => false],
        ], $rows, false, 'Aucun compte trouvé. Réinitialisez les filtres.'))->render();
        self::page($context, 'comptes', 'Utilisateurs', $html, '<a class="btn tdw-btn-primary" href="'
            . self::e(self::url('compte', 'edition', $this->filtres)) . '">Ajouter un utilisateur</a>');
    }

    private function actions(array $u): string
    {
        $id = (int) $u['id_utilisateur'];
        $html = $u['archived_at'] ? '' : self::bouton(self::url('compte', 'edition', ['id' => $id] + $this->filtres), 'Modifier');
        if ($id === Auth::id() || in_array($u['login'], ['admin','user'], true)) return $html;
        $actions = $u['archived_at'] ? ['restaurer' => 'Restaurer'] :
            [($u['actif'] ? 'suspendre' : 'reactiver') => ($u['actif'] ? 'Suspendre' : 'Réactiver'), 'archiver' => 'Archiver'];
        $html = '<form class="gestion-actions" method="post" action="' . self::e(self::url('compte', 'etat', $this->filtres)) . '">'
            . Csrf::field() . '<input type="hidden" name="id" value="' . $id . '">' . $html;
        foreach ($actions as $code => $label) {
            if (Language::current() === 'en') {
                $verb = ['suspendre' => 'Suspend', 'reactiver' => 'Reactivate', 'archiver' => 'Archive', 'restaurer' => 'Restore'][$code] ?? $label;
                $message = $verb . ' the account of ' . $u['prenom'] . ' ' . $u['nom'] . '?';
                if ($code === 'archiver') $message .= ' Access will be removed and projects preserved.';
                if ($code === 'restaurer') $message .= ' The account will remain suspended until reactivated.';
            } else {
                $message = $label . ' le compte de ' . $u['prenom'] . ' ' . $u['nom'] . ' ?';
                if ($code === 'archiver') $message .= ' L’accès sera supprimé et les projets conservés.';
                if ($code === 'restaurer') $message .= ' Le compte restera suspendu jusqu’à sa réactivation.';
            }
            $html .= '<button class="btn ' . ($code === 'archiver' ? 'btn-outline-danger' : 'tdw-btn-outline')
                . '" name="operation" value="' . $code . '" data-confirm="' . self::e($message) . '">' . $label . '</button>';
        }
        return $html . '</form>';
    }
}
