<?php
$items = $result['items'];
$total = $result['total'];
$page = $result['page'];
$totalPages = $result['totalPages'];
$summary = $result['summary'];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="small text-muted">
        Menampilkan <strong><?= (int) $total ?></strong> invoice
        &bull; Omzet: <strong><?= Helpers::rupiah($summary['sum_total']) ?></strong>
        &bull; Masuk: <strong class="text-success"><?= Helpers::rupiah($summary['sum_dp']) ?></strong>
        &bull; Piutang: <strong class="text-danger"><?= Helpers::rupiah($summary['sum_sisa']) ?></strong>
    </div>
    <a href="<?= Helpers::url('invoices/create') ?>" class="btn btn-navy btn-sm">
        <i class="bi bi-plus-circle me-1"></i> Buat Invoice Baru
    </a>
</div>

<!-- Filter Riwayat Invoice -->
<div class="card card-clean mb-3">
    <div class="card-body py-3">
        <form method="get" action="<?= Helpers::url('invoices') ?>" class="row g-2 align-items-end">
            <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label small fw-semibold mb-1">Cari Invoice / Barang</label>
                <input type="text" name="q" class="form-control form-control-sm"
                       value="<?= Helpers::e($filters['q']) ?>"
                       placeholder="No. invoice, pelanggan, deskripsi...">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" name="date_from" class="form-control form-control-sm"
                       value="<?= Helpers::e($filters['date_from']) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" name="date_to" class="form-control form-control-sm"
                       value="<?= Helpers::e($filters['date_to']) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="Belum Bayar" <?= $filters['status'] === 'Belum Bayar' ? 'selected' : '' ?>>Belum Bayar</option>
                    <option value="DP" <?= $filters['status'] === 'DP' ? 'selected' : '' ?>>DP</option>
                    <option value="Lunas" <?= $filters['status'] === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Jenis Transaksi</label>
                <select name="jenis_transaksi" class="form-select form-select-sm">
                    <option value="">Semua Jenis</option>
                    <option value="WhatsApp Admin" <?= $filters['jenis_transaksi'] === 'WhatsApp Admin' ? 'selected' : '' ?>>WhatsApp Admin</option>
                    <option value="SIPLah" <?= $filters['jenis_transaksi'] === 'SIPLah' ? 'selected' : '' ?>>SIPLah</option>
                </select>
            </div>
            <div class="col-12 col-lg-1 d-flex gap-1">
                <button type="submit" class="btn btn-navy btn-sm flex-fill" title="Terapkan Filter">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="<?= Helpers::url('invoices') ?>" class="btn btn-outline-secondary btn-sm" title="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tabel Riwayat Invoice -->
<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>No. Invoice</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Transaksi</th>
                    <th class="text-end">Total</th>
                    <th class="text-end">DP / Masuk</th>
                    <th class="text-end">Sisa Bayar</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($items)): ?>
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">
                        <i class="bi bi-receipt fs-2 d-block mb-2"></i>
                        Belum ada riwayat invoice yang sesuai.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($items as $inv): ?>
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
                        <td class="small"><?= Helpers::e(Helpers::tanggalIndo($inv['tanggal'])) ?></td>
                        <td>
                            <div class="fw-semibold small"><?= Helpers::e($inv['pelanggan_nama']) ?></div>
                            <div class="text-muted" style="font-size: 11px;">
                                <?= !empty($inv['kode_pelanggan']) ? Helpers::e($inv['kode_pelanggan']) . ' &bull; ' : '' ?>
                                <?= Helpers::e($inv['pelanggan_wa']) ?>
                            </div>
                        </td>
                        <td class="small">
                            <span class="badge bg-light text-dark border"><?= Helpers::e($inv['jenis_transaksi']) ?></span>
                            <?php if (!empty($inv['no_pesanan_siplah'])): ?>
                                <div class="text-muted" style="font-size: 11px;"><?= Helpers::e($inv['no_pesanan_siplah']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end small fw-semibold"><?= Helpers::rupiah($inv['total']) ?></td>
                        <td class="text-end small text-success"><?= Helpers::rupiah($inv['dp']) ?></td>
                        <td class="text-end small fw-semibold <?= ((float) $inv['sisa_bayar']) > 0 ? 'text-danger' : (((float) $inv['sisa_bayar']) < 0 ? 'text-success' : 'text-muted') ?>">
                            <?= Helpers::rupiahSisa($inv['sisa_bayar']) ?>
                        </td>
                        <td class="text-center">
                            <span class="badge <?= $badgeClass ?>"><?= Helpers::e($inv['status']) ?></span>
                        </td>
                        <td class="text-end text-nowrap">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= Helpers::url('invoices/view?id=' . (int) $inv['id']) ?>" class="btn btn-navy" title="Lihat & Unduh PDF">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <?php if ($inv['status'] !== 'Lunas'): ?>
                                    <button type="button" class="btn btn-warning btn-record-pay"
                                            title="Catat Pelunasan"
                                            data-id="<?= (int) $inv['id'] ?>"
                                            data-no="<?= Helpers::e($inv['no_invoice']) ?>"
                                            data-sisa="<?= (float) $inv['sisa_bayar'] ?>">
                                        <i class="bi bi-cash-coin"></i>
                                    </button>
                                <?php endif; ?>
                                <a href="<?= Helpers::url('invoices/edit?id=' . (int) $inv['id']) ?>" class="btn btn-outline-primary" title="Edit Invoice">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="<?= Helpers::url('invoices/create?duplicate_id=' . (int) $inv['id']) ?>" class="btn btn-outline-secondary" title="Duplikat Invoice">
                                    <i class="bi bi-files"></i>
                                </a>
                                <form method="post" action="<?= Helpers::url('invoices/delete') ?>" class="d-inline"
                                      onsubmit="return confirm('Hapus permanen invoice <?= Helpers::e($inv['no_invoice']) ?>?')">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $inv['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger" title="Hapus Invoice">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
            <div class="small text-muted">Halaman <?= (int) $page ?> dari <?= (int) $totalPages ?></div>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <?php
                    $buildInvPage = static function (int $p) use ($filters): string {
                        return Helpers::url('invoices?' . http_build_query(array_merge($filters, ['page' => $p])));
                    };
                    ?>
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $buildInvPage($page - 1) ?>">&laquo;</a>
                    </li>
                    <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= $buildInvPage($p) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $buildInvPage($page + 1) ?>">&raquo;</a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Catat Pelunasan Cepat -->
<div class="modal fade" id="historyPayModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= Helpers::url('invoices/pay') ?>" class="modal-content">
            <?= Csrf::field() ?>
            <input type="hidden" name="invoice_id" id="pay_invoice_id">
            <input type="hidden" name="redirect_to" value="index">
            <div class="modal-header bg-navy text-white">
                <h5 class="modal-title fs-6 fw-bold">Catat Pembayaran / Pelunasan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small mb-3">
                    Invoice: <strong id="pay_no_invoice"></strong><br>
                    Sisa tagihan: <strong class="text-danger" id="pay_sisa_text"></strong>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nominal Pembayaran (Rp) <span class="text-danger">*</span></label>
                    <input type="number" name="jumlah_bayar" id="pay_amount_input" class="form-control form-control-sm" min="1" step="1" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Tanggal Bayar</label>
                    <input type="date" name="tanggal_bayar" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <input type="text" name="keterangan" class="form-control form-control-sm" placeholder="Contoh: Pelunasan transfer BRI">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-navy btn-sm">Simpan Pembayaran</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const payModalEl = document.getElementById('historyPayModal');
    const payModal = payModalEl ? new bootstrap.Modal(payModalEl) : null;

    document.querySelectorAll('.btn-record-pay').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;
            const no = this.dataset.no;
            const sisa = parseFloat(this.dataset.sisa || '0');

            document.getElementById('pay_invoice_id').value = id;
            document.getElementById('pay_no_invoice').textContent = no;
            document.getElementById('pay_sisa_text').textContent = BPApp.formatRupiah(sisa);
            const amtInput = document.getElementById('pay_amount_input');
            amtInput.removeAttribute('max');
            amtInput.value = Math.round(sisa);
            payModal?.show();
        });
    });
});
</script>

