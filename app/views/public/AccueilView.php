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

    public function render(): void
    {
        $p = $this->context['parametres'] ?? [];
        $title = $p['titre_site'] ?? 'Plateforme nationale';
        $description = self::e($p['description_site'] ?? '');
        $chiffres = $this->context['chiffres'] ?? [];
        $calls = $this->context['appels'] ?? [];
        $actualites = $this->context['actualites'] ?? [];
        $membres = $this->context['membres'] ?? [];

        $table = self::equipes($membres, $p);
        $slides = (new DiaporamaView($this->context['diapositives'] ?? []))->render();
        $loginUrl = self::e(Auth::check() ? (Auth::hasRole('porteur') ? self::url('espace', 'nouveau') : Auth::dashboardUrl()) : self::url('auth', 'login'));
        $video = self::e($p['video_accueil'] ?? '');
        $poster = self::e($p['poster_video_accueil'] ?? '');

        $callHtml = '';
        foreach ($calls as $call) {
            $callHtml .= '<article class="tdw-call"' . ($call['programme_code'] === 'ERASMUS-ECM' && !str_contains($callHtml, 'section-mobilite') ? ' id="section-mobilite"' : '') . '><p class="small text-success mb-1">' . self::e($call['programme_nom']) . '</p>'
                . '<h3 class="h5">' . self::e($call['intitule']) . '</h3><p class="small mb-2">' . self::e($p['lib_cloture']) . ' : ' . self::e(FormatHelper::dateFr($call['date_cloture'])) . '</p>'
                . '<p class="mb-0 text-muted">' . self::e($call['description']) . '</p></article>';
        }
        $newsHtml = '';
        foreach ($actualites as $news) {
            $image = $news['chemin_image'] ? '<img loading="lazy" alt="" src="' . self::e($news['chemin_image']) . '">' : '';
            $newsHtml .= '<article class="tdw-news-item">' . $image . '<p class="small text-muted mb-1">' . self::e(FormatHelper::dateFr($news['date_publication'])) . '</p>'
                . '<h3 class="h5 mb-1">' . self::e($news['titre']) . '</h3><p class="mb-0">' . self::e($news['resume']) . '</p>'
                . '<details><summary>' . self::e($p['lib_lire']) . '</summary><p>' . nl2br(self::e($news['contenu'])) . '</p></details></article>';
        }
        $content = '<section class="tdw-hero">'
            . '<div class="container py-5">'
            . '<div class="row align-items-end g-4">'
            . '<div class="col-lg-8">'
            . '<h1 class="tdw-site-title">' . self::e($title) . '</h1>'
            . '<p class="tdw-prose">' . $description . '</p>'
            . '<a class="btn tdw-btn-primary mt-2" href="' . $loginUrl . '">' . (Auth::check() && !Auth::hasRole('porteur') ? self::e($p['lib_espace']) : self::e($p['bouton_depot'])) . '</a></div>'
            . '<div class="col-lg-4">'
            . '<div class="tdw-stat-strip"><strong>' . (int) ($chiffres['total_projets'] ?? 0) . '</strong><span>' . self::e($p['lib_projets']) . '</span><strong>' . (int) ($chiffres['appels_ouverts'] ?? 0) . '</strong><span>' . self::e($p['lib_appels']) . '</span></div></div></div></div></section>';
        $content .= $slides;
        if (!$callHtml) {
            $callHtml = '<p>' . self::e($p['lib_sans_appel']) . '</p>';
        }
        if (!str_contains($callHtml, 'section-mobilite')) {
            $callHtml .= '<a id="section-mobilite" href="index.php?nature=mobilite#section-projets" class="btn tdw-btn-outline">' . self::e($p['lib_mobilite']) . '</a>';
        }
        $content .= '<section id="section-appels"  class="container tdw-section">'
            . '<div class="d-flex flex-wrap gap-2 justify-content-between align-items-end mb-3"><div>'
            . '<h2 class="tdw-section-heading mb-0">' . self::e($p['titre_appels']) . '</h2></div>'
            . ($this->context['filtres']['filtre_prog'] !== '' ? '<a class="btn tdw-btn-outline btn-sm" href="index.php#section-appels">' . self::e($p['lib_tous_appels']) . '</a>' : '') . '</div>'
            . '<div class="tdw-calls">' . $callHtml . '</div></section>';
        $content .= '<section id="section-projets" class="container tdw-section">'
            . '<div class="d-flex flex-wrap gap-2 justify-content-between align-items-end mb-3"><div>'
            . '<h2 class="tdw-section-heading mb-0">' . self::e($p['titre_equipes']) . '</h2></div>'
            . (array_filter($this->context['filtres']) ? '<a class="btn tdw-btn-outline btn-sm" href="index.php#section-projets">' . self::e($p['lib_tous_projets']) . '</a>' : '')
            . '<button id="btn-ajax-refresh-equipes" class="btn tdw-btn-outline btn-sm" data-ajax-url="' . self::e(self::url('espace', 'equipes', $this->context['filtres'])) . '">' . self::e($p['lib_actualiser']) . '</button></div>'
            . '<div id="conteneur-table-equipes">' . $table->render() . '</div>'
            . '<p id="ajax-equipes-status" class="small text-muted mt-2" aria-live="polite"></p></section>';
        $content .= '<section id="section-apropos" class="container tdw-section">'
            . '<div class="row g-4">'
            . '<div class="col-lg-7">'
            . '<h2 class="tdw-section-heading">' . self::e($p['titre_actualites']) . '</h2>' . ($newsHtml ?: '<p>' . self::e($p['lib_sans_actualite']) . '</p>') . '</div>'
            . '<div class="col-lg-5">'
            . '<div class="tdw-video-frame"><video controls preload="metadata" poster="' . $poster . '"><source src="' . $video . '" type="video/mp4">' . self::e($p['lib_sans_video']) . '</video></div></div></div></section>';
        (new PublicLayoutView($this->context))->render($title, $content);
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
