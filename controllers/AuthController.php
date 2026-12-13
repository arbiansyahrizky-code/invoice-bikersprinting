<?php
declare(strict_types=1);

final class AuthController extends Controller
{
    public function loginForm(): void
    {
        if (Auth::check()) {
            Helpers::redirect('dashboard');
        }

        $settingModel = new SettingModel();
        $appSetting = $settingModel->get();

        $this->render('auth/login', [
            'pageTitle' => 'Login — ' . ($appSetting['nama_usaha'] ?? 'BIKERS PRINTING.'),
            'appSetting' => $appSetting,
        ], false);
    }

    public function login(): void
    {
        $this->requirePost();

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            Helpers::setFlash('danger', 'Username dan password wajib diisi.');
            Helpers::redirect('login');
        }

        $userModel = new UserModel();
        $user = $userModel->findByUsername($username);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            Helpers::setFlash('danger', 'Username atau password salah.');
            Helpers::redirect('login');
        }

        Auth::login($user);
        Helpers::setFlash('success', 'Selamat datang kembali, ' . $user['nama_lengkap'] . '!');
        Helpers::redirect('dashboard');
    }

    public function logout(): void
    {
        $this->requirePost();
        Auth::logout();
        Auth::startSession();
        Helpers::setFlash('success', 'Anda telah keluar dari sistem.');
        Helpers::redirect('login');
    }
}

