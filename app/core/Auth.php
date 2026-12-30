<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Gestion de l'utilisateur authentifié et de ses droits par rôle.
 */
class Auth
{
    private const SESSION_USER_KEY = 'auth_user';

    public static function check(): bool
    {
        $user = Session::get(self::SESSION_USER_KEY);
        return is_array($user) && !empty($user['id_utilisateur']);
    }

    public static function user(): ?array
    {
        $user = Session::get(self::SESSION_USER_KEY);
        return is_array($user) ? $user : null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user !== null ? (int) $user['id_utilisateur'] : null;
    }

    public static function role(): ?string
    {
        $user = self::user();
        return $user !== null ? (string) $user['role_code'] : null;
    }

    public static function etablissementId(): ?int
    {
        $user = self::user();
        if ($user === null || empty($user['id_etablissement'])) {
            return null;
        }
        return (int) $user['id_etablissement'];
    }

    public static function hasRole(string|array $roles): bool
    {
        $currentRole = self::role();
        if ($currentRole === null) {
            return false;
        }
        $allowed = is_array($roles) ? $roles : [$roles];
        return in_array($currentRole, $allowed, true);
    }

    public static function login(array $userRow): void
    {
        Session::regenerate();
        Session::set(self::SESSION_USER_KEY, [
            'id_utilisateur' => (int) $userRow['id_utilisateur'],
            'version_session' => (int) $userRow['version_session'],
            'photo' => $userRow['photo'],
            'login' => (string) $userRow['login'],
            'email' => (string) $userRow['email'],
            'nom' => (string) $userRow['nom'],
            'prenom' => (string) $userRow['prenom'],
            'grade' => (string) ($userRow['grade'] ?? ''),
            'role_code' => (string) $userRow['role_code'],
            'role_libelle' => (string) $userRow['role_libelle'],
            'id_etablissement' => !empty($userRow['id_etablissement']) ? (int) $userRow['id_etablissement'] : null,
            'etablissement_sigle' => (string) ($userRow['etablissement_sigle'] ?? ''),
            'etablissement_nom' => (string) ($userRow['etablissement_nom'] ?? ''),
        ]);
    }

    public static function verifierSession(?array $user): void
    {
        if (!$user || !$user['actif'] || $user['archived_at'] || !$user['email_confirme_le']
            || $user['statut_adhesion'] !== 'approuvee'
            || (int) $user['version_session'] !== (self::user()['version_session'] ?? 0)) {
            Session::remove(self::SESSION_USER_KEY);
            Session::regenerate();
        }
    }

    public static function logout(): void
    {
        Session::destroy();
    }

    public static function listeDossiers(mixed $liste): string
    {
        if ($liste === 'archives' && self::hasRole('porteur')) {
            return 'archives';
        }
        if ($liste === 'assignation' && self::hasRole('gestionnaire')) {
            return 'assignation';
        }
        return in_array($liste, ['preparation', 'soumis', 'retard', 'clotures'], true) ? $liste : '';
    }

    public static function dashboardUrl(): string
    {
        if (self::hasRole(['admin', 'ministere'])) {
            return View::url('consultation', 'index');
        }
        return View::url('espace', 'index');
    }
}
