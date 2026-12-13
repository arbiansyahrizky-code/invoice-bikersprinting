<?php
declare(strict_types=1);

/**
 * Kumpulan fungsi bantu global (escaping, format Rupiah, tanggal Indonesia, WA, URL, flash).
 */
final class Helpers
{
    private static ?array $appConfig = null;

    public static function config(?string $key = null, mixed $default = null): mixed
    {
        if (self::$appConfig === null) {
            self::$appConfig = require __DIR__ . '/../config/app.php';
        }
        if ($key === null) {
            return self::$appConfig;
        }
        return self::$appConfig[$key] ?? $default;
    }

    public static function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function baseUrl(): string
    {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $base = rtrim($scriptDir, '/');
        return $base === '' ? '' : $base;
    }

    public static function url(string $path = ''): string
    {
        $clean = ltrim($path, '/');
        return self::baseUrl() . ($clean === '' ? '/' : '/' . $clean);
    }

    public static function asset(string $path): string
    {
        $clean = ltrim($path, '/');
        return self::baseUrl() . '/' . $clean;
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . self::url($path));
        exit;
    }

    public static function rupiah(float|int|string $amount): string
    {
        $num = (float) $amount;
        return 'Rp ' . number_format($num, 0, ',', '.');
    }

    public static function rupiahSisa(float|int|string $amount): string
    {
        $num = (float) $amount;
        if ($num < 0) {
            return '+ Rp ' . number_format(abs($num), 0, ',', '.');
        }
        if ($num > 0) {
            return '- Rp ' . number_format($num, 0, ',', '.');
        }
        return 'Rp 0';
    }

    public static function formatNumber(float|int|string $amount): string
    {
        return number_format((float) $amount, 0, ',', '.');
    }

    public static function formatQty(float|int|string $qty): string
    {
        $num = (float) $qty;
        if (abs($num - round($num)) < 0.0001) {
            return (string) (int) round($num);
        }
        return rtrim(rtrim(number_format($num, 2, ',', '.'), '0'), ',');
    }

    public static function tanggalIndo(string $date): string
    {
        $bulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        $ts = strtotime($date);
        if ($ts === false) {
            return $date;
        }
        $d = (int) date('j', $ts);
        $m = (int) date('n', $ts);
        $y = date('Y', $ts);
        return $d . ' ' . ($bulan[$m] ?? '') . ' ' . $y;
    }

    /**
     * Menormalisasi nomor WhatsApp menjadi format 62xxxxxxxxxx.
     * Mengembalikan string kosong jika format tidak valid.
     */
    public static function normalizeWa(string $input): string
    {
        $digits = preg_replace('/\D+/', '', $input) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }
        if (!preg_match('/^62[0-9]{8,14}$/', $digits)) {
            return '';
        }
        return $digits;
    }

    /**
     * Mengubah nomor HP +62 / 62 menjadi format lokal 08xxxx untuk watermark.
     */
    public static function toLocalPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '62')) {
            return '0' . substr($digits, 2);
        }
        return $digits !== '' ? $digits : $phone;
    }

    public static function setFlash(string $type, string $message): void
    {
        $_SESSION['_flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    public static function popFlash(): ?array
    {
        if (empty($_SESSION['_flash'])) {
            return null;
        }
        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $flash;
    }

    public static function isAjax(): bool
    {
        $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        return strtolower($requestedWith) === 'xmlhttprequest'
            || str_contains(strtolower($accept), 'application/json');
    }

    public static function json(array $payload, int $statusCode = 200): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

