<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Classe dédiée à la connexion PDO vers MySQL (Cours 5 & Cours 6 Objectif 9).
 * Désactive l'émulation des requêtes préparées pour renforcer la sécurité contre les injections SQL.
 */
class Database
{
    private static ?PDO $instance = null;

    private function __construct()
    {
    }

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                Config::DB_HOST,
                Config::DB_PORT,
                Config::DB_NAME,
                Config::DB_CHARSET
            );

            try {
                $pdo = new PDO($dsn, Config::DB_USER, Config::DB_PASS);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
                $pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_bin');
                self::$instance = $pdo;
            } catch (PDOException $ex) {
                http_response_code(500);
                exit(
                    'Erreur de connexion à la base de données TDW : '
                    . htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8')
                );
            }
        }

        return self::$instance;
    }
}
