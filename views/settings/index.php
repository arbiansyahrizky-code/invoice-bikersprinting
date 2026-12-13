<div class="row g-3">
    <!-- Data Usaha, Rekening & Aset Gambar -->
    <div class="col-12 col-lg-7">
        <div class="card card-clean">
            <div class="card-header bg-white py-3 fw-bold text-navy">
                <i class="bi bi-building-gear me-1"></i> Pengaturan Data Usaha, Rekening &amp; Aset Invoice
            </div>
            <div class="card-body">
                <form method="post" action="<?= Helpers::url('settings/update-business') ?>" enctype="multipart/form-data">
                    <?= Csrf::field() ?>

                    <h6 class="fw-bold text-navy small text-uppercase border-bottom pb-2 mb-3">Identitas Usaha</h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Usaha <span class="text-danger">*</span></label>
                            <input type="text" name="nama_usaha" class="form-control form-control-sm"
                                   value="<?= Helpers::e($setting['nama_usaha']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">No. HP / WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" name="no_hp" class="form-control form-control-sm"
                                   value="<?= Helpers::e($setting['no_hp']) ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Alamat Usaha <span class="text-danger">*</span></label>
                            <textarea name="alamat" class="form-control form-control-sm" rows="2" required><?= Helpers::e($setting['alamat']) ?></textarea>
                        </div>
                    </div>

                    <h6 class="fw-bold text-navy small text-uppercase border-bottom pb-2 mb-3">Rekening &amp; Penanda Tangan</h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Bank <span class="text-danger">*</span></label>
                            <input type="text" name="nama_bank" class="form-control form-control-sm"
                                   value="<?= Helpers::e($setting['nama_bank']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">No. Rekening <span class="text-danger">*</span></label>
                            <input type="text" name="no_rekening" class="form-control form-control-sm"
                                   value="<?= Helpers::e($setting['no_rekening']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Atas Nama &amp; Penanda Tangan <span class="text-danger">*</span></label>
                            <input type="text" name="atas_nama" class="form-control form-control-sm"
                                   value="<?= Helpers::e($setting['atas_nama']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Jabatan Penanda Tangan</label>
                            <input type="text" name="jabatan_penanda_tangan" class="form-control form-control-sm"
                                   value="<?= Helpers::e($setting['jabatan_penanda_tangan']) ?>" required>
                        </div>
                    </div>

                    <h6 class="fw-bold text-navy small text-uppercase border-bottom pb-2 mb-3">Logo, Tanda Tangan &amp; Stempel (PNG/JPG/WEBP, maks. 2MB)</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Logo Usaha</label>
                            <?php if (!empty($setting['logo_path'])): ?>
                                <div class="border rounded p-2 text-center bg-light mb-2">
                                    <img src="<?= Helpers::e(Helpers::asset($setting['logo_path'])) ?>" alt="Logo" style="max-height: 60px; object-fit: contain;">
                                    <div class="form-check mt-1 text-start">
                                        <input class="form-check-input" type="checkbox" name="hapus_logo" value="1" id="hapusLogo">
                                        <label class="form-check-label small text-danger" for="hapusLogo">Hapus logo</label>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="small text-muted mb-1">Menggunakan logo default BP.</div>
                            <?php endif; ?>
                            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tanda Tangan (PNG Transparan)</label>
                            <?php if (!empty($setting['ttd_path'])): ?>
                                <div class="border rounded p-2 text-center bg-light mb-2">
                                    <img src="<?= Helpers::e(Helpers::asset($setting['ttd_path'])) ?>" alt="TTD" style="max-height: 60px; object-fit: contain;">
                                    <div class="form-check mt-1 text-start">
                                        <input class="form-check-input" type="checkbox" name="hapus_ttd" value="1" id="hapusTtd">
                                        <label class="form-check-label small text-danger" for="hapusTtd">Hapus TTD</label>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="small text-muted mb-1">Belum ada TTD diunggah.</div>
                            <?php endif; ?>
                            <input type="file" name="ttd" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Stempel (Opsional)</label>
                            <?php if (!empty($setting['stempel_path'])): ?>
                                <div class="border rounded p-2 text-center bg-light mb-2">
                                    <img src="<?= Helpers::e(Helpers::asset($setting['stempel_path'])) ?>" alt="Stempel" style="max-height: 60px; object-fit: contain;">
                                    <div class="form-check mt-1 text-start">
                                        <input class="form-check-input" type="checkbox" name="hapus_stempel" value="1" id="hapusStempel">
                                        <label class="form-check-label small text-danger" for="hapusStempel">Hapus stempel</label>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="small text-muted mb-1">Menggunakan stempel vektor default.</div>
                            <?php endif; ?>
                            <input type="file" name="stempel" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-navy btn-sm px-4 py-2 fw-semibold">
                        <i class="bi bi-save me-1"></i> Simpan Pengaturan Usaha
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Ganti Password & Profil Admin -->
    <div class="col-12 col-lg-5">
        <div class="card card-clean">
            <div class="card-header bg-white py-3 fw-bold text-navy">
                <i class="bi bi-shield-lock me-1"></i> Profil Admin &amp; Ganti Password
            </div>
            <div class="card-body">
                <form method="post" action="<?= Helpers::url('settings/update-password') ?>">
                    <?= Csrf::field() ?>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Username</label>
                        <input type="text" class="form-control form-control-sm bg-light" value="<?= Helpers::e($authUser['username'] ?? 'admin') ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap Admin</label>
                        <input type="text" name="nama_lengkap" class="form-control form-control-sm"
                               value="<?= Helpers::e($authUser['nama_lengkap'] ?? '') ?>" required>
                    </div>

                    <hr>
                    <p class="small text-muted mb-2">Kosongkan kolom password jika hanya ingin mengubah nama lengkap.</p>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Password Lama</label>
                        <input type="password" name="old_password" class="form-control form-control-sm" autocomplete="current-password">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Password Baru (min. 6 karakter)</label>
                        <input type="password" name="new_password" class="form-control form-control-sm" minlength="6" autocomplete="new-password">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                        <input type="password" name="confirm_password" class="form-control form-control-sm" minlength="6" autocomplete="new-password">
                    </div>

                    <button type="submit" class="btn btn-outline-navy btn-sm w-100 py-2 fw-semibold">
                        <i class="bi bi-key me-1"></i> Perbarui Profil / Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

