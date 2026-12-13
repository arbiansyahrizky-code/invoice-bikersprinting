<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-primary-subtle text-primary">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div>
                    <div class="small text-muted">Jumlah Pelanggan</div>
                    <div class="h4 fw-bold text-navy mb-0"><?= (int) $stats['total_pelanggan'] ?></div>
                    <div class="text-muted" style="font-size: 11px;"><?= (int) $stats['pelanggan_aktif'] ?> aktif</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-info-subtle text-info">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
                <div>
                    <div class="small text-muted">Total Omzet</div>
                    <div class="h5 fw-bold text-navy mb-0"><?= Helpers::rupiah($stats['total_omzet']) ?></div>
                    <div class="text-muted" style="font-size: 11px;"><?= (int) $stats['total_invoice'] ?> invoice dibuat</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-success-subtle text-success">
                    <i class="bi bi-wallet2"></i>
                </div>
                <div>
                    <div class="small text-muted">Uang Masuk</div>
                    <div class="h5 fw-bold text-success mb-0"><?= Helpers::rupiah($stats['uang_masuk']) ?></div>
                    <div class="text-muted" style="font-size: 11px;">DP &amp; pelunasan</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-danger-subtle text-danger">
                    <i class="bi bi-hourglass-split"></i>
                </div>
                <div>
                    <div class="small text-muted">Total Piutang</div>
                    <div class="h5 fw-bold text-danger mb-0"><?= Helpers::rupiah($stats['total_piutang']) ?></div>
                    <div class="text-muted" style="font-size: 11px;"><?= (int) $stats['invoice_belum_lunas'] ?> invoice belum lunas</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Invoice Terbaru -->
    <div class="col-12 col-lg-7">
        <div class="card card-clean h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-navy"><i class="bi bi-receipt me-1"></i> Invoice Terbaru</span>
                <a href="<?= Helpers::url('invoices') ?>" class="btn btn-outline-navy btn-sm">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>No. Invoice</th>
                            <th>Pelanggan</th>
                            <th>Tanggal</th>
                            <th class="text-end">Total</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($stats['recent_invoices'])): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Belum ada transaksi invoice.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($stats['recent_invoices'] as $inv): ?>
                            <?php
                            $badgeClass = match ($inv['status']) {
                                'Lunas' => 'badge-status-lunas',
                                'DP' => 'badge-status-dp',
                                default => 'badge-status-belum',
                            };
                            ?>
                            <tr>
                                <td>
                                    <a href="<?= Helpers::url('invoices/view?id=' . (int) $inv['id']) ?>" class="fw-bold text-navy text-decoration-none">
                                        <?= Helpers::e($inv['no_invoice']) ?>
                                    </a>
                                </td>
                                <td><?= Helpers::e($inv['pelanggan_nama']) ?></td>
                                <td><?= Helpers::e(Helpers::tanggalIndo($inv['tanggal'])) ?></td>
                                <td class="text-end fw-semibold"><?= Helpers::rupiah($inv['total']) ?></td>
                                <td class="text-center">
                                    <span class="badge <?= $badgeClass ?>"><?= Helpers::e($inv['status']) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Daftar Piutang / Belum Lunas + Rekap Bulanan -->
    <div class="col-12 col-lg-5">
        <div class="card card-clean mb-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-danger"><i class="bi bi-exclamation-circle me-1"></i> Tagihan Belum Lunas</span>
                <a href="<?= Helpers::url('invoices?status=DP') ?>" class="small text-decoration-none">Filter DP</a>
            </div>
            <div class="list-group list-group-flush small">
                <?php if (empty($stats['piutang_invoices'])): ?>
                    <div class="p-4 text-center text-muted">Semua invoice sudah lunas.</div>
                <?php else: ?>
                    <?php foreach ($stats['piutang_invoices'] as $p): ?>
                        <a href="<?= Helpers::url('invoices/view?id=' . (int) $p['id']) ?>"
                           class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold text-navy"><?= Helpers::e($p['no_invoice']) ?> — <?= Helpers::e($p['pelanggan_nama']) ?></div>
                                <div class="text-muted" style="font-size: 11px;">
                                    <?= Helpers::e(Helpers::tanggalIndo($p['tanggal'])) ?> &bull; Status: <?= Helpers::e($p['status']) ?>
                                </div>
                            </div>
                            <span class="fw-bold text-danger"><?= Helpers::rupiahSisa($p['sisa_bayar']) ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card card-clean">
            <div class="card-header bg-white py-2 fw-bold text-navy small">
                <i class="bi bi-bar-chart me-1"></i> Ringkasan 6 Bulan Terakhir
            </div>
            <div class="card-body p-3 small">
                <?php if (empty($stats['monthly'])): ?>
                    <div class="text-muted text-center py-2">Belum ada data bulanan.</div>
                <?php else: ?>
                    <?php
                    $maxOmzet = max(array_map(static fn($m) => (float) $m['omzet'], $stats['monthly'])) ?: 1;
                    foreach ($stats['monthly'] as $m):
                        $pct = min(100, round(((float) $m['omzet'] / $maxOmzet) * 100));
                    ?>
                        <div class="mb-2">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="fw-semibold"><?= Helpers::e($m['bulan']) ?> (<?= (int) $m['jumlah'] ?> inv)</span>
                                <span class="fw-bold text-navy"><?= Helpers::rupiah($m['omzet']) ?></span>
                            </div>
                            <div class="progress" style="height: 7px;">
                                <div class="progress-bar bg-navy" style="width: <?= $pct ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

