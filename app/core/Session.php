<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Gestionnaire de session PHP et messages flash (Cours 5 — Sessions).
 */
class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            // Le dossier du projet reste inscriptible même lorsque le tmp Wamp est restreint.
            $sessionDir = TDW_ROOT . DIRECTORY_SEPARATOR . '.sessions';
            if (!is_dir($sessionDir)) {
                mkdir($sessionDir, 0700, true);
            }
            if (is_dir($sessionDir) && is_writable($sessionDir)) {
                session_save_path($sessionDir);
            }
            session_set_cookie_params([
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public static function regenerate(): void
    {
        self::start();
        session_regenerate_id(true);
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function remove(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    public static function destroy(): void
    {
        self::start();
        session_unset();
        session_destroy();
        $_SESSION = [];
    }

    public static function flash(string $type, string $message): void
    {
        self::start();
        $_SESSION['_flashes'][] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    public static function pullFlashes(): array
    {
        self::start();
        $flashes = $_SESSION['_flashes'] ?? [];
        unset($_SESSION['_flashes']);
        return $flashes;
    }
}
