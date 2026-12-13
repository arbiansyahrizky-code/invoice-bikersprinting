<?php
$isEdit = ($mode ?? 'create') === 'edit';
$formAction = $isEdit ? Helpers::url('invoices/update') : Helpers::url('invoices/store');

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

$initialItems = $invoiceData['items'] ?? [['deskripsi' => '', 'harga' => '', 'jumlah' => 1]];
if (empty($initialItems)) {
    $initialItems = [['deskripsi' => '', 'harga' => '', 'jumlah' => 1]];
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="small text-muted">
        <?= $isEdit ? 'Perbarui data invoice dan rincian barang manual.' : 'Isi data pelanggan & rincian barang. Live preview diperbarui otomatis.' ?>
    </div>
    <a href="<?= Helpers::url('invoices') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-clock-history me-1"></i> Riwayat Invoice
    </a>
</div>

<div class="row g-3">
    <!-- Kolom Kiri: Form Input Invoice -->
    <div class="col-12 col-xl-6">
        <form method="post" action="<?= $formAction ?>" id="invoiceForm">
            <?= Csrf::field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= (int) $invoiceData['id'] ?>">
            <?php endif; ?>

            <div class="card card-clean mb-3">
                <div class="card-header bg-white fw-bold text-navy py-3 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-file-text me-1"></i> Informasi Invoice</span>
                    <span class="badge bg-navy text-white fs-6" id="badgeNoInvoice">
                        <?= Helpers::e($invoiceData['no_invoice']) ?>
                    </span>
                </div>
                <div class="card-body">
                    <div class="row g-2 mb-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Cari & Pilih Pelanggan <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm mb-2">
                                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                                <input type="text" id="customerFilterInput" class="form-control"
                                       placeholder="Ketik nama / kode / no. WA untuk menyaring daftar...">
                                <button type="button" class="btn btn-outline-navy" data-bs-toggle="modal" data-bs-target="#quickAddCustomerModal">
                                    <i class="bi bi-plus-lg me-1"></i> Pelanggan Baru
                                </button>
                            </div>
                            <select name="customer_id" id="customerSelect" class="form-select form-select-sm" required>
                                <option value="">-- Pilih Pelanggan --</option>
                                <?php foreach ($customers as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>"
                                            data-nama="<?= Helpers::e($c['nama']) ?>"
                                            data-alamat="<?= Helpers::e($c['alamat'] ?? '') ?>"
                                            data-wa="<?= Helpers::e($c['no_wa']) ?>"
                                            <?= (int) ($invoiceData['customer_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                                        <?= Helpers::e($c['kode_pelanggan'] . ' — ' . $c['nama'] . ' (' . $c['no_wa'] . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">No. WhatsApp Pelanggan</label>
                            <input type="text" id="custWaDisplay" class="form-control form-control-sm bg-light"
                                   value="<?= Helpers::e($selectedCustomer['no_wa'] ?? ($invoiceData['pelanggan_wa'] ?? '')) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tanggal Invoice <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal" id="invoiceDateInput" class="form-control form-control-sm"
                                   value="<?= Helpers::e($invoiceData['tanggal']) ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Alamat Pelanggan</label>
                            <textarea id="custAddrDisplay" class="form-control form-control-sm bg-light" rows="2" readonly><?= Helpers::e($selectedCustomer['alamat'] ?? ($invoiceData['pelanggan_alamat'] ?? '')) ?></textarea>
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Jenis Transaksi <span class="text-danger">*</span></label>
                            <select name="jenis_transaksi" id="jenisTransaksiSelect" class="form-select form-select-sm" required>
                                <option value="WhatsApp Admin" <?= ($invoiceData['jenis_transaksi'] ?? '') === 'WhatsApp Admin' ? 'selected' : '' ?>>WhatsApp Admin</option>
                                <option value="SIPLah" <?= ($invoiceData['jenis_transaksi'] ?? '') === 'SIPLah' ? 'selected' : '' ?>>SIPLah</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="siplahFieldGroup" style="display: <?= ($invoiceData['jenis_transaksi'] ?? '') === 'SIPLah' ? 'block' : 'none' ?>;">
                            <label class="form-label small fw-semibold">Dana Masuk Siplah</label>
                            <input type="text" name="no_pesanan_siplah" id="siplahOrderInput" class="form-control form-control-sm"
                                   value="<?= Helpers::e($invoiceData['no_pesanan_siplah'] ?? '') ?>"
                                   placeholder="Contoh: Sudah Masuk / 12 Des 2026">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Baris Produk Manual -->
            <div class="card card-clean mb-3">
                <div class="card-header bg-white fw-bold text-navy py-3 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-list-ul me-1"></i> Rincian Barang (Ketik Manual)</span>
                    <button type="button" class="btn btn-navy btn-sm" id="addItemRowBtn">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Baris
                    </button>
                </div>
                <div class="card-body p-2 p-sm-3">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0" id="itemsEditorTable">
                            <thead>
                                <tr>
                                    <th style="min-width: 170px;">Deskripsi Barang</th>
                                    <th style="width: 130px;">Harga (Rp)</th>
                                    <th style="width: 85px;">Jumlah</th>
                                    <th class="text-end" style="width: 120px;">Total</th>
                                    <th style="width: 38px;"></th>
                                </tr>
                            </thead>
                            <tbody id="itemsBody">
                            <?php foreach ($initialItems as $it): ?>
                                <tr class="item-row">
                                    <td>
                                        <input type="text" name="item_deskripsi[]" class="form-control form-control-sm item-desc"
                                               value="<?= Helpers::e($it['deskripsi'] ?? '') ?>"
                                               placeholder="Contoh: Banner Flexi 3x1m" required>
                                    </td>
                                    <td>
                                        <input type="number" name="item_harga[]" class="form-control form-control-sm text-end item-price"
                                               min="0" step="1"
                                               value="<?= $it['harga'] !== '' ? (float) $it['harga'] : '' ?>"
                                               placeholder="0" required>
                                    </td>
                                    <td>
                                        <input type="number" name="item_jumlah[]" class="form-control form-control-sm text-center item-qty"
                                               min="0.01" step="any"
                                               value="<?= isset($it['jumlah']) ? (float) $it['jumlah'] : 1 ?>" required>
                                    </td>
                                    <td class="text-end fw-semibold small item-subtotal">Rp 0</td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-outline-danger btn-sm btn-remove-row" title="Hapus Baris">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Ringkasan Pembayaran & Simpan -->
            <div class="card card-clean">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Catatan Tambahan (Opsional)</label>
                            <textarea name="catatan" id="invoiceNoteInput" class="form-control form-control-sm" rows="3"
                                      placeholder="Mis. estimasi selesai, catatan pengiriman, dll."><?= Helpers::e($invoiceData['catatan'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-semibold text-muted">TOTAL KESELURUHAN</span>
                                <span class="fs-5 fw-bold text-navy" id="summaryTotalText">Rp 0</span>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">DP / Sudah Dibayar (Rp)</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" name="dp" id="dpInput" class="form-control text-end"
                                           min="0" step="1" value="<?= (float) ($invoiceData['dp'] ?? 0) ?>">
                                    <button type="button" class="btn btn-outline-success" id="btnSetLunas" title="Isi DP = Total (Lunas)">Lunas</button>
                                </div>
                                <div class="invalid-feedback d-block" id="dpErrorText" style="display:none !important;"></div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 pt-2 border-top">
                                <span class="small fw-semibold text-muted">SISA BAYAR</span>
                                <span class="fs-6 fw-bold text-danger" id="summarySisaText">Rp 0</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-semibold text-muted">STATUS OTOMATIS</span>
                                <span class="badge badge-status-belum" id="statusBadgePreview">Belum Bayar</span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-navy flex-fill py-2 fw-semibold" id="submitInvoiceBtn">
                            <i class="bi bi-save me-1"></i> <?= $isEdit ? 'Simpan Perubahan Invoice' : 'Simpan & Terbitkan Invoice' ?>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Kolom Kanan: Live Preview A4 -->
    <div class="col-12 col-xl-6">
        <div class="preview-sticky-col">
            <div class="card card-clean">
                <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-navy small"><i class="bi bi-eye me-1"></i> Live Preview A4 Potret</span>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-outline-danger btn-sm" id="previewPdfBtn">
                            <i class="bi bi-file-earmark-pdf me-1"></i> PDF
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="previewPngBtn">
                            <i class="bi bi-image me-1"></i> PNG
                        </button>
                    </div>
                </div>
                <div class="invoice-preview-stage" id="invoicePreviewContainer"></div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Quick Add Pelanggan Baru -->
<div class="modal fade" id="quickAddCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="quickCustomerForm" class="modal-content">
            <div class="modal-header bg-navy text-white">
                <h5 class="modal-title fs-6 fw-bold"><i class="bi bi-person-plus me-2"></i>Pelanggan Baru Cepat</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger small py-2 d-none" id="quickCustError"></div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama / Instansi <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">No. WhatsApp (format 62) <span class="text-danger">*</span></label>
                    <input type="text" name="no_wa" class="form-control form-control-sm" required placeholder="6281234567890">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Alamat</label>
                    <textarea name="alamat" class="form-control form-control-sm" rows="2"></textarea>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Email (Opsional)</label>
                    <input type="email" name="email" class="form-control form-control-sm">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-navy btn-sm" id="quickCustSaveBtn">Simpan & Pilih</button>
            </div>
        </form>
    </div>
</div>

<script src="<?= Helpers::asset('public/js/invoice.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const settingData = <?= json_encode($settingPayload, JSON_UNESCAPED_UNICODE) ?>;
    const isEditMode = <?= $isEdit ? 'true' : 'false' ?>;

    const previewContainer = document.getElementById('invoicePreviewContainer');
    const customerSelect = document.getElementById('customerSelect');
    const customerFilterInput = document.getElementById('customerFilterInput');
    const custWaDisplay = document.getElementById('custWaDisplay');
    const custAddrDisplay = document.getElementById('custAddrDisplay');
    const dateInput = document.getElementById('invoiceDateInput');
    const jenisSelect = document.getElementById('jenisTransaksiSelect');
    const siplahGroup = document.getElementById('siplahFieldGroup');
    const siplahInput = document.getElementById('siplahOrderInput');
    const noteInput = document.getElementById('invoiceNoteInput');
    const itemsBody = document.getElementById('itemsBody');
    const dpInput = document.getElementById('dpInput');
    const badgeNoInvoice = document.getElementById('badgeNoInvoice');
    const summaryTotalText = document.getElementById('summaryTotalText');
    const summarySisaText = document.getElementById('summarySisaText');
    const statusBadgePreview = document.getElementById('statusBadgePreview');
    const dpErrorText = document.getElementById('dpErrorText');
    const submitBtn = document.getElementById('submitInvoiceBtn');

    function getSelectedCustomerMeta() {
        const opt = customerSelect.options[customerSelect.selectedIndex];
        if (!opt || !opt.value) {
            return { nama: '', alamat: '', wa: '' };
        }
        return {
            nama: opt.dataset.nama || opt.textContent,
            alamat: opt.dataset.alamat || '',
            wa: opt.dataset.wa || ''
        };
    }

    function syncCustomerInfo() {
        const meta = getSelectedCustomerMeta();
        custWaDisplay.value = meta.wa;
        custAddrDisplay.value = meta.alamat;
    }

    // Saring dropdown pelanggan secara langsung
    customerFilterInput.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        Array.from(customerSelect.options).forEach(function (opt, idx) {
            if (idx === 0) return;
            const match = opt.textContent.toLowerCase().includes(q);
            opt.hidden = !match;
        });
    });

    customerSelect.addEventListener('change', function () {
        syncCustomerInfo();
        recalcAndRender();
    });

    jenisSelect.addEventListener('change', function () {
        siplahGroup.style.display = this.value === 'SIPLah' ? 'block' : 'none';
        recalcAndRender();
    });

    if (!isEditMode) {
        dateInput.addEventListener('change', async function () {
            try {
                const res = await fetch(BPApp.url('invoices/next-number?tanggal=' + encodeURIComponent(this.value)));
                const json = await res.json();
                if (json.ok && json.no_invoice) {
                    badgeNoInvoice.textContent = json.no_invoice;
                }
            } catch (err) {
                // Abaikan error jaringan sementara
            }
            recalcAndRender();
        });
    } else {
        dateInput.addEventListener('change', recalcAndRender);
    }

    function collectItems() {
        const items = [];
        itemsBody.querySelectorAll('.item-row').forEach(function (tr) {
            const desc = tr.querySelector('.item-desc')?.value || '';
            const price = parseFloat(tr.querySelector('.item-price')?.value || '0') || 0;
            const qty = parseFloat(tr.querySelector('.item-qty')?.value || '0') || 0;
            const sub = Math.max(0, price) * Math.max(0, qty);
            const subEl = tr.querySelector('.item-subtotal');
            if (subEl) {
                subEl.textContent = BPApp.formatRupiah(sub);
            }
            items.push({ deskripsi: desc, harga: price, jumlah: qty });
        });
        return items;
    }

    function recalcAndRender() {
        const items = collectItems();
        const total = items.reduce((acc, it) => acc + (Math.max(0, it.harga) * Math.max(0, it.jumlah)), 0);
        const dp = Math.max(0, parseFloat(dpInput.value || '0') || 0);
        const sisa = total - dp;

        summaryTotalText.textContent = BPApp.formatRupiah(total);
        summarySisaText.textContent = BPApp.formatRupiahSisa(sisa);
        summarySisaText.className = 'fs-6 fw-bold ' + (sisa > 0 ? 'text-danger' : 'text-success');

        dpErrorText.style.setProperty('display', 'none', 'important');
        submitBtn.disabled = false;

        if (dp <= 0) {
            statusBadgePreview.textContent = 'Belum Bayar';
            statusBadgePreview.className = 'badge badge-status-belum';
        } else if (sisa <= 0) {
            statusBadgePreview.textContent = 'Lunas';
            statusBadgePreview.className = 'badge badge-status-lunas';
        } else {
            statusBadgePreview.textContent = 'DP';
            statusBadgePreview.className = 'badge badge-status-dp';
        }

        const cust = getSelectedCustomerMeta();
        BPInvoiceRenderer.render(previewContainer, {
            no_invoice: badgeNoInvoice.textContent.trim(),
            pelanggan_nama: cust.nama,
            pelanggan_alamat: cust.alamat,
            tanggal: dateInput.value,
            jenis_transaksi: jenisSelect.value,
            no_pesanan_siplah: siplahInput.value,
            catatan: noteInput.value,
            items: items,
            total: total,
            dp: dp,
            sisa_bayar: sisa
        }, settingData);
    }

    function addRow(desc = '', price = '', qty = 1) {
        const tr = document.createElement('tr');
        tr.className = 'item-row';
        tr.innerHTML = `
            <td><input type="text" name="item_deskripsi[]" class="form-control form-control-sm item-desc" value="${BPApp.escapeHtml(desc)}" placeholder="Deskripsi barang" required></td>
            <td><input type="number" name="item_harga[]" class="form-control form-control-sm text-end item-price" min="0" step="1" value="${BPApp.escapeHtml(price)}" placeholder="0" required></td>
            <td><input type="number" name="item_jumlah[]" class="form-control form-control-sm text-center item-qty" min="0.01" step="any" value="${BPApp.escapeHtml(qty)}" required></td>
            <td class="text-end fw-semibold small item-subtotal">Rp 0</td>
            <td class="text-end">
                <button type="button" class="btn btn-outline-danger btn-sm btn-remove-row" title="Hapus Baris">
                    <i class="bi bi-x-lg"></i>
                </button>
            </td>
        `;
        itemsBody.appendChild(tr);
        recalcAndRender();
    }

    document.getElementById('addItemRowBtn').addEventListener('click', () => addRow());

    itemsBody.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-remove-row');
        if (!btn) return;
        const rows = itemsBody.querySelectorAll('.item-row');
        if (rows.length <= 1) {
            rows[0].querySelector('.item-desc').value = '';
            rows[0].querySelector('.item-price').value = '';
            rows[0].querySelector('.item-qty').value = '1';
        } else {
            btn.closest('.item-row').remove();
        }
        recalcAndRender();
    });

    itemsBody.addEventListener('input', recalcAndRender);
    dpInput.addEventListener('input', recalcAndRender);
    siplahInput.addEventListener('input', recalcAndRender);
    noteInput.addEventListener('input', recalcAndRender);

    document.getElementById('btnSetLunas').addEventListener('click', function () {
        const items = collectItems();
        const total = items.reduce((acc, it) => acc + (Math.max(0, it.harga) * Math.max(0, it.jumlah)), 0);
        dpInput.value = Math.round(total);
        recalcAndRender();
    });

    // Quick Add Pelanggan AJAX
    const quickForm = document.getElementById('quickCustomerForm');
    const quickModalEl = document.getElementById('quickAddCustomerModal');
    const quickModal = new bootstrap.Modal(quickModalEl);
    const quickErr = document.getElementById('quickCustError');

    quickForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        quickErr.classList.add('d-none');

        const formData = new FormData(quickForm);
        formData.append('_csrf_token', BPApp.csrfToken());

        try {
            const res = await fetch(BPApp.url('customers/store'), {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: formData
            });
            const json = await res.json();
            if (!json.ok) {
                quickErr.textContent = json.message || 'Gagal menambah pelanggan.';
                quickErr.classList.remove('d-none');
                return;
            }
            const c = json.customer;
            const opt = document.createElement('option');
            opt.value = c.id;
            opt.dataset.nama = c.nama;
            opt.dataset.alamat = c.alamat || '';
            opt.dataset.wa = c.no_wa;
            opt.textContent = `${c.kode_pelanggan} — ${c.nama} (${c.no_wa})`;
            opt.selected = true;
            customerSelect.appendChild(opt);
            quickForm.reset();
            quickModal.hide();
            syncCustomerInfo();
            recalcAndRender();
        } catch (err) {
            quickErr.textContent = 'Terjadi kesalahan koneksi.';
            quickErr.classList.remove('d-none');
        }
    });

    document.getElementById('previewPdfBtn').addEventListener('click', async function () {
        this.disabled = true;
        try {
            await BPInvoiceRenderer.downloadPdf(previewContainer, badgeNoInvoice.textContent.trim());
        } finally {
            this.disabled = false;
        }
    });

    document.getElementById('previewPngBtn').addEventListener('click', async function () {
        this.disabled = true;
        try {
            await BPInvoiceRenderer.downloadPng(previewContainer, badgeNoInvoice.textContent.trim());
        } finally {
            this.disabled = false;
        }
    });

    window.addEventListener('resize', () => BPInvoiceRenderer.fitPagesToContainer(previewContainer));
    syncCustomerInfo();
    recalcAndRender();
});
</script>

