<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Composant Vue orienté objet du menu horizontal permanent (sticky) à 2 niveaux (Cours CSS Objectif 3).
 * Les éléments de niveau 1 et les sous-menus de niveau 2 proviennent dynamiquement de la table menu_navigation.
 */
class NavbarView extends View
{
    private array $menuArbre;

    public function __construct(array $menuArbre, private array $params = [])
    {
        $this->menuArbre = $menuArbre;
    }

    public function render(): string
    {
        $homeUrl = self::e(self::url('accueil', 'index'));
        $locale = Language::current();

        $html = '<div class="tdw-public-topbar"><div class="tdw-public-topbar-inner">';
        $html .= '<a href="' . $homeUrl . '" class="tdw-public-brand">';
        $html .= empty($this->params['logo_site']) ? '<span class="tdw-brand-mark">' . self::e($this->params['lib_marque']) . '</span>'
            : '<img src="' . self::e($this->params['logo_site']) . '" alt="Logo de la plateforme" height="48">';
        $html .= '<span>' . self::e($this->params['nom_court'] ?? 'Projets Universitaires DZ') . '</span></a>';
        $html .= '</div></div>';
        $html .= '<header class="tdw-navbar-sticky">';
        $html .= '<div class="tdw-navbar-inner">';

        // Menu horizontal dynamique à 2 niveaux (sous-menus affichés au survol CSS :hover)
        $html .= '<button class="btn btn-outline-light tdw-menu-toggle" aria-expanded="false" aria-controls="navigation">' . self::e(Language::t('menu')) . '</button>';
        $html .= '<div id="navigation"><nav aria-label="' . self::e(Language::t('navigation')) . '">';
        $html .= '<ul class="tdw-menu-principal">';

        foreach ($this->menuArbre as $item) {
            $titre = self::e(Language::menu((string) $item['titre']));
            $url = self::e($item['url']);
            $pages = ['Appels' => 'appels', 'Projets' => 'projets', 'Mobilité' => 'mobilite',
                'À propos' => 'apropos', 'Contact' => 'contact'];
            if (isset($pages[$item['titre']])) {
                $url = self::e(self::url('accueil', 'section', ['section' => $pages[$item['titre']]]));
            }
            $enfants = $item['enfants'] ?? [];
            $hasChildren = !empty($enfants);

            $html .= '<li class="tdw-menu-item">';
            $html .= '<a href="' . $url . '">' . $titre;
            if ($hasChildren) {
                $html .= ' <span class="tdw-caret" aria-hidden="true"></span>';
            }
            $html .= '</a>';

            if ($hasChildren) {
                $html .= '<ul class="tdw-sous-menu">';
                foreach ($enfants as $enfant) {
                    parse_str((string) parse_url($enfant['url'], PHP_URL_QUERY), $childParams);
                    unset($childParams['c'], $childParams['a']);
                    $childUrl = $item['titre'] === 'Appels' ? self::url('accueil', 'section', ['section' => 'appels'] + $childParams)
                        : ($item['titre'] === 'Projets' ? self::url('accueil', 'section', ['section' => 'projets'] + $childParams)
                        : self::url('accueil', 'section', ['section' => 'mobilite'] + $childParams));
                    $html .= '<li><a href="' . self::e($childUrl) . '">' . self::e(Language::menu((string) $enfant['titre'])) . '</a></li>';
                }
                $html .= '</ul>';
            }

            $html .= '</li>';
        }

        $html .= '</ul>';
        $html .= '</nav></div>';

        $html .= '<div class="tdw-nav-actions">';
        if (Auth::check()) {
            $user = Auth::user();
            $nomAffiche = self::e(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? ''));
            $espaceUrl = self::e(Auth::dashboardUrl());
            $logoutUrl = self::e(self::url('auth', 'logout'));

            $html .= '<a href="' . $espaceUrl . '" class="tdw-nav-btn-cta">' . self::e(Language::t('space')) . '</a>';
            $html .= '<form action="' . $logoutUrl . '" method="post" class="d-inline m-0">';
            $html .= Csrf::field();
            $html .= '<button type="submit" class="btn btn-sm tdw-nav-link-ghost" data-confirm="' . self::e(Language::t('confirm_logout')) . '">' . self::e(Language::t('logout')) . '</button>';
            $html .= '</form>';
        } else {
            $loginUrl = self::e(self::url('auth', 'login'));
            $registerUrl = self::e(self::url('auth', 'register'));
            $html .= '<a href="' . $loginUrl . '" class="tdw-nav-link-ghost">' . self::e(Language::t('login')) . '</a>';
            $html .= '<a href="' . $registerUrl . '" class="tdw-nav-btn-cta">' . self::e(Language::t('register')) . '</a>';
        }

        $html .= '<div class="tdw-language-switch" aria-label="' . self::e(Language::t('language')) . '">';
        foreach (['fr' => 'FR', 'en' => 'EN'] as $code => $label) {
            $active = $locale === $code ? ' aria-current="true" class="is-active"' : '';
            $html .= '<a href="' . self::e(Language::switchUrl($code)) . '"' . $active . '>' . $label . '</a>';
        }
        $html .= '</div>';

        $html .= '</div>';
        $html .= '</div></header>';

        return $html;
    }
}
