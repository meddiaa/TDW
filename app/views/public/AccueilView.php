<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class AccueilView extends View
{
    private array $context;
    public function __construct(array $context) { $this->context = $context; }

    public function page(?array $page): void
    {
        $titre = $page['titre'] ?? 'Page indisponible';
        $html = '<article class="container tdw-section tdw-auth-wrap"><a class="btn tdw-btn-outline mb-4" href="index.php">' . self::e($this->context['parametres']['lib_retour']) . '</a>'
            . '<h1>' . self::e($titre) . '</h1>';
        if (!empty($page['chemin_image'])) {
            $html .= '<img class="img-fluid mb-3" alt="" src="' . self::e($page['chemin_image']) . '">';
        }
        $html .= '<p class="tdw-prose">' . nl2br(self::e($page['contenu'] ?? $this->context['parametres']['lib_sans_page'])) . '</p></article>';
        (new PublicLayoutView($this->context))->render($titre, $html);
    }

    public function section(string $section): void
    {
        $p = $this->context['parametres'] ?? [];
        $titles = ['appels' => Language::t('calls'), 'projets' => Language::t('projects'), 'mobilite' => Language::t('mobility'), 'apropos' => Language::t('about'), 'contact' => Language::t('contact')];
        $title = $titles[$section];
        $body = '<section class="container tdw-section tdw-detail-page tdw-public-detail"><h1 class="tdw-section-heading">' . self::e($title) . '</h1>';
        if ($section === 'contact') $body .= self::renderContact($p);
        elseif ($section === 'apropos') $body .= self::renderApropos($p, $this->context['chiffres'] ?? []);
        elseif ($section === 'projets') $body .= self::renderProjetsShowcase($this->context['projets_publics'] ?? [], $this->context['membres'] ?? [], $this->context['filtres_projets'] ?? [], $p);
        else { $body .= self::renderAppelsLedger($this->context['appels'] ?? [], (string) ($this->context['programme_actif'] ?? '')); }
        (new PublicLayoutView($this->context))->render($title, $body . '</section>');
    }

    private static function renderContact(array $p): string
    {
        $email = (string) ($p['email_contact'] ?? '');
        $phone = (string) ($p['telephone_contact'] ?? '');
        $action = self::url('accueil', 'contacter');
        $iconPin = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-4.5 7-11a7 7 0 1 0-14 0c0 6.5 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>';
        $iconMail = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>';
        $iconPhone = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/></svg>';

        return '<p class="tdw-detail-intro tdw-about-lead">' . self::e(Language::t('contact_intro')) . '</p>'
            . '<div class="tdw-contact-layout">'
            . '<aside class="tdw-contact-panel">'
            . '<h2>' . self::e(Language::t('contact_info_title')) . '</h2>'
            . '<ul class="tdw-contact-list">'
            . '<li><span class="tdw-contact-icon">' . $iconPin . '</span><div><strong>' . self::e(Language::t('contact_address_label')) . '</strong><span>' . self::e(Language::t('contact_address_val')) . '</span></div></li>'
            . '<li><span class="tdw-contact-icon">' . $iconMail . '</span><div><strong>' . self::e(Language::t('contact_email_label')) . '</strong><a href="mailto:' . self::e($email) . '">' . self::e($email) . '</a></div></li>'
            . '<li><span class="tdw-contact-icon">' . $iconPhone . '</span><div><strong>' . self::e(Language::t('contact_phone_label')) . '</strong><span>' . self::e($phone) . '</span></div></li>'
            . '</ul>'
            . '<h3 class="tdw-contact-hours-title">' . self::e(Language::t('contact_hours_title')) . '</h3>'
            . '<div class="tdw-hours-grid">'
            . '<div><strong>' . self::e(Language::t('contact_days_open')) . '</strong><span>' . self::e(Language::t('contact_days_time')) . '</span></div>'
            . '<div><strong>' . self::e(Language::t('contact_days_closed')) . '</strong><span>' . self::e(Language::t('contact_closed_label')) . '</span></div>'
            . '</div>'
            . '</aside>'
            . '<div class="tdw-contact-form-panel">'
            . '<h2>' . self::e(Language::t('contact_form_title')) . '</h2>'
            . '<form method="post" action="' . self::e($action) . '" class="row g-3">'
            . Csrf::field()
            . '<div class="col-md-6"><label class="form-label" for="contact_nom">' . self::e(Language::t('contact_name')) . '</label><input class="form-control" id="contact_nom" name="nom" maxlength="120" required></div>'
            . '<div class="col-md-6"><label class="form-label" for="contact_email">' . self::e(Language::t('contact_email_label')) . '</label><input class="form-control" type="email" id="contact_email" name="email" maxlength="150" required></div>'
            . '<div class="col-12"><label class="form-label" for="contact_sujet">' . self::e(Language::t('contact_subject')) . '</label><input class="form-control" id="contact_sujet" name="sujet" maxlength="180" required></div>'
            . '<div class="col-12"><label class="form-label" for="contact_message">' . self::e(Language::t('contact_message')) . '</label><textarea class="form-control" id="contact_message" name="message" rows="5" maxlength="3000" required></textarea></div>'
            . '<div class="col-12"><button type="submit" class="btn tdw-btn-primary">' . self::e(Language::t('contact_send')) . '</button></div>'
            . '</form>'
            . '</div>'
            . '</div>';
    }

    private static function renderApropos(array $p, array $chiffres): string
    {
        $intro = Language::current() === 'en'
            ? Language::t('about_desc_en')
            : (string) ($p['description_site'] ?? '');

        $pillars = '<div class="tdw-about-points">'
            . '<article class="tdw-about-card"><span class="tdw-about-num">01</span><h2>' . self::e(Language::t('about_p1_title')) . '</h2><p>' . self::e(Language::t('about_p1_text')) . '</p></article>'
            . '<article class="tdw-about-card"><span class="tdw-about-num">02</span><h2>' . self::e(Language::t('about_p2_title')) . '</h2><p>' . self::e(Language::t('about_p2_text')) . '</p></article>'
            . '<article class="tdw-about-card"><span class="tdw-about-num">03</span><h2>' . self::e(Language::t('about_p3_title')) . '</h2><p>' . self::e(Language::t('about_p3_text')) . '</p></article>'
            . '</div>';

        $stats = '<div class="tdw-about-metrics">'
            . '<div><strong>' . (int) ($chiffres['total_projets'] ?? 0) . '</strong><span>' . self::e(Language::t('tracked_files')) . '</span></div>'
            . '<div><strong>' . (int) ($chiffres['appels_ouverts'] ?? 0) . '</strong><span>' . self::e(Language::t('open_calls')) . '</span></div>'
            . '<div><strong>' . (int) ($chiffres['etablissements'] ?? 0) . '</strong><span>' . self::e(Language::t('establishments')) . '</span></div>'
            . '<div><strong>' . (int) ($chiffres['partenaires_internationaux'] ?? 0) . '</strong><span>' . self::e(Language::t('partners')) . '</span></div>'
            . '</div>';

        $roles = '<div class="tdw-about-roles">'
            . '<h2 class="tdw-about-sub">' . self::e(Language::t('about_roles_heading')) . '</h2>'
            . '<div class="tdw-about-roles-grid">'
            . '<div><h3>' . self::e(Language::t('about_r1_title')) . '</h3><p>' . self::e(Language::t('about_r1_text')) . '</p></div>'
            . '<div><h3>' . self::e(Language::t('about_r2_title')) . '</h3><p>' . self::e(Language::t('about_r2_text')) . '</p></div>'
            . '<div><h3>' . self::e(Language::t('about_r3_title')) . '</h3><p>' . self::e(Language::t('about_r3_text')) . '</p></div>'
            . '</div></div>';

        $steps = [
            Language::t('about_step_idea'),
            Language::t('about_step_draft'),
            Language::t('about_step_prep'),
            Language::t('about_step_submit'),
            Language::t('about_step_eval'),
        ];
        $flowItems = '';
        foreach ($steps as $i => $step) {
            $flowItems .= '<li><span>' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) . '</span><strong>' . self::e($step) . '</strong></li>';
        }

        $lifecycle = '<div class="tdw-about-lifecycle">'
            . '<h2 class="tdw-about-sub">' . self::e(Language::t('about_lifecycle_heading')) . '</h2>'
            . '<ol class="tdw-about-flow">' . $flowItems . '</ol>'
            . '<div class="tdw-about-ctas">'
            . '<a class="btn tdw-btn-primary" href="' . self::e(self::url('accueil', 'section', ['section' => 'appels'])) . '">' . self::e(Language::t('about_cta_calls')) . '</a>'
            . '<a class="btn tdw-btn-outline" href="' . self::e(self::url('accueil', 'section', ['section' => 'projets'])) . '">' . self::e(Language::t('about_cta_projects')) . '</a>'
            . '</div></div>';

        return '<p class="tdw-detail-intro tdw-about-lead">' . nl2br(self::e($intro)) . '</p>'
            . $stats . $pillars . $roles . $lifecycle;
    }

    private static function renderProjetsShowcase(array $projets, array $membres, array $filtres, array $p): string
    {
        $activeProg = (string) ($filtres['filtre_prog'] ?? '');
        $activePortee = (string) ($filtres['portee'] ?? '');
        $activeNature = (string) ($filtres['nature'] ?? '');

        $programmes = [];
        $portees = [];
        foreach ($projets as $pr) {
            if (!empty($pr['programme_code']) && !isset($programmes[$pr['programme_code']])) {
                $programmes[(string) $pr['programme_code']] = (string) $pr['programme_nom'];
            }
            if (!empty($pr['portee_code']) && !isset($portees[$pr['portee_code']])) {
                $portees[(string) $pr['portee_code']] = (string) $pr['portee_libelle'];
            }
        }

        $pills = '<button type="button" class="tdw-ledger-pill' . ($activeProg === '' && $activePortee === '' && $activeNature === '' ? ' is-active' : '') . '" data-proj-filter-type="" data-proj-filter-val="">' . self::e(Language::t('filter_all')) . '</button>';
        foreach ($programmes as $code => $nom) {
            $isActive = strcasecmp($activeProg, $code) === 0 ? ' is-active' : '';
            $pills .= '<button type="button" class="tdw-ledger-pill' . $isActive . '" data-proj-filter-type="prog" data-proj-filter-val="' . self::e($code) . '">' . self::e($nom) . '</button>';
        }
        foreach ($portees as $code => $label) {
            $isActive = $activeProg === '' && strcasecmp($activePortee, $code) === 0 ? ' is-active' : '';
            $pills .= '<button type="button" class="tdw-ledger-pill' . $isActive . '" data-proj-filter-type="portee" data-proj-filter-val="' . self::e($code) . '">' . self::e($label) . '</button>';
        }

        $viewSwitch = '<div class="tdw-view-switch" role="group" aria-label="Mode d’affichage">'
            . '<button type="button" class="tdw-view-btn is-active" data-proj-view="grid">' . self::e(Language::t('proj_view_grid')) . '</button>'
            . '<button type="button" class="tdw-view-btn" data-proj-view="table">' . self::e(Language::t('proj_view_table')) . '</button>'
            . '</div>';

        $controls = '<div class="tdw-ledger-controls">'
            . '<div class="tdw-ledger-pills" role="group" aria-label="' . self::e(Language::t('filter_by_programme')) . '">' . $pills . '</div>'
            . $viewSwitch
            . '</div>';

        $cards = '';
        foreach ($projets as $pr) {
            $badgeCls = FormatHelper::badgeClass((string) ($pr['couleur_badge'] ?? 'slate'));
            $progCode = self::e($pr['programme_code'] ?? '');
            $porteeCode = self::e($pr['portee_code'] ?? '');
            $natureCode = self::e($pr['nature_code'] ?? '');
            $progLabel = $pr['programme_nom'] ?: Language::t('proj_unspecified_prog');
            $nbM = count($pr['membres_liste']);
            $nbP = count($pr['partenaires_liste']);
            $countLine = $nbM . ' ' . Language::t($nbM === 1 ? 'proj_member_single' : 'proj_members_plural')
                . ' · ' . $nbP . ' ' . Language::t($nbP === 1 ? 'proj_partner_single' : 'proj_partners_plural');

            $titreAffiche = trim(($pr['acronyme'] ? $pr['acronyme'] . ' — ' : '') . $pr['titre']);
            $resume = trim((string) ($pr['resume'] ?? ''));
            if ($resume === '') {
                $resume = Language::t('proj_no_summary');
            } elseif (mb_strlen($resume) > 155) {
                $resume = rtrim(mb_substr($resume, 0, 152)) . '…';
            }

            $teamText = $pr['membres_liste'] ? implode(', ', array_slice($pr['membres_liste'], 0, 4)) . ($nbM > 4 ? '…' : '') : '—';
            $partText = $pr['partenaires_liste'] ? implode(', ', array_slice($pr['partenaires_liste'], 0, 3)) . ($nbP > 3 ? '…' : '') : '—';
            $dateLabel = !empty($pr['date_soumission']) ? Language::t('proj_submitted_on') : Language::t('proj_declared_on');
            $dateVal = FormatHelper::dateFr($pr['date_soumission'] ?: $pr['date_intention']);

            $cards .= '<article class="tdw-call-tile tdw-proj-tile" tabindex="0" data-proj-card'
                . ' data-prog="' . $progCode . '" data-portee="' . $porteeCode . '" data-nature="' . $natureCode . '">'
                . '<div class="tdw-tile-front">'
                . '<div class="tdw-tile-top">'
                . '<span class="' . $badgeCls . '">' . self::e($pr['statut_libelle']) . '</span>'
                . '<span class="tdw-proj-etab">' . self::e($pr['etablissement_sigle']) . '</span>'
                . '</div>'
                . '<p class="tdw-call-prog">' . self::e($progLabel) . '</p>'
                . '<h2 class="tdw-tile-title">' . self::e($titreAffiche) . '</h2>'
                . '<div class="tdw-tile-chips">'
                . '<span class="tdw-call-chip">' . self::e($pr['portee_libelle']) . '</span>'
                . '<span class="tdw-call-chip">' . self::e($pr['nature_libelle']) . '</span>'
                . '</div>'
                . '<div class="tdw-proj-foot-meta">' . self::e($countLine) . '</div>'
                . '<span class="tdw-tile-hint">' . self::e(Language::t('hover_for_details')) . '</span>'
                . '</div>'
                . '<div class="tdw-tile-reveal">'
                . '<p class="tdw-tile-prog-rev">' . self::e($progLabel) . '</p>'
                . '<p class="tdw-tile-desc">' . self::e($resume) . '</p>'
                . '<dl class="tdw-tile-meta">'
                . '<div><dt>' . self::e(Language::t('proj_team_label')) . '</dt><dd>' . self::e($teamText) . '</dd></div>'
                . '<div><dt>' . self::e(Language::t('proj_partners_label')) . '</dt><dd>' . self::e($partText) . '</dd></div>'
                . '</dl>'
                . '<p class="tdw-tile-org">' . self::e($pr['code_interne']) . ' · ' . self::e($dateLabel . ' ' . $dateVal) . '</p>'
                . '</div>'
                . '</article>';
        }

        return '<div class="tdw-projets-showcase" data-projets-showcase'
            . ' data-active-prog="' . self::e($activeProg) . '"'
            . ' data-active-portee="' . self::e($activePortee) . '"'
            . ' data-active-nature="' . self::e($activeNature) . '">'
            . $controls
            . '<div id="projets-grid-view"><div class="tdw-calls-grid">' . $cards . '</div>'
            . '<p class="tdw-ledger-empty" id="projets-filter-empty" hidden>' . self::e(Language::t('proj_no_match')) . '</p></div>'
            . '<div id="projets-table-view" hidden>' . self::equipes($membres, $p)->render() . '</div>'
            . '</div>';
    }

    private static function renderAppelsLedger(array $appels, string $programmeActif): string
    {
        $ouverts = [];
        $clos = [];
        $programmes = [];
        $estEn = Language::current() === 'en';
        $moisCourt = $estEn
            ? [1 => 'JAN', 2 => 'FEB', 3 => 'MAR', 4 => 'APR', 5 => 'MAY', 6 => 'JUN',
               7 => 'JUL', 8 => 'AUG', 9 => 'SEP', 10 => 'OCT', 11 => 'NOV', 12 => 'DEC']
            : [1 => 'JANV.', 2 => 'FÉV.', 3 => 'MARS', 4 => 'AVR.', 5 => 'MAI', 6 => 'JUIN',
               7 => 'JUIL.', 8 => 'AOÛT', 9 => 'SEPT.', 10 => 'OCT.', 11 => 'NOV.', 12 => 'DÉC.'];

        foreach ($appels as $call) {
            $codeProg = (string) ($call['programme_code'] ?? '');
            if ($codeProg !== '' && !isset($programmes[$codeProg])) {
                $programmes[$codeProg] = (string) ($call['programme_nom'] ?? $codeProg);
            }
            if (!empty($call['est_ouvert'])) {
                $ouverts[] = $call;
            } else {
                $clos[] = $call;
            }
        }

        $prochaine = $ouverts ? FormatHelper::dateFr($ouverts[0]['date_cloture']) : '—';
        $nbOuverts = count($ouverts);
        $nbProgOuverts = count(array_unique(array_column($ouverts, 'programme_code')));

        $pills = '<button type="button" class="tdw-ledger-pill' . ($programmeActif === '' ? ' is-active' : '') . '" data-call-filter="">' . self::e(Language::t('filter_all')) . '</button>';
        foreach ($programmes as $codeProg => $nomProg) {
            $active = strcasecmp($programmeActif, $codeProg) === 0 ? ' is-active' : '';
            $pills .= '<button type="button" class="tdw-ledger-pill' . $active . '" data-call-filter="' . self::e($codeProg) . '">' . self::e($nomProg) . '</button>';
        }

        $controls = '<div class="tdw-ledger-controls" data-calls-ledger-controls>'
            . '<div class="tdw-ledger-pills" role="group" aria-label="' . self::e(Language::t('filter_by_programme')) . '">' . $pills . '</div>'
            . ($clos ? '<label class="tdw-ledger-toggle"><input type="checkbox" id="toggle-closed-calls"> ' . self::e(Language::t('show_closed_calls')) . ' (' . count($clos) . ')</label>' : '')
            . '</div>';

        $renderCard = static function (array $call) use ($moisCourt): string {
            $ouvert = !empty($call['est_ouvert']);
            $idAppel = (int) ($call['id_appel'] ?? 0);
            $codeProg = self::e($call['programme_code'] ?? '');
            $cloture = new DateTimeImmutable((string) $call['date_cloture']);
            $ouverture = new DateTimeImmutable((string) $call['date_ouverture']);
            $today = new DateTimeImmutable('today');
            $jour = $cloture->format('d');
            $mois = $moisCourt[(int) $cloture->format('n')] ?? strtoupper($cloture->format('M'));
            $annee = $cloture->format('Y');

            if ($ouvert) {
                $joursRestants = (int) $today->diff($cloture)->format('%r%a');
                $totalJours = max(1, (int) $ouverture->diff($cloture)->days);
                $ecoules = max(0, min($totalJours, (int) $ouverture->diff($today)->days));
                $pct = (int) round(($ecoules / $totalJours) * 100);
                $urgence = $joursRestants <= 7 ? 'is-urgent' : ($joursRestants <= 30 ? 'is-soon' : 'is-open');
                $countdownLabel = $joursRestants === 0 ? Language::t('closes_today') : Language::t('days_left_prefix') . $joursRestants;
                $targetUrl = self::url('espace', 'nouveau', ['appel' => $idAppel]);
                $openTag = '<a class="tdw-call-tile" href="' . self::e($targetUrl) . '" data-call-row data-programme="' . $codeProg . '" data-ouvert="1" aria-label="' . self::e($call['intitule'] . ' — ' . Language::t('click_to_declare')) . '">';
                $closeTag = '</a>';
                $ctaLine = '<span class="tdw-tile-cta">' . self::e(Language::t('click_to_declare')) . ' →</span>';
            } else {
                $pct = 100;
                $urgence = 'is-closed';
                $countdownLabel = Language::t('closed_short');
                $openTag = '<div class="tdw-call-tile is-closed" data-call-row data-programme="' . $codeProg . '" data-ouvert="0" tabindex="0">';
                $closeTag = '</div>';
                $ctaLine = '<span class="tdw-tile-cta is-muted">' . self::e(Language::t('closed_status')) . '</span>';
            }

            $budgetText = !empty($call['programme_budget_requis']) ? Language::t('budget_required') : Language::t('budget_optional_ecm');

            return $openTag
                . '<div class="tdw-tile-front">'
                . '<div class="tdw-tile-top">'
                . '<span class="tdw-tile-date"><strong>' . $jour . ' ' . $mois . '</strong> ' . $annee . '</span>'
                . '<span class="tdw-call-countdown ' . $urgence . '">' . self::e($countdownLabel) . '</span>'
                . '</div>'
                . '<p class="tdw-call-prog">' . self::e($call['programme_nom']) . '</p>'
                . '<h2 class="tdw-tile-title">' . self::e($call['intitule']) . '</h2>'
                . '<div class="tdw-tile-chips">'
                . '<span class="tdw-call-chip">' . self::e($call['portee_libelle'] ?? '') . '</span>'
                . '<span class="tdw-call-chip">' . self::e($budgetText) . '</span>'
                . '</div>'
                . '<div class="tdw-call-progress" aria-hidden="true"><span style="width:' . $pct . '%"></span></div>'
                . '<span class="tdw-tile-hint">' . self::e(Language::t('hover_for_details')) . '</span>'
                . '</div>'
                . '<div class="tdw-tile-reveal">'
                . '<p class="tdw-tile-prog-rev">' . self::e($call['programme_nom']) . '</p>'
                . '<p class="tdw-tile-desc">' . self::e($call['description']) . '</p>'
                . '<dl class="tdw-tile-meta">'
                . '<div><dt>' . self::e(Language::t('call_code_label')) . '</dt><dd>' . self::e($call['code'] ?? '') . '</dd></div>'
                . '<div><dt>' . self::e(Language::t('opened_on')) . '</dt><dd>' . self::e(FormatHelper::dateFr($call['date_ouverture'])) . '</dd></div>'
                . '</dl>'
                . '<p class="tdw-tile-org">' . self::e($call['organisme'] ?? '') . '</p>'
                . $ctaLine
                . '</div>'
                . $closeTag;
        };

        $openCards = '';
        foreach ($ouverts as $call) {
            $openCards .= $renderCard($call);
        }
        $closedCards = '';
        foreach ($clos as $call) {
            $closedCards .= $renderCard($call);
        }

        $html = '<div class="tdw-calls-ledger-wrap" data-calls-ledger data-active-programme="' . self::e($programmeActif) . '">'
            . $controls
            . '<div class="tdw-calls-grid" id="calls-open-list">'
            . ($openCards ?: '<p class="tdw-ledger-empty">' . self::e(Language::t('no_calls')) . '</p>')
            . '</div>'
            . '<p class="tdw-ledger-empty" id="calls-filter-empty" hidden>' . self::e(Language::t('no_call_match')) . '</p>';

        if ($closedCards !== '') {
            $html .= '<div class="tdw-closed-calls-section" id="calls-closed-section" hidden>'
                . '<h2 class="tdw-closed-calls-heading">' . self::e(Language::t('closed_calls_heading')) . '</h2>'
                . '<div class="tdw-calls-grid">' . $closedCards . '</div>'
                . '</div>';
        }
        return $html . '</div>';
    }

    public function render(): void
    {
        $p = $this->context['parametres'] ?? [];
        $title = $p['titre_site'] ?? 'Plateforme nationale';
        $description = self::e($p['description_site'] ?? '');
        $chiffres = $this->context['chiffres'] ?? [];
        $calls = $this->context['appels'] ?? [];
        $actualites = $this->context['actualites'] ?? [];
        $partenaires = $this->context['partenaires'] ?? [];

        $slides = (new DiaporamaView($this->context['diapositives'] ?? []))->render();
        $loginUrl = self::e(Auth::check() ? (Auth::hasRole('porteur') ? self::url('espace', 'nouveau') : Auth::dashboardUrl()) : self::url('auth', 'login'));
        $video = self::e($p['video_accueil'] ?? '');
        $poster = self::e($p['poster_video_accueil'] ?? '');

        $callHtml = '';
        foreach ($calls as $index => $call) {
            $callUrl = self::url('accueil', 'section', ['section' => 'appels', 'programme' => $call['programme_code']]);
            $numero = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
            $callHtml .= '<article class="tdw-call tdw-home-call-card" data-call-index="' . (int) $index . '"' . ($call['programme_code'] === 'ERASMUS-ECM' && !str_contains($callHtml, 'section-mobilite') ? ' id="section-mobilite"' : '') . '>'
                . '<header class="tdw-home-call-header"><span class="tdw-call-index">' . $numero . '</span><div><p class="tdw-card-label">' . self::e($call['programme_nom']) . '</p>'
                . '<h3>' . self::e($call['intitule']) . '</h3></div></header>'
                . '<div class="tdw-home-call-meta"><span><small>' . self::e(Language::t('close_date', $p['lib_cloture'] ?? 'Clôture')) . '</small><time datetime="' . self::e($call['date_cloture']) . '">' . self::e(FormatHelper::dateFr($call['date_cloture'])) . '</time></span><span class="tdw-home-call-status">' . self::e(Language::t('open')) . '</span></div>'
                . '<p class="tdw-home-call-description">' . self::e($call['description']) . '</p>'
                . '<a class="tdw-home-call-link" href="' . self::e($callUrl) . '">' . self::e(Language::t('see_details')) . ' <span aria-hidden="true">→</span></a></article>';
        }
        $newsHtml = '';
        foreach ($actualites as $news) {
            $image = $news['chemin_image'] ? '<div class="tdw-news-media"><img loading="lazy" alt="' . self::e($news['titre']) . '" src="' . self::e($news['chemin_image']) . '"></div>' : '';
            $newsHtml .= '<article class="tdw-news-card">' . $image
                . '<div class="tdw-news-body">'
                . '<time class="tdw-news-date" datetime="' . self::e($news['date_publication']) . '">' . self::e(FormatHelper::dateFr($news['date_publication'])) . '</time>'
                . '<h3>' . self::e($news['titre']) . '</h3>'
                . '<p class="tdw-news-excerpt">' . self::e($news['resume']) . '</p>'
                . '<details class="tdw-news-more"><summary>' . self::e($p['lib_lire']) . '</summary><p>' . nl2br(self::e($news['contenu'])) . '</p></details>'
                . '</div></article>';
        }
        $partnersHtml = self::rendreRuchePartenaires($partenaires);
        $content = '<section class="tdw-hero tdw-home-hero">'
            . '<div class="container py-5">'
            . '<div class="tdw-home-grid">'
            . '<div class="tdw-home-copy">'
            . '<h1 class="tdw-site-title">' . self::e($title) . '</h1>'
            . '<p class="tdw-prose">' . $description . '</p>'
            . '<div class="tdw-home-actions"><a class="btn tdw-btn-primary" href="' . $loginUrl . '">' . (Auth::check() && !Auth::hasRole('porteur') ? self::e($p['lib_espace']) : self::e($p['bouton_depot'])) . '</a><a class="btn tdw-btn-quiet" href="' . self::e(self::url('accueil', 'section', ['section' => 'appels'])) . '">' . self::e(Language::t('see_calls')) . '</a></div>'
            . '<div class="tdw-stat-strip tdw-home-stats"><div><strong>' . (int) ($chiffres['total_projets'] ?? 0) . '</strong><span>' . self::e(Language::t('tracked_files')) . '</span></div><div><strong>' . (int) ($chiffres['appels_ouverts'] ?? 0) . '</strong><span>' . self::e(Language::t('open_calls')) . '</span></div><div><strong>' . (int) ($chiffres['etablissements'] ?? 0) . '</strong><span>' . self::e(Language::t('establishments')) . '</span></div><div><strong>' . (int) ($chiffres['partenaires_internationaux'] ?? 0) . '</strong><span>' . self::e(Language::t('partners')) . '</span></div></div></div>'
            . '<div class="tdw-home-carousel">' . $slides . '</div></div></div></section>';
        if (!$callHtml) {
            $callHtml = '<p>' . self::e($p['lib_sans_appel']) . '</p>';
        }
        if (!str_contains($callHtml, 'section-mobilite')) {
            $callHtml .= '<a id="section-mobilite" href="index.php?nature=mobilite#section-projets" class="btn tdw-btn-outline">' . self::e($p['lib_mobilite']) . '</a>';
        }
        $content .= '<section id="section-appels" class="tdw-home-section tdw-home-calls">'
            . '<div class="container"><div class="tdw-home-section-head">'
            . '<p class="tdw-section-kicker">' . self::e(Language::t('funding_opportunities')) . '</p>'
            . '<h2 class="tdw-section-heading">' . self::e($p['titre_appels']) . '</h2>'
            . '<p class="tdw-home-section-intro">Découvrez les guichets actuellement ouverts pour préparer une intention, un projet ou une coopération internationale.</p></div>'
            . '<div class="tdw-home-call-carousel" data-home-calls-carousel>'
            . '<button class="tdw-home-call-arrow" type="button" data-calls-prev aria-label="Appel précédent">‹</button>'
            . '<div class="tdw-home-call-viewport"><div class="tdw-home-call-track">' . $callHtml . '</div></div>'
            . '<button class="tdw-home-call-arrow" type="button" data-calls-next aria-label="Appel suivant">›</button></div>'
            . '<div class="tdw-home-call-dots" aria-label="Choisir un appel">';
        foreach ($calls as $index => $_) {
            $content .= '<button type="button" data-calls-dot="' . (int) $index . '"' . ($index === 0 ? ' class="is-active" aria-current="true"' : '') . ' aria-label="Afficher l’appel ' . ((int) $index + 1) . '"></button>';
        }
        $content .= '</div><a class="btn tdw-btn-primary tdw-home-call-all" href="' . self::e(self::url('accueil', 'section', ['section' => 'appels'])) . '">' . self::e($p['lib_tous_appels']) . '</a></div></section>';
        $content .= '<section id="section-apropos" class="tdw-home-section tdw-home-news">'
            . '<div class="container"><div class="tdw-home-section-head">'
            . '<h2 class="tdw-section-heading">' . self::e($p['titre_actualites']) . '</h2></div>'
            . '<div class="tdw-news-grid">' . ($newsHtml ?: '<p>' . self::e($p['lib_sans_actualite']) . '</p>') . '</div>'
            . '<div class="tdw-video-showcase">'
            . '<div class="tdw-video-frame"><video controls preload="metadata" poster="' . $poster . '"><source src="' . $video . '" type="video/mp4">' . self::e($p['lib_sans_video']) . '</video></div>'
            . '</div></div></section>';
        $content .= '<section id="section-projets" class="tdw-partners-section">'
            . '<div class="container"><div class="tdw-partners-heading">'
            . '<h2 class="tdw-section-heading">' . self::e($p['lib_titre_partenaires'] ?? 'Partenaires internationaux') . '</h2></div></div>'
            . '<div class="tdw-watch-box" data-watch-dock>' . ($partnersHtml ?: '<p class="tdw-partners-empty">Aucun partenaire avec logo n’est publié pour le moment.</p>') . '</div></section>';
        (new PublicLayoutView($this->context))->render($title, $content);
    }

    private static function organiserRuche(array $items): array
    {
        $total = count($items);
        if ($total === 0) {
            return [];
        }
        if ($total <= 4) {
            return [$items];
        }
        $plans = [
            5 => [3, 2],
            6 => [3, 3],
            7 => [2, 3, 2],
            8 => [3, 2, 3],
            9 => [3, 3, 3],
            10 => [3, 4, 3],
            11 => [4, 3, 4],
            12 => [4, 4, 4],
            13 => [4, 5, 4],
        ];
        $tailles = $plans[$total] ?? [];
        if (!$tailles) {
            $reste = $total;
            $pair = false;
            while ($reste > 0) {
                $pas = min($reste, $pair ? 4 : 5);
                $tailles[] = $pas;
                $reste -= $pas;
                $pair = !$pair;
            }
        }
        $lignes = [];
        $curseur = 0;
        foreach ($tailles as $taille) {
            $lignes[] = array_slice($items, $curseur, $taille);
            $curseur += $taille;
        }
        return $lignes;
    }

    private static function rendreRuchePartenaires(array $partenaires): string
    {
        $lignes = self::organiserRuche($partenaires);
        if (!$lignes) {
            return '';
        }
        $html = '<div class="tdw-watch-cloud">';
        $nbPrecedent = 0;
        $decalage = false;
        foreach ($lignes as $ligne) {
            $nbCourant = count($ligne);
            $decalage = ($nbCourant === $nbPrecedent) ? !$decalage : false;
            $nbPrecedent = $nbCourant;
            $html .= '<div class="tdw-watch-row' . ($decalage ? ' is-offset' : '') . '">';
            foreach ($ligne as $partenaire) {
                $nom = self::e($partenaire['nom']);
                $logo = self::e($partenaire['logo']);
                $site = trim((string) ($partenaire['site_web'] ?? ''));
                $img = '<img src="' . $logo . '" alt="Logo ' . $nom . '" loading="lazy" draggable="false">';
                if ($site !== '' && preg_match('~^https?://~i', $site)) {
                    $html .= '<a class="tdw-watch-bubble" href="' . self::e($site) . '" target="_blank" rel="noopener noreferrer" aria-label="Visiter le site officiel de ' . $nom . '">' . $img . '</a>';
                } else {
                    $html .= '<div class="tdw-watch-bubble" role="img" tabindex="0" aria-label="' . $nom . '">' . $img . '</div>';
                }
            }
            $html .= '</div>';
        }
        return $html . '</div>';
    }

    public static function equipes(array $membres, array $p): TableView
    {
        return new TableView('table-equipes', [
            ['key' => 'titre', 'label' => $p['lib_col_projet'], 'merge' => true, 'merge_scope_key' => 'id_projet'],
            ['key' => 'etablissement_sigle', 'label' => $p['lib_col_etablissement']],
            ['key' => 'nom_complet', 'label' => $p['lib_col_membre']],
            ['key' => 'grade', 'label' => $p['lib_col_grade'], 'merge' => true, 'merge_scope_key' => 'id_projet'],
            ['key' => 'role_projet', 'label' => $p['lib_col_role']],
            ['key' => 'statut_libelle', 'label' => $p['lib_col_statut']],
        ], $membres);
    }
}
