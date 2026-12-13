<?php
declare(strict_types=1);

/**
 * Manajemen sesi login admin.
 */
final class Auth
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $sessionName = Helpers::config('session_name', 'bp_invoice_session');
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');

        session_name((string) $sessionName);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => Helpers::baseUrl() !== '' ? Helpers::baseUrl() : '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function check(): bool
    {
        return !empty($_SESSION['auth_user_id']);
    }

    public static function id(): ?int
    {
        return isset($_SESSION['auth_user_id']) ? (int) $_SESSION['auth_user_id'] : null;
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }
        return [
            'id' => (int) $_SESSION['auth_user_id'],
            'username' => (string) ($_SESSION['auth_username'] ?? ''),
            'nama_lengkap' => (string) ($_SESSION['auth_nama'] ?? ''),
        ];
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['auth_user_id'] = (int) $user['id'];
        $_SESSION['auth_username'] = (string) $user['username'];
        $_SESSION['auth_nama'] = (string) $user['nama_lengkap'];
    }

    public static function updateName(string $nama): void
    {
        $_SESSION['auth_nama'] = $nama;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            if (Helpers::isAjax()) {
                Helpers::json(['ok' => false, 'message' => 'Sesi login berakhir.'], 401);
            }
            Helpers::redirect('login');
        }
    }
}

