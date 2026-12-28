<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Squelette de mise en page réutilisable pour l'interface publique et les pages d'authentification.
 */
class PublicLayoutView extends View
{
    private array $parametres;
    private array $menu;
    private array $pages;
    private bool $statistiques;
    private bool $carte;
    private bool $gestion;
    private bool $fiche;

    public function __construct(array $context)
    {
        $this->parametres = $context['parametres'] ?? [];
        $this->pages = $context['pages'] ?? [];
        $this->menu = $context['menu'] ?? [];
        $this->fiche = isset($context['projet']);
        $this->gestion = $context['gestion'] ?? false;
        $this->carte = ($context['rubrique'] ?? '') === 'carte' && isset($context['paysCarte']);
        $this->statistiques = $context['statistiques'] ?? false;
    }

    public function render(string $pageTitle, string $mainContentHtml, string $navigationEspace = ''): void
    {
        $locale = Language::current();
        $siteTitle = $this->parametres['titre_site'] ?? 'Plateforme Nationale des Projets Universitaires';
        $pageTitle = Language::current() === 'en' ? Language::translateHtml($pageTitle) : $pageTitle;
        $fullTitle = self::e($pageTitle === $siteTitle ? $siteTitle : $pageTitle . ' — ' . $siteTitle);
        $metaDesc = self::e($this->parametres['sous_titre_site'] ?? '');

        $navbar = new NavbarView($this->menu, $this->parametres);
        $alerts = new AlertView();
        $footer = new FooterView($this->parametres, $this->pages);

        $flashesHtml = $alerts->renderFlashes(Session::pullFlashes());
        $navbarHtml = $navbar->render();
        $contenu = '<main id="contenu">' . $mainContentHtml . '</main>' . $footer->render();
        if ($navigationEspace !== '') {
            // Le menu doit rester à côté du contenu jusqu’au bas du pied de page.
            $contenu = '<div class="espace">' . $navigationEspace . '<div class="espace-page">' . $contenu . '</div></div>';
        }
        $navbarHtml = Language::translateHtml($navbarHtml);
        $flashesHtml = Language::translateHtml($flashesHtml);
        $contenu = Language::translateHtml($contenu);
        $css = $this->statistiques ? '<link rel="stylesheet" href="assets/css/pages/statistiques.css?v=6">' : '';
        $scripts = $this->statistiques
            ? '<script src="assets/vendor/chartjs/chart.umd.min.js"></script><script src="assets/js/modules/statistiques.js?v=10"></script>'
            : '';

        if ($this->carte) {
            $css = '<link rel="stylesheet" href="assets/vendor/leaflet/leaflet.css">'
                . '<link rel="stylesheet" href="assets/css/pages/carte.css?v=3">';
            $scripts = '<script src="assets/vendor/leaflet/leaflet.js"></script>'
                . '<script src="assets/js/modules/carte.js?v=3"></script>';
        }

        $principal = $this->parametres['couleur_principale'] ?? '';
        $action = $this->parametres['couleur_action'] ?? '';
        if (preg_match('/^#[0-9a-f]{6}$/iD', $principal) && preg_match('/^#[0-9a-f]{6}$/iD', $action)) {
            $css .= '<style>:root{--ink-primary:' . $principal . ';--civic-emerald:' . $action
                . ';--civic-emerald-dark:color-mix(in srgb,' . $action . ' 80%,black)}</style>';
        }
        if ($this->fiche) $scripts .= '<script src="assets/js/modules/fiche-qr.js"></script>';
        if ($this->gestion) {
            $css .= '<link rel="stylesheet" href="assets/css/pages/gestion.css?v=7">';
            $scripts .= '<script src="assets/js/modules/gestion.js?v=3"></script>';
        }

        $skipLink = Language::current() === 'en' ? 'Skip to content' : 'Aller au contenu';
        echo <<<HTML
        <!DOCTYPE html>
        <html lang="{$locale}">
        <head>
            <meta charset="utf-8" />
            <meta name="viewport" content="width=device-width, initial-scale=1.0" />
            <meta name="description" content="{$metaDesc}" />
            <title>{$fullTitle}</title>
            <link rel="stylesheet" type="text/css" href="assets/vendor/bootstrap/bootstrap.min.css" />
            <link rel="stylesheet" type="text/css" href="assets/css/base/tokens-and-base.css?v=15" />
            <link rel="stylesheet" type="text/css" href="assets/css/components/navbar-and-diaporama.css?v=18" />
            <link rel="stylesheet" type="text/css" href="assets/css/components/tables-and-forms.css?v=16" />
            <link rel="stylesheet" type="text/css" href="assets/css/pages/spaces.css?v=55" />
            {$css}
        </head>
        <body>
            <a href="#contenu" class="visually-hidden-focusable">{$skipLink}</a>
            {$navbarHtml}
            {$flashesHtml}
            {$contenu}
            <div class="tdw-confirm-backdrop" id="tdw-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="tdw-confirm-title" aria-describedby="tdw-confirm-message" hidden>
                <div class="tdw-confirm-dialog">
                    <div class="tdw-confirm-header">
                        <span class="tdw-confirm-icon" aria-hidden="true">!</span>
                        <h2 id="tdw-confirm-title">Confirmation requise</h2>
                    </div>
                    <p id="tdw-confirm-message" class="tdw-confirm-message"></p>
                    <div class="tdw-confirm-actions">
                        <button type="button" class="btn tdw-btn-outline" id="tdw-confirm-cancel">Annuler</button>
                        <button type="button" class="btn tdw-btn-primary" id="tdw-confirm-accept">Confirmer</button>
                    </div>
                </div>
            </div>
            <script type="text/javascript" src="assets/vendor/jquery/jquery-3.7.1.min.js"></script>
            <script type="text/javascript" src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
            <script type="text/javascript" src="assets/js/modules/table-and-home.js?v=31"></script>
            {$scripts}
        </body>
        </html>
        HTML;
    }
}
