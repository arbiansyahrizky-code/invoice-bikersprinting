<?php
$settingPayload = [
    'nama_usaha' => $appSetting['nama_usaha'] ?? 'BIKERS PRINTING.',
    'no_hp' => $appSetting['no_hp'] ?? '+62 89604246681',
    'alamat' => $appSetting['alamat'] ?? '',
    'nama_bank' => $appSetting['nama_bank'] ?? 'Bank Rakyat Indonesia',
    'no_rekening' => $appSetting['no_rekening'] ?? '742001005209539',
    'atas_nama' => $appSetting['atas_nama'] ?? 'Arbiansyah Rizki',
    'jabatan_penanda_tangan' => $appSetting['jabatan_penanda_tangan'] ?? 'Owner',
    'logo_url' => !empty($appSetting['logo_path']) ? Helpers::asset($appSetting['logo_path']) : '',
    'ttd_url' => !empty($appSetting['ttd_path']) ? Helpers::asset($appSetting['ttd_path']) : '',
    'stempel_url' => !empty($appSetting['stempel_path']) ? Helpers::asset($appSetting['stempel_path']) : '',
    'watermark_text' => trim(str_replace('.', '', (string) ($appSetting['nama_usaha'] ?? 'BIKERS PRINTING')))
        . ' ' . Helpers::toLocalPhone((string) ($appSetting['no_hp'] ?? '089604246681')),
];

$invoicePayload = [
    'no_invoice' => $invoice['no_invoice'],
    'pelanggan_nama' => $invoice['pelanggan_nama'],
    'pelanggan_alamat' => $invoice['pelanggan_alamat'] ?? '',
    'tanggal' => $invoice['tanggal'],
    'jenis_transaksi' => $invoice['jenis_transaksi'],
    'no_pesanan_siplah' => $invoice['no_pesanan_siplah'] ?? '',
    'catatan' => $invoice['catatan'] ?? '',
    'total' => (float) $invoice['total'],
    'dp' => (float) $invoice['dp'],
    'sisa_bayar' => (float) $invoice['sisa_bayar'],
    'items' => array_map(static fn($it) => [
        'deskripsi' => $it['deskripsi'],
        'harga' => (float) $it['harga'],
        'jumlah' => (float) $it['jumlah'],
    ], $invoice['items']),
];

// Susun pesan ringkasan WhatsApp
$waLines = [
    '*INVOICE PEMBAYARAN — ' . ($appSetting['nama_usaha'] ?? 'BIKERS PRINTING.') . '*',
    'No. Invoice: *' . $invoice['no_invoice'] . '*',
    'Kepada: ' . $invoice['pelanggan_nama'],
    'Tanggal: ' . Helpers::tanggalIndo($invoice['tanggal']),
    'Transaksi: ' . $invoice['jenis_transaksi'] . (!empty($invoice['no_pesanan_siplah']) ? ' (Dana Masuk Siplah: ' . $invoice['no_pesanan_siplah'] . ')' : ''),
    '',
    '*Rincian Barang:*',
];
foreach ($invoice['items'] as $idx => $it) {
    $waLines[] = ($idx + 1) . '. ' . $it['deskripsi']
        . ' (' . Helpers::formatQty($it['jumlah']) . ' x ' . Helpers::rupiah($it['harga']) . ') = '
        . Helpers::rupiah($it['subtotal']);
}
$waLines[] = '';
$waLines[] = 'Total: *' . Helpers::rupiah($invoice['total']) . '*';
$waLines[] = 'DP / Dibayar: ' . Helpers::rupiah($invoice['dp']);
$waLines[] = 'Sisa Bayar: *' . Helpers::rupiahSisa($invoice['sisa_bayar']) . '*';
$waLines[] = 'Status: *' . $invoice['status'] . '*';
$waLines[] = '';
$waLines[] = 'Pembayaran ke: ' . ($appSetting['nama_bank'] ?? '') . ' - ' . ($appSetting['no_rekening'] ?? '') . ' a.n ' . ($appSetting['atas_nama'] ?? '');
$waLines[] = 'Terima kasih telah mempercayakan cetakan Anda kepada kami.';

$waUrl = 'https://wa.me/' . rawurlencode($invoice['pelanggan_wa']) . '?text=' . rawurlencode(implode("\n", $waLines));

$badgeClass = match ($invoice['status']) {
    'Lunas' => 'badge-status-lunas',
    'DP' => 'badge-status-dp',
    default => 'badge-status-belum',
};
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
    <div class="d-flex align-items-center gap-2">
        <a href="<?= Helpers::url('invoices') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
        <span class="badge <?= $badgeClass ?> fs-6 px-3 py-2"><?= Helpers::e($invoice['status']) ?></span>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <?php if ($invoice['status'] !== 'Lunas'): ?>
            <button type="button" class="btn btn-warning btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#payModal">
                <i class="bi bi-cash-coin me-1"></i> Catat Pelunasan
            </button>
        <?php endif; ?>
        <a href="<?= Helpers::url('invoices/edit?id=' . (int) $invoice['id']) ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-pencil me-1"></i> Edit
        </a>
        <a href="<?= Helpers::url('invoices/create?duplicate_id=' . (int) $invoice['id']) ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-files me-1"></i> Duplikat
        </a>
        <button type="button" class="btn btn-danger btn-sm" id="btnDownloadPdf">
            <i class="bi bi-file-earmark-pdf me-1"></i> Unduh PDF
        </button>
        <button type="button" class="btn btn-primary btn-sm" id="btnDownloadPng">
            <i class="bi bi-image me-1"></i> Unduh PNG
        </button>
        <button type="button" class="btn btn-navy btn-sm" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Cetak A4
        </button>
        <a href="<?= Helpers::e($waUrl) ?>" target="_blank" rel="noopener" class="btn btn-success btn-sm">
            <i class="bi bi-whatsapp me-1"></i> Kirim WA
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-9">
        <div class="invoice-view-stage" id="invoiceSheetStage"></div>
    </div>

    <div class="col-12 col-xl-3 d-print-none">
        <div class="card card-clean mb-3">
            <div class="card-header bg-white fw-bold text-navy py-2 small">Ringkasan Tagihan</div>
            <div class="card-body small">
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">No. Invoice</span>
                    <span class="fw-bold"><?= Helpers::e($invoice['no_invoice']) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Pelanggan</span>
                    <span class="fw-semibold text-end"><?= Helpers::e($invoice['pelanggan_nama']) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Total</span>
                    <span class="fw-bold"><?= Helpers::rupiah($invoice['total']) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Dibayar (DP)</span>
                    <span class="fw-semibold text-success"><?= Helpers::rupiah($invoice['dp']) ?></span>
                </div>
                <div class="d-flex justify-content-between pt-2 border-top">
                    <span class="fw-bold">Sisa Bayar</span>
                    <span class="fw-bold <?= ((float) $invoice['sisa_bayar']) > 0 ? 'text-danger' : 'text-success' ?>">
                        <?= Helpers::rupiahSisa($invoice['sisa_bayar']) ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="card card-clean">
            <div class="card-header bg-white fw-bold text-navy py-2 small">Histori Pembayaran</div>
            <div class="card-body p-2 small">
                <?php if (empty($invoice['payments'])): ?>
                    <div class="text-muted text-center py-3">Belum ada pembayaran masuk.</div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($invoice['payments'] as $pay): ?>
                            <li class="list-group-item px-2 py-2">
                                <div class="d-flex justify-content-between fw-semibold">
                                    <span><?= Helpers::e(Helpers::tanggalIndo($pay['tanggal_bayar'])) ?></span>
                                    <span class="<?= ((float) $pay['jumlah_bayar']) >= 0 ? 'text-success' : 'text-danger' ?>">
                                        <?= Helpers::rupiah($pay['jumlah_bayar']) ?>
                                    </span>
                                </div>
                                <?php if (!empty($pay['keterangan'])): ?>
                                    <div class="text-muted" style="font-size: 11px;"><?= Helpers::e($pay['keterangan']) ?></div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Catat Pelunasan -->
<?php if ($invoice['status'] !== 'Lunas'): ?>
<div class="modal fade d-print-none" id="payModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= Helpers::url('invoices/pay') ?>" class="modal-content">
            <?= Csrf::field() ?>
            <input type="hidden" name="invoice_id" value="<?= (int) $invoice['id'] ?>">
            <input type="hidden" name="redirect_to" value="view">
            <div class="modal-header bg-navy text-white">
                <h5 class="modal-title fs-6 fw-bold">Catat Pembayaran / Pelunasan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small mb-3">
                    Sisa tagihan <strong><?= Helpers::e($invoice['no_invoice']) ?></strong>:
                    <strong class="text-danger"><?= Helpers::rupiah($invoice['sisa_bayar']) ?></strong>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nominal Bayar (Rp) <span class="text-danger">*</span></label>
                    <input type="number" name="jumlah_bayar" class="form-control form-control-sm"
                           min="1"
                           value="<?= (float) $invoice['sisa_bayar'] ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Tanggal Bayar</label>
                    <input type="date" name="tanggal_bayar" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <input type="text" name="keterangan" class="form-control form-control-sm" placeholder="Contoh: Pelunasan via Transfer BRI">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-navy btn-sm">Simpan Pembayaran</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script src="<?= Helpers::asset('public/js/invoice.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const stage = document.getElementById('invoiceSheetStage');
    const invoiceData = <?= json_encode($invoicePayload, JSON_UNESCAPED_UNICODE) ?>;
    const settingData = <?= json_encode($settingPayload, JSON_UNESCAPED_UNICODE) ?>;
    const fileBaseName = 'Invoice-' + <?= json_encode($invoice['no_invoice']) ?>;

    BPInvoiceRenderer.render(stage, invoiceData, settingData);
    window.addEventListener('resize', () => BPInvoiceRenderer.fitPagesToContainer(stage));

    document.getElementById('btnDownloadPdf')?.addEventListener('click', async function () {
        this.disabled = true;
        const orig = this.innerHTML;
        this.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Proses...';
        try {
            await BPInvoiceRenderer.downloadPdf(stage, fileBaseName);
        } finally {
            this.innerHTML = orig;
            this.disabled = false;
        }
    });

    document.getElementById('btnDownloadPng')?.addEventListener('click', async function () {
        this.disabled = true;
        const orig = this.innerHTML;
        this.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Proses...';
        try {
            await BPInvoiceRenderer.downloadPng(stage, fileBaseName);
        } finally {
            this.innerHTML = orig;
            this.disabled = false;
        }
    });
});
</script>

