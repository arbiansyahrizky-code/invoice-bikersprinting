<?php
$activeMenu = $activeMenu ?? 'dashboard';
$brandName = $appSetting['nama_usaha'] ?? 'BIKERS PRINTING.';
$logoPath = !empty($appSetting['logo_path']) ? Helpers::asset($appSetting['logo_path']) : '';
?>
<aside class="app-sidebar d-print-none" id="appSidebar">
    <div class="sidebar-brand">
        <a href="<?= Helpers::url('dashboard') ?>" class="d-flex align-items-center gap-2 text-decoration-none text-white">
            <?php if ($logoPath !== ''): ?>
                <img src="<?= Helpers::e($logoPath) ?>" alt="Logo" class="sidebar-logo-img">
            <?php else: ?>
                <span class="sidebar-logo-badge">BP</span>
            <?php endif; ?>
            <div class="lh-sm">
                <div class="fw-bold small text-uppercase tracking-wide"><?= Helpers::e($brandName) ?></div>
                <div class="text-white-50" style="font-size: 11px;">Sistem Invoice Pembayaran</div>
            </div>
        </a>
        <button type="button" class="btn btn-sm text-white d-lg-none ms-auto" id="closeSidebarBtn" aria-label="Tutup Menu">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <nav class="sidebar-nav">
        <div class="sidebar-section-label">Menu Utama</div>
        <a href="<?= Helpers::url('dashboard') ?>" class="sidebar-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Dashboard</span>
        </a>
        <a href="<?= Helpers::url('customers') ?>" class="sidebar-link <?= $activeMenu === 'customers' ? 'active' : '' ?>">
            <i class="bi bi-people-fill"></i>
            <span>Data Pelanggan</span>
        </a>
        <a href="<?= Helpers::url('invoices/create') ?>" class="sidebar-link <?= $activeMenu === 'invoice_create' ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-plus-fill"></i>
            <span>Buat Invoice</span>
        </a>
        <a href="<?= Helpers::url('invoices') ?>" class="sidebar-link <?= $activeMenu === 'invoices' ? 'active' : '' ?>">
            <i class="bi bi-receipt-cutoff"></i>
            <span>Riwayat Invoice</span>
        </a>

        <div class="sidebar-section-label mt-3">Sistem</div>
        <a href="<?= Helpers::url('settings') ?>" class="sidebar-link <?= $activeMenu === 'settings' ? 'active' : '' ?>">
            <i class="bi bi-gear-fill"></i>
            <span>Pengaturan</span>
        </a>

        <form method="post" action="<?= Helpers::url('logout') ?>" class="mt-2">
            <?= Csrf::field() ?>
            <button type="submit" class="sidebar-link sidebar-link-logout w-100 text-start border-0 bg-transparent"
                    onclick="return confirm('Keluar dari aplikasi?')">
                <i class="bi bi-box-arrow-right"></i>
                <span>Logout</span>
            </button>
        </form>
    </nav>

    <div class="sidebar-footer mt-auto">
        <div class="d-flex align-items-center gap-2">
            <div class="avatar-circle"><?= Helpers::e(strtoupper(substr((string) ($authUser['nama_lengkap'] ?? 'A'), 0, 1))) ?></div>
            <div class="overflow-hidden">
                <div class="text-white fw-semibold small text-truncate"><?= Helpers::e($authUser['nama_lengkap'] ?? 'Admin') ?></div>
                <div class="text-white-50" style="font-size: 11px;">@<?= Helpers::e($authUser['username'] ?? 'admin') ?></div>
            </div>
        </div>
    </div>
</aside>

<div class="sidebar-backdrop d-lg-none d-print-none" id="sidebarBackdrop"></div>

<div class="app-main">
    <header class="app-topbar d-print-none">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-outline-secondary btn-sm d-lg-none" id="openSidebarBtn" aria-label="Buka Menu">
                <i class="bi bi-list fs-5"></i>
            </button>
            <div>
                <h1 class="h5 mb-0 fw-bold text-navy"><?= Helpers::e($pageTitle ?? 'Dashboard') ?></h1>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= Helpers::url('invoices/create') ?>" class="btn btn-navy btn-sm d-none d-sm-inline-flex align-items-center gap-1">
                <i class="bi bi-plus-circle"></i>
                <span>Buat Invoice</span>
            </a>
        </div>
    </header>

    <main class="app-content">
        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= Helpers::e($flash['type']) ?> alert-dismissible fade show d-print-none shadow-sm" role="alert">
                <?= Helpers::e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>

