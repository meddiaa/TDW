<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Classe de base pour toutes les vues orientées objet (Cours 6 Objectif 9).
 * Fournit l'échappement systématique anti-XSS (htmlspecialchars) et la génération d'URLs.
 */
abstract class View
{
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }

    public static function url(string $controller = 'accueil', string $action = 'index', array $params = []): string
    {
        $query = array_merge(['c' => $controller, 'a' => $action], $params);
        return 'index.php?' . http_build_query($query);
    }
}
