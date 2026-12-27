<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Composant Vue orienté objet du pied de page avec lien de contact électronique mailto: (Objectif 1.7).
 */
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

        $html = '<footer id="section-contact" class="tdw-footer py-4">';
        $html .= '<div class="container">';
        $html .= '<div class="row gy-3 align-items-center">';

        $html .= '<div class="col-md-7">';
        $html .= '<p class="fw-bold text-white mb-1">' . $titre . '</p>';
        $html .= '<p class="small mb-0">' . self::e($this->parametres['texte_pied'] ?? 'Ministère de l’Enseignement Supérieur et de la Recherche Scientifique — Suivi national des projets universitaires de recherche et de coopération internationale.') . '</p>';
        $html .= '</div>';

        $html .= '<div class="col-md-5 text-md-end">';
        $html .= '<p class="small mb-1">' . self::e($this->parametres['lib_contact']) . ' : <a href="mailto:' . $email . '">' . $email . '</a></p>';
        $html .= '<p class="small mb-0">' . self::e($this->parametres['lib_standard']) . ' : <span class="tdw-tabular">' . $tel . '</span> · ' . self::e($this->parametres['lib_pays']) . ' (' . $annee . ')</p>';
        $html .= '</div>';

        $html .= '</div>';
        $html .= '<nav aria-label="Guides" class="d-flex flex-wrap gap-3 mt-3">';
        foreach ($this->pages as $page) {
            $url = self::url('accueil', 'page', ['id' => $page['id_page']]);
            $html .= '<a href="' . self::e($url) . '">' . self::e($page['titre']) . '</a>';
        }
        $html .= '</nav>';
        $html .= '</div>';
        $html .= '</footer>';

        return $html;
    }
}
