<?php
$title = ($pageTitle ?? 'Dashboard') . ' — ' . ($appSetting['nama_usaha'] ?? 'BIKERS PRINTING.');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= Helpers::e(Csrf::token()) ?>">
    <title><?= Helpers::e($title) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= Helpers::asset('public/css/app.css') ?>" rel="stylesheet">
    <link href="<?= Helpers::asset('public/css/invoice.css') ?>" rel="stylesheet">
</head>
<body data-base-url="<?= Helpers::e(Helpers::baseUrl()) ?>" data-csrf="<?= Helpers::e(Csrf::token()) ?>">
<div class="app-shell">

