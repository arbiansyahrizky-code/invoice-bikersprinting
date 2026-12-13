<?php
declare(strict_types=1);

/**
 * Konfigurasi koneksi database MySQL / MariaDB.
 * Sesuaikan host, dbname, username, dan password untuk XAMPP atau cPanel.
 */
return [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => getenv('DB_PORT') ?: '3306',
    'dbname' => getenv('DB_NAME') ?: 'bikers_printing_invoice',
    'username' => getenv('DB_USER') ?: 'root',
    'password' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    'charset' => 'utf8mb4',
];

