<?php
$items = $result['items'];
$total = $result['total'];
$page = $result['page'];
$totalPages = $result['totalPages'];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="text-muted small">
        Total <strong><?= (int) $total ?></strong> pelanggan terdaftar
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= Helpers::url('customers/export') ?>" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor CSV
        </a>
        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#importCsvModal">
            <i class="bi bi-upload me-1"></i> Impor CSV
        </button>
        <button type="button" class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#addCustomerModal">
            <i class="bi bi-person-plus-fill me-1"></i> Tambah Pelanggan
        </button>
    </div>
</div>

<!-- Filter & Pencarian -->
<div class="card card-clean mb-3">
    <div class="card-body py-3">
        <form method="get" action="<?= Helpers::url('customers') ?>" class="row g-2 align-items-end">
            <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold mb-1">Cari Pelanggan</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" value="<?= Helpers::e($q) ?>"
                           placeholder="Cari kode (PLG-001), nama/instansi, no. WA, atau alamat...">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
            <div class="col-6 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-navy btn-sm flex-fill">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <a href="<?= Helpers::url('customers') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Tabel Pelanggan -->
<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama / Instansi</th>
                    <th>No. WhatsApp</th>
                    <th>Alamat</th>
                    <th class="text-end">Total Transaksi</th>
                    <th class="text-end">Sisa Piutang</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($items)): ?>
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="bi bi-people fs-2 d-block mb-2"></i>
                        Belum ada data pelanggan yang sesuai.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($items as $c): ?>
                    <?php
                        $hasInv = ((int) $c['invoice_count']) > 0;
                        $waMsg = rawurlencode('Halo ' . $c['nama'] . ', kami dari BIKERS PRINTING.');
                    ?>
                    <tr>
                        <td>
                            <span class="badge bg-light text-navy border fw-semibold"><?= Helpers::e($c['kode_pelanggan']) ?></span>
                            <div class="text-muted" style="font-size: 11px;">
                                <?= Helpers::e(date('d/m/Y', strtotime($c['created_at']))) ?>
                            </div>
                        </td>
                        <td>
                            <a href="<?= Helpers::url('customers/show?id=' . (int) $c['id']) ?>" class="fw-semibold text-decoration-none text-navy">
                                <?= Helpers::e($c['nama']) ?>
                            </a>
                            <?php if (!empty($c['email'])): ?>
                                <div class="small text-muted"><i class="bi bi-envelope me-1"></i><?= Helpers::e($c['email']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="font-monospace small"><?= Helpers::e($c['no_wa']) ?></span>
                        </td>
                        <td class="small text-muted" style="max-width: 220px;">
                            <?= $c['alamat'] ? Helpers::e(mb_strimwidth($c['alamat'], 0, 65, '...')) : '-' ?>
                        </td>
                        <td class="text-end small">
                            <div class="fw-semibold"><?= Helpers::rupiah($c['total_transaksi']) ?></div>
                            <div class="text-muted" style="font-size: 11px;"><?= (int) $c['invoice_count'] ?> invoice</div>
                        </td>
                        <td class="text-end small fw-semibold <?= ((float) $c['sisa_piutang']) > 0 ? 'text-danger' : 'text-success' ?>">
                            <?= Helpers::rupiah($c['sisa_piutang']) ?>
                        </td>
                        <td class="text-center">
                            <?php if ($c['status'] === 'aktif'): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= Helpers::url('invoices/create?customer_id=' . (int) $c['id']) ?>"
                                   class="btn btn-navy" title="Buat Invoice">
                                    <i class="bi bi-file-earmark-plus"></i>
                                </a>
                                <a href="https://wa.me/<?= Helpers::e($c['no_wa']) ?>?text=<?= $waMsg ?>"
                                   target="_blank" rel="noopener"
                                   class="btn btn-success" title="Chat WhatsApp">
                                    <i class="bi bi-whatsapp"></i>
                                </a>
                                <a href="<?= Helpers::url('customers/show?id=' . (int) $c['id']) ?>"
                                   class="btn btn-outline-secondary" title="Lihat Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <button type="button" class="btn btn-outline-primary btn-edit-customer"
                                        title="Edit Pelanggan"
                                        data-customer='<?= Helpers::e(json_encode([
                                            'id' => (int) $c['id'],
                                            'kode_pelanggan' => $c['kode_pelanggan'],
                                            'nama' => $c['nama'],
                                            'alamat' => $c['alamat'] ?? '',
                                            'no_wa' => $c['no_wa'],
                                            'email' => $c['email'] ?? '',
                                            'catatan' => $c['catatan'] ?? '',
                                            'status' => $c['status'],
                                        ], JSON_UNESCAPED_UNICODE)) ?>'>
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <?php if ($hasInv): ?>
                                    <form method="post" action="<?= Helpers::url('customers/toggle-status') ?>" class="d-inline"
                                          onsubmit="return confirm('<?= $c['status'] === 'aktif' ? 'Nonaktifkan pelanggan ini?' : 'Aktifkan kembali pelanggan ini?' ?>')">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                        <button type="submit"
                                                class="btn <?= $c['status'] === 'aktif' ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                                                title="<?= $c['status'] === 'aktif' ? 'Sudah punya invoice: hanya bisa dinonaktifkan' : 'Aktifkan kembali' ?>">
                                            <i class="bi <?= $c['status'] === 'aktif' ? 'bi-slash-circle' : 'bi-check-circle' ?>"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="<?= Helpers::url('customers/delete') ?>" class="d-inline"
                                          onsubmit="return confirm('Hapus permanen pelanggan <?= Helpers::e($c['nama']) ?>?')">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger" title="Hapus Permanen">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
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
                    $buildPageUrl = static function (int $p) use ($q, $status): string {
                        return Helpers::url('customers?' . http_build_query([
                            'q' => $q,
                            'status' => $status,
                            'page' => $p,
                        ]));
                    };
                    ?>
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $buildPageUrl($page - 1) ?>">&laquo;</a>
                    </li>
                    <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= $buildPageUrl($p) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $buildPageUrl($page + 1) ?>">&raquo;</a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah Pelanggan -->
<div class="modal fade" id="addCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= Helpers::url('customers/store') ?>" class="modal-content">
            <?= Csrf::field() ?>
            <div class="modal-header bg-navy text-white">
                <h5 class="modal-title fs-6 fw-bold"><i class="bi bi-person-plus me-2"></i>Tambah Pelanggan Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Kode Pelanggan</label>
                    <input type="text" class="form-control form-control-sm bg-light" value="<?= Helpers::e($nextKode) ?>" readonly>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama / Instansi <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control form-control-sm" required placeholder="Contoh: SMK Negeri 1 Malang">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">No. WhatsApp (format 62) <span class="text-danger">*</span></label>
                    <input type="text" name="no_wa" class="form-control form-control-sm" required placeholder="Contoh: 6281234567890">
                    <div class="form-text">Jika mengetik 08xxx akan otomatis diubah ke format 62xxx dan tidak boleh ganda.</div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Alamat</label>
                    <textarea name="alamat" class="form-control form-control-sm" rows="2" placeholder="Alamat lengkap instansi / pelanggan"></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Email (Opsional)</label>
                    <input type="email" name="email" class="form-control form-control-sm" placeholder="email@contoh.com">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Catatan</label>
                    <textarea name="catatan" class="form-control form-control-sm" rows="2" placeholder="Catatan tambahan (opsional)"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-navy btn-sm">Simpan Pelanggan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Pelanggan -->
<div class="modal fade" id="editCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= Helpers::url('customers/update') ?>" class="modal-content">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-header bg-navy text-white">
                <h5 class="modal-title fs-6 fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Pelanggan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Kode Pelanggan</label>
                        <input type="text" id="edit_kode" class="form-control form-control-sm bg-light" readonly>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" id="edit_status" class="form-select form-select-sm">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama / Instansi <span class="text-danger">*</span></label>
                    <input type="text" name="nama" id="edit_nama" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">No. WhatsApp (format 62) <span class="text-danger">*</span></label>
                    <input type="text" name="no_wa" id="edit_wa" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Alamat</label>
                    <textarea name="alamat" id="edit_alamat" class="form-control form-control-sm" rows="2"></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Email (Opsional)</label>
                    <input type="email" name="email" id="edit_email" class="form-control form-control-sm">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Catatan</label>
                    <textarea name="catatan" id="edit_catatan" class="form-control form-control-sm" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-navy btn-sm">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Impor CSV -->
<div class="modal fade" id="importCsvModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= Helpers::url('customers/import') ?>" enctype="multipart/form-data" class="modal-content">
            <?= Csrf::field() ?>
            <div class="modal-header bg-navy text-white">
                <h5 class="modal-title fs-6 fw-bold"><i class="bi bi-file-earmark-arrow-up me-2"></i>Impor Data Pelanggan (CSV)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    Unggah file <code>.csv</code> dengan kolom minimal <code>nama</code> dan <code>no_wa</code>.
                    Baris dengan nomor WA ganda atau tidak valid akan dilewati otomatis.
                </p>
                <div class="mb-3">
                    <a href="<?= Helpers::url('customers/template') ?>" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-download me-1"></i> Unduh Template CSV
                    </a>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Pilih File CSV</label>
                    <input type="file" name="csv_file" accept=".csv" class="form-control form-control-sm" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-navy btn-sm">Mulai Impor</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const editModalEl = document.getElementById('editCustomerModal');
    const editModal = editModalEl ? new bootstrap.Modal(editModalEl) : null;

    document.querySelectorAll('.btn-edit-customer').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const data = JSON.parse(this.dataset.customer || '{}');
            document.getElementById('edit_id').value = data.id || '';
            document.getElementById('edit_kode').value = data.kode_pelanggan || '';
            document.getElementById('edit_nama').value = data.nama || '';
            document.getElementById('edit_wa').value = data.no_wa || '';
            document.getElementById('edit_alamat').value = data.alamat || '';
            document.getElementById('edit_email').value = data.email || '';
            document.getElementById('edit_catatan').value = data.catatan || '';
            document.getElementById('edit_status').value = data.status || 'aktif';
            editModal?.show();
        });
    });
});
</script>

