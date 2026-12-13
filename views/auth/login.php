<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Helpers::e($pageTitle ?? 'Login') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= Helpers::asset('public/css/app.css') ?>" rel="stylesheet">
</head>
<body class="login-page">
<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100 py-4">
        <div class="col-12 col-sm-9 col-md-7 col-lg-5 col-xl-4">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="login-hero text-white p-4 text-center">
                    <?php if (!empty($appSetting['logo_path'])): ?>
                        <img src="<?= Helpers::e(Helpers::asset($appSetting['logo_path'])) ?>" alt="Logo" class="mb-2 rounded-3 bg-white p-1" style="max-height: 64px;">
                    <?php else: ?>
                        <div class="login-badge mx-auto mb-2">BP</div>
                    <?php endif; ?>
                    <h1 class="h4 fw-bold mb-1"><?= Helpers::e($appSetting['nama_usaha'] ?? 'BIKERS PRINTING.') ?></h1>
                    <p class="small text-white-50 mb-0">Sistem Informasi Invoice Pembayaran</p>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($flash)): ?>
                        <div class="alert alert-<?= Helpers::e($flash['type']) ?> alert-dismissible fade show small" role="alert">
                            <?= Helpers::e($flash['message']) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= Helpers::url('login') ?>" autocomplete="off">
                        <?= Csrf::field() ?>
                        <div class="mb-3">
                            <label for="username" class="form-label fw-semibold small">Username</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control" id="username" name="username"
                                       placeholder="Masukkan username" required autofocus>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label fw-semibold small">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password"
                                       placeholder="Masukkan password" required>
                                <button class="btn btn-outline-secondary" type="button" id="toggleLoginPass" title="Lihat/Sembunyikan Password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                        </button>
                    </form>
                </div>
                <div class="card-footer bg-light text-center py-2 border-0">
                    <small class="text-muted"><?= Helpers::e($appSetting['alamat'] ?? '') ?></small>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('toggleLoginPass')?.addEventListener('click', function () {
    const input = document.getElementById('password');
    const icon = this.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
});
</script>
</body>
</html>

