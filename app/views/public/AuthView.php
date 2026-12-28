<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class AuthView extends View
{
    private array $context;
    public function __construct(array $context) { $this->context = $context; }
    private function shell(string $title, string $body): void { (new PublicLayoutView($this->context))->render($title, '<section class="container tdw-section tdw-auth-wrap' . ($title === 'Connexion' ? ' tdw-login' : '') . '">'
            . '<a class="btn tdw-btn-outline mb-3" href="' . self::e(Auth::check() ? Auth::dashboardUrl() : self::url()) . '">' . (Auth::check() ? 'Retour à mon espace' : 'Retour à l’accueil') . '</a>'
            . '<div class="tdw-panel p-4 p-md-5">' . $body . '</div></section>'); }
    public function renderLogin(array $values): void
    {
        $body = '<div class="tdw-login-intro"><p class="tdw-login-kicker">Plateforme nationale</p><h1>Suivez vos projets de recherche</h1><p>Accédez à vos intentions, à vos échéances et aux retours des organismes partenaires depuis un même espace.</p><ul><li>Déclarer une intention ou compléter un brouillon</li><li>Faire avancer le dossier jusqu’à la soumission</li><li>Consulter les échéances et les retours externes</li></ul></div><div class="tdw-login-form"><h2>Se connecter</h2><p class="text-muted">Utilisez votre identifiant ou votre adresse institutionnelle.</p>'
            . '<form method="post" class="row g-3 mt-2">' . Csrf::field() . '<div class="col-12">'
            . '<label class="form-label" for="identifiant">Identifiant ou adresse électronique</label>'
            . '<input class="form-control" autocomplete="username" id="identifiant" name="identifiant" required value="' . self::e($values['identifiant']) . '"></div>'
            . '<div class="col-12">'
            . '<label class="form-label" for="mot_de_passe">Mot de passe</label>'
            . '<input class="form-control" type="password" autocomplete="current-password" id="mot_de_passe" name="mot_de_passe" required></div>'
            . '<div class="col-12 tdw-login-actions">'
            . '<button class="btn tdw-btn-primary" type="submit">Ouvrir ma session</button>'
            . '<a class="btn tdw-btn-outline" href="' . self::e(self::url('auth', 'register')) . '">Créer un compte</a></div></form></div>';
        $this->shell('Connexion', $body);
    }
    public function renderRegister(array $v, array $etabs, array $domains): void
    {
        $options = '<option value="">Choisir un Établissement</option>';
        foreach ($etabs as $etab) { $options .= '<option value="' . (int) $etab['id_etablissement'] . '"' . ((string) $v['id_etablissement'] === (string) $etab['id_etablissement'] ? ' selected' : '') . '>' . self::e($etab['sigle'] . ' — ' . $etab['nom']) . '</option>'; }
        $domainText = implode(', ', array_map(static fn ($d) => $d['domaine'], $domains));
        $body = '<h1 class="h2">Créer un compte chercheur</h1>'
            . '<p class="text-muted">Domaines acceptés — ' . self::e($domainText) . '. Confirmez votre adresse sous 24 h, puis attendez l’approbation de votre établissement.</p>'
            . '<form method="post" class="row g-3 mt-2">' . Csrf::field();
        foreach ([['login','Identifiant'],['email','Adresse électronique'],['nom','Nom'],['prenom','Prénom'],['grade','Grade']] as $field) { $body .= '<div class="col-md-6">'
            . '<label class="form-label" for="' . $field[0] . '">' . $field[1] . '</label>'
            . '<input class="form-control" id="' . $field[0] . '" name="' . $field[0] . '" required value="' . self::e($v[$field[0]]) . '"></div>'; }
        $body .= '<div class="col-md-6">'
            . '<label class="form-label" for="id_etablissement">Établissement</label>'
            . '<select class="form-select" id="id_etablissement" name="id_etablissement" required>' . $options . '</select></div>'
            . '<div class="col-md-6">'
            . '<label class="form-label" for="mot_de_passe">Mot de passe</label>'
            . '<input class="form-control" type="password" id="mot_de_passe" name="mot_de_passe" minlength="8" required></div>'
            . '<div class="col-md-6">'
            . '<label class="form-label" for="mot_de_passe_confirmation">Confirmation</label>'
            . '<input class="form-control" type="password" id="mot_de_passe_confirmation" name="mot_de_passe_confirmation" required></div>'
            . '<div class="col-12">'
            . '<button class="btn tdw-btn-primary" type="submit">Envoyer la demande</button> <a class="btn tdw-btn-outline" href="' . self::e(self::url('auth','login')) . '">Se connecter</a></div></form>';
        $this->shell('Inscription chercheur', $body);
    }
    public function renderOutbox(array $rows): void
    {
        $html = '<h1 class="h2">Confirmations locales</h1>'
            . '<p class="text-muted">Accès local réservé à l’administration.</p>'
            . '<div class="table-responsive"><table class="tdw-table"><thead>'
            . '<tr>'
            . '<th>Destinataire</th>'
            . '<th>Sujet</th>'
            . '<th>Lien d’action</th>'
            . '<th>Date</th></tr></thead><tbody>';
        foreach ($rows as $row) { $html .= '<tr>'
            . '<td>' . self::e($row['destinataire']) . '</td>'
            . '<td>' . self::e($row['sujet']) . '</td>'
            . '<td>' . ($row['lien_action'] ? '<a class="btn btn-sm tdw-btn-outline" href="' . self::e($row['lien_action']) . '">Ouvrir</a>' : '—') . '</td>'
            . '<td>' . self::e(FormatHelper::dateTimeFr($row['created_at'])) . '</td></tr>'; }
        if (!$rows) { $html .= '<tr><td colspan="4">Aucun courriel disponible.</td></tr>'; }
        $html .= '</tbody></table></div>';
        $this->shell('Confirmations locales', $html);
    }
    public function renderAdhesions(array $rows): void
    {
        $html = '<div class="table-responsive"><table class="tdw-table"><thead><tr><th>Chercheur</th><th>Établissement</th><th>Courriel</th><th>Action</th></tr></thead><tbody>';
        foreach ($rows as $row) { $html .= '<tr>'
            . '<td>' . self::e($row['prenom'] . ' ' . $row['nom']) . '</td>'
            . '<td>' . self::e($row['etablissement_sigle']) . '</td>'
            . '<td>' . self::e($row['email']) . '</td>'
            . '<td>'
            . '<form method="post" class="d-flex flex-wrap gap-2">' . Csrf::field() . '<input type="hidden" name="id_utilisateur" value="' . (int) $row['id_utilisateur'] . '">'
            . '<button class="btn btn-sm tdw-btn-primary" name="statut" value="approuvee">Approuver</button>'
            . '<button class="btn btn-sm btn-outline-danger" name="statut" value="refusee">Refuser</button></form></td></tr>'; }
        $html .= '</tbody></table></div>';
        if (!$rows) $html = '<p>Aucune demande en attente.</p>';
        GestionView::page($this->context, 'adhesions', 'Adhésions des chercheurs', $html);
    }
}

