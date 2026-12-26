<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Composant Vue orienté objet du diaporama CSS de 4 images (Cours CSS Objectif 4) :
 * - Alimenté à 100 % depuis la table diapositive
 * - Marges latérales de 5 %, séparation noire de 2 %, défilement gauche->droite lent, arrêt au survol
 */
class DiaporamaView extends View
{
    private array $diapositives;

    public function __construct(array $diapositives)
    {
        $this->diapositives = $diapositives;
    }

    public function render(): string
    {
        if (empty($this->diapositives)) {
            return '';
        }

        $html = '<section class="tdw-diaporama-section" aria-label="Diaporama des axes nationaux">';
        $html .= '<div class="tdw-diaporama-cadre">';
        $html .= '<div class="tdw-diaporama-piste">';

        foreach ($this->diapositives as $diapo) {
            $titre = self::e($diapo['titre'] ?? '');
            $sousTitre = self::e($diapo['sous_titre'] ?? '');
            $chemin = self::e($diapo['chemin_image'] ?? '');
            $lien = trim((string) ($diapo['lien_cible'] ?? ''));

            $html .= '<div class="tdw-diapo-slide">';
            $html .= '<img src="' . $chemin . '" alt="' . $titre . '" title="' . $titre . '" />';
            $html .= '<div class="tdw-diapo-legende">';
            $html .= '<div><strong>' . $titre . '</strong>';
            if ($sousTitre !== '') {
                $html .= '<span class="d-block">' . $sousTitre . '</span>';
            }
            $html .= '</div>';

            if ($lien !== '') {
                $html .= '<a href="' . self::e($lien) . '" class="btn btn-sm tdw-btn-primary">Consulter</a>';
            }
            $html .= '</div>';
            $html .= '</div>';
        }

        $html .= '</div>';
        $html .= '</div>';
        $html .= '</section>';

        return $html;
    }
}
