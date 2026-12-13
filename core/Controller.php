<?php
declare(strict_types=1);

/**
 * Base Controller untuk merender view dengan layout bersama.
 */
abstract class Controller
{
    protected function render(string $view, array $data = [], bool $withLayout = true): void
    {
        $viewPath = __DIR__ . '/../views/' . ltrim($view, '/') . '.php';
        if (!is_file($viewPath)) {
            http_response_code(404);
            exit('View tidak ditemukan.');
        }

        extract($data, EXTR_SKIP);

        if ($withLayout) {
            $settingModel = new SettingModel();
            $appSetting = $settingModel->get();
            $authUser = Auth::user();
            $flash = Helpers::popFlash();
            require __DIR__ . '/../views/layouts/header.php';
            require __DIR__ . '/../views/layouts/sidebar.php';
            require $viewPath;
            require __DIR__ . '/../views/layouts/footer.php';
            return;
        }

        $flash = Helpers::popFlash();
        require $viewPath;
    }

    protected function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            exit('Metode tidak diizinkan.');
        }
        Csrf::requireValid();
    }
}

