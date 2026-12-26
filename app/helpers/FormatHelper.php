<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Bibliothèque centralisée de fonctions utilitaires réutilisables (Sujet p. 6).
 */
class FormatHelper
{
    /**
     * Normalise une chaîne en minuscules sans espaces superflus pour recherches et dédoublonnage sous utf8mb4_bin.
     */
    public static function normaliserTexte(string $texte): string
    {
        $clean = preg_replace('/\s+/u', ' ', trim($texte));
        return mb_strtolower((string) $clean, 'UTF-8');
    }

    /**
     * Formate une date SQL (YYYY-MM-DD ou DATETIME) au format français JJ/MM/AAAA.
     */
    public static function dateFr(?string $dateSql, string $fallback = 'Non renseignée'): string
    {
        if ($dateSql === null || trim($dateSql) === '') {
            return $fallback;
        }
        $timestamp = strtotime($dateSql);
        if ($timestamp === false) {
            return $fallback;
        }
        return date('d/m/Y', $timestamp);
    }

    /**
     * Formate une date et heure SQL au format français JJ/MM/AAAA à HH:MM.
     */
    public static function dateTimeFr(?string $dateTimeSql, string $fallback = '—'): string
    {
        if ($dateTimeSql === null || trim($dateTimeSql) === '') {
            return $fallback;
        }
        $timestamp = strtotime($dateTimeSql);
        if ($timestamp === false) {
            return $fallback;
        }
        return date('d/m/Y à H:i', $timestamp);
    }

    /**
     * Formate l'estimation budgétaire d'un projet en tenant compte du caractère facultatif (ex. Mobilité ECM).
     */
    public static function budgetEstime(?string $montant, string $devise = 'DZD', bool $budgetRequis = true): string
    {
        if ($montant === null || $montant === '') {
            return $budgetRequis ? 'À estimer au brouillon' : 'Facultatif (bourses de mobilité)';
        }
        $formatted = number_format((float) $montant, 2, ',', ' ');
        return $formatted . ' ' . $devise;
    }

    /**
     * Retourne la classe CSS de badge correspondant au code de couleur d'un statut.
     */
    public static function badgeClass(string $couleurCode): string
    {
        $map = [
            'emerald' => 'tdw-badge tdw-badge-emerald',
            'crimson' => 'tdw-badge tdw-badge-crimson',
            'amber' => 'tdw-badge tdw-badge-amber',
            'ochre' => 'tdw-badge tdw-badge-ochre',
            'blue' => 'tdw-badge tdw-badge-blue',
            'indigo' => 'tdw-badge tdw-badge-indigo',
            'purple' => 'tdw-badge tdw-badge-purple',
            'slate' => 'tdw-badge tdw-badge-slate',
            'muted' => 'tdw-badge tdw-badge-muted',
        ];
        return $map[$couleurCode] ?? 'tdw-badge tdw-badge-slate';
    }
}
