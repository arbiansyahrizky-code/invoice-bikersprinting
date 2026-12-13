<?php
declare(strict_types=1);

return [
    'app_name' => 'BIKERS PRINTING. — Sistem Invoice Pembayaran',
    'timezone' => 'Asia/Jakarta',
    'session_name' => 'bp_invoice_session',
    'upload_dir' => __DIR__ . '/../public/uploads',
    'upload_url' => 'public/uploads',
    'max_upload_size' => 2 * 1024 * 1024, // 2 MB
    'allowed_image_mimes' => [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ],
];

