<?php
declare(strict_types=1);

/**
 * Perlindungan CSRF berbasis token sesi.
 */
final class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::SESSION_KEY];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . Helpers::e(self::token()) . '">';
    }

    public static function verify(?string $submittedToken = null): bool
    {
        $token = $submittedToken ?? ($_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $sessionToken = $_SESSION[self::SESSION_KEY] ?? '';
        if ($token === '' || $sessionToken === '') {
            return false;
        }
        return hash_equals($sessionToken, (string) $token);
    }

    public static function requireValid(): void
    {
        if (!self::verify()) {
            if (Helpers::isAjax()) {
                Helpers::json(['ok' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 403);
            }
            Helpers::setFlash('danger', 'Sesi formulir kadaluarsa atau token CSRF tidak valid. Silakan coba lagi.');
            $referer = $_SERVER['HTTP_REFERER'] ?? '';
            if ($referer !== '') {
                header('Location: ' . $referer);
                exit;
            }
            Helpers::redirect('dashboard');
        }
    }
}

