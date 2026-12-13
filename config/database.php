<?php
declare(strict_types=1);

$databaseUrl = getenv('DATABASE_URL') ?: ($_ENV['DATABASE_URL'] ?? '');

if ($databaseUrl !== '') {
    $parts = parse_url($databaseUrl);
    $scheme = $parts['scheme'] ?? 'pgsql';
    $driver = str_starts_with($scheme, 'mysql') ? 'mysql' : 'pgsql';
    $host = $parts['host'] ?? '';
    $port = (string) ($parts['port'] ?? ($driver === 'mysql' ? '3306' : '5432'));
    $dbname = isset($parts['path']) ? ltrim($parts['path'], '/') : '';
    $username = isset($parts['user']) ? urldecode($parts['user']) : '';
    $password = isset($parts['pass']) ? urldecode($parts['pass']) : '';

    parse_str($parts['query'] ?? '', $queryParams);
    $sslmode = $queryParams['sslmode'] ?? ($driver === 'pgsql' ? 'require' : '');

    return [
        'driver' => $driver,
        'host' => $host,
        'port' => $port,
        'dbname' => $dbname,
        'username' => $username,
        'password' => $password,
        'charset' => 'utf8mb4',
        'sslmode' => $sslmode,
    ];
}

$driver = getenv('DB_DRIVER') ?: ($_ENV['DB_DRIVER'] ?? 'pgsql');
$host = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? '');
$port = getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? ($driver === 'mysql' ? '3306' : '5432'));
$dbname = getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? '');
$username = getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? '');
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($_ENV['DB_PASS'] ?? '');
$sslmode = getenv('DB_SSLMODE') ?: ($_ENV['DB_SSLMODE'] ?? 'require');

return [
    'driver' => $driver,
    'host' => $host,
    'port' => $port,
    'dbname' => $dbname,
    'username' => $username,
    'password' => $password,
    'charset' => 'utf8mb4',
    'sslmode' => $sslmode,
];
