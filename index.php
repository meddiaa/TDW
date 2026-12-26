<?php
/**
 * Point d'entrée unique (Front Controller) — Projet TDW 2CS-SIL (2026/2027).
 * Aucun fichier .htaccess requis : le routage s'effectue via index.php?c=...&a=...
 */

define('TDW_APP', true);
define('TDW_ROOT', __DIR__);

date_default_timezone_set('Africa/Algiers');

/**
 * Chargement automatique des classes selon l'arborescence MVC du projet (une classe par fichier).
 */
spl_autoload_register(function (string $className): void {
    if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $className)) {
        return;
    }

    $directories = [
        '/app/config/',
        '/app/core/',
        '/app/helpers/',
        '/app/models/',
        '/app/controllers/',
        '/app/views/layouts/',
        '/app/views/components/',
        '/app/views/public/',
        '/app/views/porteur/',
        '/app/views/gestionnaire/',
        '/app/views/ministere/',
        '/app/views/admin/',
    ];

    foreach ($directories as $relativeDir) {
        $filePath = TDW_ROOT . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir) . $className . '.php';
        if (is_file($filePath)) {
            require_once $filePath;
            return;
        }
    }
});

Session::start();

$router = new Router();
$router->dispatch();
