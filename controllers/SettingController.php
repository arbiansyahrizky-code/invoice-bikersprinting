<?php
declare(strict_types=1);

final class SettingController extends Controller
{
    private SettingModel $settingModel;
    private UserModel $userModel;

    public function __construct()
    {
        $this->settingModel = new SettingModel();
        $this->userModel = new UserModel();
    }

    public function index(): void
    {
        Auth::requireLogin();

        $this->render('settings/index', [
            'pageTitle' => 'Pengaturan Usaha & Akun',
            'activeMenu' => 'settings',
            'setting' => $this->settingModel->get(),
        ]);
    }

    public function updateBusiness(): void
    {
        Auth::requireLogin();
        $this->requirePost();

        $current = $this->settingModel->get();

        $namaUsaha = trim((string) ($_POST['nama_usaha'] ?? ''));
        $noHp = trim((string) ($_POST['no_hp'] ?? ''));
        $alamat = trim((string) ($_POST['alamat'] ?? ''));
        $namaBank = trim((string) ($_POST['nama_bank'] ?? ''));
        $noRekening = trim((string) ($_POST['no_rekening'] ?? ''));
        $atasNama = trim((string) ($_POST['atas_nama'] ?? ''));
        $jabatan = trim((string) ($_POST['jabatan_penanda_tangan'] ?? 'Owner'));

        if ($namaUsaha === '' || $noHp === '' || $alamat === '' || $namaBank === '' || $noRekening === '' || $atasNama === '') {
            Helpers::setFlash('danger', 'Semua kolom identitas usaha dan rekening wajib diisi.');
            Helpers::redirect('settings');
        }

        $logoPath = $current['logo_path'];
        $ttdPath = $current['ttd_path'];
        $stempelPath = $current['stempel_path'];

        try {
            if (!empty($_POST['hapus_logo']) && $logoPath) {
                Uploader::deleteFile($logoPath);
                $logoPath = null;
            }
            if (!empty($_POST['hapus_ttd']) && $ttdPath) {
                Uploader::deleteFile($ttdPath);
                $ttdPath = null;
            }
            if (!empty($_POST['hapus_stempel']) && $stempelPath) {
                Uploader::deleteFile($stempelPath);
                $stempelPath = null;
            }

            if (!empty($_FILES['logo']) && ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $logoPath = Uploader::uploadImage($_FILES['logo'], 'logo', $logoPath);
            }
            if (!empty($_FILES['ttd']) && ($_FILES['ttd']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $ttdPath = Uploader::uploadImage($_FILES['ttd'], 'ttd', $ttdPath);
            }
            if (!empty($_FILES['stempel']) && ($_FILES['stempel']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $stempelPath = Uploader::uploadImage($_FILES['stempel'], 'stempel', $stempelPath);
            }
        } catch (RuntimeException $e) {
            Helpers::setFlash('danger', $e->getMessage());
            Helpers::redirect('settings');
        }

        $this->settingModel->update([
            'nama_usaha' => $namaUsaha,
            'no_hp' => $noHp,
            'alamat' => $alamat,
            'nama_bank' => $namaBank,
            'no_rekening' => $noRekening,
            'atas_nama' => $atasNama,
            'jabatan_penanda_tangan' => $jabatan !== '' ? $jabatan : 'Owner',
            'logo_path' => $logoPath,
            'ttd_path' => $ttdPath,
            'stempel_path' => $stempelPath,
        ]);

        Helpers::setFlash('success', 'Pengaturan data usaha, rekening, dan aset invoice berhasil disimpan.');
        Helpers::redirect('settings');
    }

    public function updatePassword(): void
    {
        Auth::requireLogin();
        $this->requirePost();

        $userId = (int) Auth::id();
        $user = $this->userModel->findById($userId);
        if (!$user) {
            Helpers::setFlash('danger', 'Akun pengguna tidak ditemukan.');
            Helpers::redirect('settings');
        }

        $namaLengkap = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $oldPassword = (string) ($_POST['old_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($namaLengkap !== '' && $namaLengkap !== $user['nama_lengkap']) {
            $this->userModel->updateProfile($userId, $namaLengkap);
            Auth::updateName($namaLengkap);
        }

        if ($oldPassword === '' && $newPassword === '' && $confirmPassword === '') {
            Helpers::setFlash('success', 'Profil admin diperbarui.');
            Helpers::redirect('settings');
        }

        if (!password_verify($oldPassword, $user['password_hash'])) {
            Helpers::setFlash('danger', 'Password lama tidak sesuai.');
            Helpers::redirect('settings');
        }
        if (strlen($newPassword) < 6) {
            Helpers::setFlash('danger', 'Password baru minimal 6 karakter.');
            Helpers::redirect('settings');
        }
        if ($newPassword !== $confirmPassword) {
            Helpers::setFlash('danger', 'Konfirmasi password baru tidak cocok.');
            Helpers::redirect('settings');
        }

        $this->userModel->updatePassword($userId, $newPassword);
        Helpers::setFlash('success', 'Password berhasil diubah.');
        Helpers::redirect('settings');
    }
}

