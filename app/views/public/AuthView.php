<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class AuthView extends View
{
    public function __construct(private array $context) {}

    private function shell(string $title, string $body): void
    {
        $backLabel = Auth::check() ? Language::t('back_space') : Language::t('back_home');
        $backUrl = Auth::check() ? Auth::dashboardUrl() : self::url();
        $class = $title === Language::t('login') ? ' tdw-login' : '';
        $html = '<section class="container tdw-section tdw-auth-wrap' . $class . '">'
            . '<a class="btn tdw-btn-outline mb-3" href="' . self::e($backUrl) . '">' . self::e($backLabel) . '</a>'
            . '<div class="tdw-panel p-4 p-md-5">' . $body . '</div></section>';
        (new PublicLayoutView($this->context))->render($title, $html);
    }

    public function renderLogin(array $values): void
    {
        $params = $this->context['parametres'] ?? [];
        $body = '<div class="tdw-login-intro"><p class="tdw-login-kicker">' . self::e($params['nom_court'] ?? 'Plateforme nationale') . '</p>'
            . '<h1>' . self::e(Language::t('login_intro_title')) . '</h1><p>' . self::e(Language::t('login_intro_text')) . '</p><ul>'
            . '<li>' . self::e(Language::t('login_step_intention')) . '</li><li>' . self::e(Language::t('login_step_submission')) . '</li><li>' . self::e(Language::t('login_step_feedback')) . '</li></ul></div>'
            . '<div class="tdw-login-form"><h2>' . self::e(Language::t('login_form_title')) . '</h2><p class="text-muted">' . self::e(Language::t('login_form_hint')) . '</p>'
            . '<form method="post" class="row g-3 mt-2">' . Csrf::field()
            . '<div class="col-12"><label class="form-label" for="identifiant">' . self::e(Language::t('identifier')) . '</label><input class="form-control" autocomplete="username" id="identifiant" name="identifiant" required value="' . self::e($values['identifiant']) . '"></div>'
            . '<div class="col-12"><label class="form-label" for="mot_de_passe">' . self::e(Language::t('password')) . '</label><input class="form-control" type="password" autocomplete="current-password" id="mot_de_passe" name="mot_de_passe" required></div>'
            . '<div class="col-12 tdw-login-actions"><button class="btn tdw-btn-primary" type="submit">' . self::e(Language::t('open_session')) . '</button><a class="btn tdw-btn-outline" href="' . self::e(self::url('auth', 'register')) . '">' . self::e(Language::t('create_account')) . '</a></div></form></div>';
        $this->shell(Language::t('login'), $body);
    }

    public function renderRegister(array $values, array $etabs, array $domains): void
    {
        $options = '<option value="">' . self::e(Language::t('choose_establishment')) . '</option>';
        foreach ($etabs as $etab) {
            $selected = (string) $values['id_etablissement'] === (string) $etab['id_etablissement'] ? ' selected' : '';
            $options .= '<option value="' . (int) $etab['id_etablissement'] . '"' . $selected . '>' . self::e($etab['sigle'] . ' — ' . $etab['nom']) . '</option>';
        }
        $domainText = implode(', ', array_map(static fn ($d) => $d['domaine'], $domains));
        $body = '<h1 class="h2">' . self::e(Language::t('researcher_account')) . '</h1><p class="text-muted">' . self::e(Language::t('accepted_domains')) . ' — ' . self::e($domainText) . '. ' . self::e(Language::t('admin_approval')) . '</p><form method="post" class="row g-3 mt-2">' . Csrf::field();
        foreach ([['login', 'Identifiant'], ['email', 'Adresse électronique'], ['nom', 'Nom'], ['prenom', 'Prénom'], ['grade', 'Grade']] as [$field, $label]) {
            $body .= '<div class="col-md-6"><label class="form-label" for="' . $field . '">' . self::e($label) . '</label><input class="form-control" id="' . $field . '" name="' . $field . '" required value="' . self::e($values[$field]) . '"></div>';
        }
        $body .= '<div class="col-md-6"><label class="form-label" for="id_etablissement">Établissement</label><select class="form-select" id="id_etablissement" name="id_etablissement" required>' . $options . '</select></div>'
            . '<div class="col-md-6"><label class="form-label" for="mot_de_passe">' . self::e(Language::t('password')) . '</label><input class="form-control" type="password" id="mot_de_passe" name="mot_de_passe" minlength="8" required></div>'
            . '<div class="col-md-6"><label class="form-label" for="mot_de_passe_confirmation">' . self::e(Language::t('confirm_password')) . '</label><input class="form-control" type="password" id="mot_de_passe_confirmation" name="mot_de_passe_confirmation" required></div>'
            . '<div class="col-12"><button class="btn tdw-btn-primary" type="submit">' . self::e(Language::t('send_request')) . '</button> <a class="btn tdw-btn-outline" href="' . self::e(self::url('auth', 'login')) . '">' . self::e(Language::t('login')) . '</a></div></form>';
        $this->shell(Language::t('register'), $body);
    }

    public function renderOutbox(array $rows): void
    {
        $html = '<h1 class="h2">' . self::e(Language::t('local_confirmations')) . '</h1><p class="text-muted">Accès local réservé à l’administration.</p><div class="table-responsive"><table class="tdw-table"><thead><tr><th>Destinataire</th><th>Sujet</th><th>Lien d’action</th><th>Date</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr><td>' . self::e($row['destinataire']) . '</td><td>' . self::e($row['sujet']) . '</td><td>' . ($row['lien_action'] ? '<a class="btn btn-sm tdw-btn-outline" href="' . self::e($row['lien_action']) . '">' . self::e(Language::t('open')) . '</a>' : '—') . '</td><td>' . self::e(FormatHelper::dateTimeFr($row['created_at'])) . '</td></tr>';
        }
        if (!$rows) { $html .= '<tr><td colspan="4">' . self::e(Language::t('no_email')) . '</td></tr>'; }
        $html .= '</tbody></table></div>';
        $this->shell(Language::t('local_confirmations'), $html);
    }

    public function renderAdhesions(array $rows): void
    {
        $html = '<div class="table-responsive"><table class="tdw-table"><thead><tr><th>Chercheur</th><th>Établissement</th><th>Courriel</th><th>Action</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr><td>' . self::e($row['prenom'] . ' ' . $row['nom']) . '</td><td>' . self::e($row['etablissement_sigle']) . '</td><td>' . self::e($row['email']) . '</td><td><form method="post" class="d-flex flex-wrap gap-2">' . Csrf::field() . '<input type="hidden" name="id_utilisateur" value="' . (int) $row['id_utilisateur'] . '"><button class="btn btn-sm tdw-btn-primary" name="statut" value="approuvee" data-confirm="Approuver cette demande d’adhésion ?">Approuver</button><button class="btn btn-sm btn-outline-danger" name="statut" value="refusee" data-confirm="Refuser cette demande d’adhésion ?">Refuser</button></form></td></tr>';
        }
        $html .= '</tbody></table></div>';
        if (!$rows) { $html = '<p>Aucune demande en attente.</p>'; }
        GestionView::page($this->context, 'adhesions', 'Adhésions des chercheurs', $html);
    }
}
