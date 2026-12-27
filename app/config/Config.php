<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Configuration centrale de l'application et de la base de données MySQL.
 * Pour l'évaluation sur un WampServer standard (port 3306), modifier DB_PORT à 3306.
 */
class Config
{
    public const DB_HOST = '127.0.0.1';
    public const DB_PORT = 3308; // 3308 sur ce poste WampServer ; 3306 par défaut
    public const DB_NAME = 'TDW';
    public const DB_USER = 'root';
    public const DB_PASS = '';
    public const DB_CHARSET = 'utf8mb4';

    public const APP_DEFAULT_CONTROLLER = 'accueil';
    public const APP_DEFAULT_ACTION = 'index';

    // Activer après configuration du transport PHP et de l’adresse publique.
    public const ENVOI_MAIL = false;
    public const URL_SITE = 'http://localhost/Projet_vf/';

    public const UPLOAD_MAX_BYTES = 5242880; // 5 Mo
    public const CONFIRMATION_DELAY_HOURS = 24;
}
