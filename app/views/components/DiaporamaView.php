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

        $total = count($this->diapositives);
        $html = '<div class="tdw-diaporama-section" aria-roledescription="carousel" aria-label="Diaporama des axes nationaux">';
        $html .= '<div class="tdw-diaporama-cadre" data-diapo-total="' . $total . '">';
        $html .= '<div class="tdw-diaporama-viewport">';
        $html .= '<div class="tdw-diaporama-piste">';

        foreach ($this->diapositives as $index => $diapo) {
            $titre = self::e($diapo['titre'] ?? '');
            $sousTitre = self::e($diapo['sous_titre'] ?? '');
            $rawChemin = trim((string) ($diapo['chemin_image'] ?? ''));
            if ($rawChemin !== '' && !preg_match('#^(?:https?:|data:|/)#i', $rawChemin) && !str_contains($rawChemin, '?')) {
                $diskPath = TDW_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rawChemin);
                if (is_file($diskPath)) {
                    $rawChemin .= '?v=' . (int) filemtime($diskPath);
                }
            }
            $chemin = self::e($rawChemin);
            $lien = trim((string) ($diapo['lien_cible'] ?? ''));
            $isFirst = ($index === 0);
            $priorityAttr = $isFirst ? ' fetchpriority="high"' : '';
            $activeClass = $isFirst ? ' is-active' : '';

            $html .= '<article class="tdw-diapo-slide' . $activeClass . '" data-diapo-index="' . $index . '" aria-roledescription="slide" aria-label="Diapositive ' . ($index + 1) . ' sur ' . $total . '">';
            $html .= '<div class="tdw-diapo-media">';
            $html .= '<img src="' . $chemin . '" alt="' . $titre . '" width="1000" height="400" loading="eager" decoding="async" draggable="false"' . $priorityAttr . ' />';
            $html .= '</div>';
            $html .= '<div class="tdw-diapo-legende">';
            $html .= '<div class="tdw-diapo-legende-copy"><strong>' . $titre . '</strong>';
            if ($sousTitre !== '') {
                $html .= '<span class="d-block">' . $sousTitre . '</span>';
            }
            $html .= '</div>';
            if ($lien !== '') {
                $html .= '<a href="' . self::e($lien) . '" class="btn btn-sm tdw-btn-primary tdw-diapo-cta">Consulter</a>';
            }
            $html .= '</div></article>';
        }

        $html .= '</div></div>';
        if ($total > 1) {
            $html .= '<div class="tdw-diapo-progress" aria-hidden="true"><span class="tdw-diapo-progress-bar"></span></div>';
            $html .= '<div class="tdw-diapo-controls" aria-label="Contrôles du diaporama">';
            $html .= '<button type="button" class="tdw-diapo-arrow tdw-diapo-prev" data-diapo-prev aria-label="Diapositive précédente"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M10 3.5L5.5 8L10 12.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
            $html .= '<div class="tdw-diapo-dots">';
            foreach ($this->diapositives as $index => $_) {
                $dotActive = ($index === 0) ? ' class="is-active" aria-current="true"' : '';
                $html .= '<button type="button"' . $dotActive . ' data-diapo-dot="' . $index . '" aria-label="Afficher la diapositive ' . ($index + 1) . '"></button>';
            }
            $html .= '</div>';
            $html .= '<button type="button" class="tdw-diapo-arrow tdw-diapo-next" data-diapo-next aria-label="Diapositive suivante"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3.5L10.5 8L6 12.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
            $html .= '</div>';
        }
        $html .= '</div>';
        $html .= '</div>';

        return $html;
    }
}
