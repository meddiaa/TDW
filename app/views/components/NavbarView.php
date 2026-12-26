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
    private int $nbCourrielsNonLus;

    public function __construct(array $menuArbre, int $nbCourrielsNonLus = 0, private array $params = [])
    {
        $this->menuArbre = $menuArbre;
        $this->nbCourrielsNonLus = $nbCourrielsNonLus;
    }

    public function render(): string
    {
        $homeUrl = self::e(self::url('accueil', 'index'));
        $outboxUrl = self::e(self::url('auth', 'courriels'));

        $html = '<header class="tdw-navbar-sticky">';
        $html .= '<div class="tdw-navbar-inner">';

        // Marque institutionnelle
        $html .= '<a href="' . $homeUrl . '" class="tdw-brand-link">';
        $html .= empty($this->params['logo_site']) ? '<span class="tdw-brand-mark">MESRS</span>'
            : '<img src="' . self::e($this->params['logo_site']) . '" alt="" height="36">';
        $html .= '<span>' . self::e($this->params['nom_court'] ?? 'Projets Universitaires DZ') . '</span>';
        $html .= '</a>';

        // Menu horizontal dynamique à 2 niveaux (sous-menus affichés au survol CSS :hover)
        $html .= '<button class="btn btn-outline-light tdw-menu-toggle" aria-expanded="false" aria-controls="navigation">Menu</button>';
        $html .= '<div id="navigation"><nav aria-label="Navigation principale">';
        $html .= '<ul class="tdw-menu-principal">';

        foreach ($this->menuArbre as $item) {
            $titre = self::e($item['titre']);
            $url = self::e($item['url']);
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
                    $html .= '<li><a href="' . self::e($enfant['url']) . '">' . self::e($enfant['titre']) . '</a></li>';
                }
                $html .= '</ul>';
            }

            $html .= '</li>';
        }

        $html .= '</ul>';
        $html .= '</nav>';

        // Actions de session et boîte de courriels simulés (confirmation 24h sous WampServer)
        $html .= '<div class="tdw-nav-actions">';
        $badgeNonLus = $this->nbCourrielsNonLus > 0
            ? ' <strong>(' . (int) $this->nbCourrielsNonLus . ')</strong>'
            : '';
        $html .= '<a href="' . $outboxUrl . '" class="tdw-outbox-pill" title="Boîte de réception locale des courriels de confirmation">';
        $html .= 'Courriels démo' . $badgeNonLus;
        $html .= '</a>';

        if (Auth::check()) {
            $user = Auth::user();
            $nomAffiche = self::e(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? ''));
            $espaceUrl = self::e(Auth::dashboardUrl());
            $logoutUrl = self::e(self::url('auth', 'logout'));

            $html .= '<a href="' . $espaceUrl . '" class="tdw-nav-btn-cta">Mon espace</a>';
            $html .= '<form action="' . $logoutUrl . '" method="post" class="d-inline m-0">';
            $html .= Csrf::field();
            $html .= '<button type="submit" class="btn btn-sm tdw-nav-link-ghost">Déconnexion</button>';
            $html .= '</form>';
        } else {
            $loginUrl = self::e(self::url('auth', 'login'));
            $registerUrl = self::e(self::url('auth', 'register'));
            $html .= '<a href="' . $loginUrl . '" class="tdw-nav-link-ghost">Connexion</a>';
            $html .= '<a href="' . $registerUrl . '" class="tdw-nav-btn-cta">Inscription</a>';
        }

        $html .= '</div>';
        $html .= '</div>';
        $html .= '</div></header>';

        return $html;
    }
}
