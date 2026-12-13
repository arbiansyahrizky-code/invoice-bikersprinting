<?php
$waMsg = rawurlencode('Halo ' . $customer['nama'] . ', berikut informasi akun pelanggan Anda di BIKERS PRINTING.');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="<?= Helpers::url('customers') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Data Pelanggan
    </a>
    <div class="d-flex gap-2">
        <a href="https://wa.me/<?= Helpers::e($customer['no_wa']) ?>?text=<?= $waMsg ?>"
           target="_blank" rel="noopener" class="btn btn-success btn-sm">
            <i class="bi bi-whatsapp me-1"></i> Chat WhatsApp
        </a>
        <a href="<?= Helpers::url('invoices/create?customer_id=' . (int) $customer['id']) ?>" class="btn btn-navy btn-sm">
            <i class="bi bi-file-earmark-plus me-1"></i> Buat Invoice
        </a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-lg-5">
        <div class="card card-clean h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div>
                    <span class="badge bg-light text-navy border me-1"><?= Helpers::e($customer['kode_pelanggan']) ?></span>
                    <span class="fw-bold text-navy"><?= Helpers::e($customer['nama']) ?></span>
                </div>
                <?php if ($customer['status'] === 'aktif'): ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                <?php else: ?>
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Nonaktif</span>
                <?php endif; ?>
            </div>
            <div class="card-body small">
                <dl class="row mb-0">
                    <dt class="col-4 text-muted">No. WhatsApp</dt>
                    <dd class="col-8 font-monospace"><?= Helpers::e($customer['no_wa']) ?></dd>

                    <dt class="col-4 text-muted">Email</dt>
                    <dd class="col-8"><?= $customer['email'] ? Helpers::e($customer['email']) : '-' ?></dd>

                    <dt class="col-4 text-muted">Alamat</dt>
                    <dd class="col-8"><?= $customer['alamat'] ? nl2br(Helpers::e($customer['alamat'])) : '-' ?></dd>

                    <dt class="col-4 text-muted">Tanggal Daftar</dt>
                    <dd class="col-8"><?= Helpers::e(Helpers::tanggalIndo(date('Y-m-d', strtotime($customer['created_at'])))) ?></dd>

                    <dt class="col-4 text-muted mb-0">Catatan</dt>
                    <dd class="col-8 mb-0"><?= $customer['catatan'] ? nl2br(Helpers::e($customer['catatan'])) : '-' ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="row g-3">
            <div class="col-sm-4">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="text-muted small mb-1">Jumlah Invoice</div>
                        <div class="h4 fw-bold text-navy mb-0"><?= (int) $summary['invoice_count'] ?></div>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="text-muted small mb-1">Total Transaksi</div>
                        <div class="h5 fw-bold text-primary mb-0"><?= Helpers::rupiah($summary['total_transaksi']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="text-muted small mb-1">Sisa Piutang</div>
                        <div class="h5 fw-bold <?= ((float) $summary['sisa_piutang']) > 0 ? 'text-danger' : 'text-success' ?> mb-0">
                            <?= Helpers::rupiah($summary['sisa_piutang']) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-clean mt-3">
            <div class="card-header bg-white fw-bold text-navy py-2">Riwayat Invoice Pelanggan</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>No. Invoice</th>
                            <th>Tanggal</th>
                            <th>Transaksi</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Sisa</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($invoices)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Belum ada invoice untuk pelanggan ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($invoices as $inv): ?>
                            <?php
                            $badgeClass = match ($inv['status']) {
                                'Lunas' => 'badge-status-lunas',
                                'DP' => 'badge-status-dp',
                                default => 'badge-status-belum',
                            };
                            ?>
                            <tr>
                                <td class="fw-semibold text-navy"><?= Helpers::e($inv['no_invoice']) ?></td>
                                <td><?= Helpers::e(Helpers::tanggalIndo($inv['tanggal'])) ?></td>
                                <td><?= Helpers::e($inv['jenis_transaksi']) ?></td>
                                <td class="text-end"><?= Helpers::rupiah($inv['total']) ?></td>
                                <td class="text-end fw-semibold <?= ((float) $inv['sisa_bayar']) > 0 ? 'text-danger' : (((float) $inv['sisa_bayar']) < 0 ? 'text-success' : '') ?>">
                                    <?= Helpers::rupiahSisa($inv['sisa_bayar']) ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $badgeClass ?>"><?= Helpers::e($inv['status']) ?></span>
                                </td>
                                <td class="text-end">
                                    <a href="<?= Helpers::url('invoices/view?id=' . (int) $inv['id']) ?>" class="btn btn-outline-navy btn-sm">
                                        Lihat
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

