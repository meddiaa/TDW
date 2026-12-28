<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/** Composant Vue réutilisable du pied de page public. */
class FooterView extends View
{
    private array $parametres;

    public function __construct(array $parametres, private array $pages = [])
    {
        $this->parametres = $parametres;
    }

    public function render(): string
    {
        $titre = self::e($this->parametres['titre_site'] ?? 'Plateforme Nationale MESRS');
        $email = self::e($this->parametres['email_contact'] ?? 'cooperation-scientifique@mesrs.dz');
        $tel = self::e($this->parametres['telephone_contact'] ?? '+213 (0) 23 23 80 00');
        $annee = date('Y');

        $html = '<footer id="section-contact" class="tdw-footer">';
        $html .= '<div class="container"><div class="tdw-footer-grid">';
        $html .= '<section class="tdw-footer-block"><h2>' . $titre . '</h2><p>' . self::e($this->parametres['texte_pied'] ?? 'Ministère de l’Enseignement Supérieur et de la Recherche Scientifique — Suivi national des projets universitaires de recherche et de coopération internationale.') . '</p></section>';
        $html .= '<nav class="tdw-footer-block" aria-label="' . self::e(Language::t('quick_navigation')) . '"><h2>' . self::e(Language::t('quick_navigation')) . '</h2>';
        $html .= '<a href="' . self::e(self::url('accueil')) . '">' . self::e(Language::t('home')) . '</a>';
        $html .= '<a href="' . self::e(self::url('accueil', 'section', ['section' => 'appels'])) . '">' . self::e(Language::t('open_calls')) . '</a>';
        $html .= '<a href="' . self::e(self::url('accueil', 'section', ['section' => 'projets'])) . '">' . self::e(Language::t('tracked_projects')) . '</a></nav>';
        $html .= '<section class="tdw-footer-block"><h2>' . self::e($this->parametres['lib_contact'] ?? 'Contact') . '</h2><p><a href="mailto:' . $email . '">' . $email . '</a></p><p>' . self::e($this->parametres['lib_standard'] ?? 'Standard') . ' : <span class="tdw-tabular">' . $tel . '</span></p><p>' . self::e($this->parametres['lib_pays'] ?? 'Algérie') . '</p></section>';
        $html .= '<nav class="tdw-footer-block" aria-label="' . self::e(Language::t('public_guides')) . '"><h2>' . self::e(Language::t('public_guides')) . '</h2>';
        foreach ($this->pages as $page) {
            $url = self::url('accueil', 'page', ['id' => $page['id_page']]);
            $html .= '<a href="' . self::e($url) . '">' . self::e($page['titre']) . '</a>';
        }
        $html .= '</nav></div><div class="tdw-footer-bottom"><span>' . $titre . ' · ' . $annee . '</span></div></div></footer>';

        return $html;
    }
}
