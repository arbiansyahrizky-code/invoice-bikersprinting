<?php
declare(strict_types=1);

require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Helpers.php';
require_once __DIR__ . '/core/Csrf.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Uploader.php';
require_once __DIR__ . '/core/Controller.php';

require_once __DIR__ . '/models/UserModel.php';
require_once __DIR__ . '/models/SettingModel.php';
require_once __DIR__ . '/models/CustomerModel.php';
require_once __DIR__ . '/models/InvoiceModel.php';

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/DashboardController.php';
require_once __DIR__ . '/controllers/CustomerController.php';
require_once __DIR__ . '/controllers/InvoiceController.php';
require_once __DIR__ . '/controllers/SettingController.php';

date_default_timezone_set((string) Helpers::config('timezone', 'Asia/Jakarta'));
Auth::startSession();

$route = trim((string) ($_GET['route'] ?? ''), '/');
if ($route === '') {
    $reqPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $base = Helpers::baseUrl();
    if ($base !== '' && str_starts_with($reqPath, $base)) {
        $reqPath = substr($reqPath, strlen($base));
    }
    $route = trim($reqPath, '/');
    if ($route === 'index.php') {
        $route = '';
    }
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$routes = [
    '' => ['DashboardController', 'index'],
    'dashboard' => ['DashboardController', 'index'],
    'login' => [$method === 'POST' ? 'AuthController' : 'AuthController', $method === 'POST' ? 'login' : 'loginForm'],
    'logout' => ['AuthController', 'logout'],

    'customers' => ['CustomerController', 'index'],
    'customers/show' => ['CustomerController', 'show'],
    'customers/store' => ['CustomerController', 'store'],
    'customers/update' => ['CustomerController', 'update'],
    'customers/toggle-status' => ['CustomerController', 'toggleStatus'],
    'customers/delete' => ['CustomerController', 'delete'],
    'customers/export' => ['CustomerController', 'exportCsv'],
    'customers/import' => ['CustomerController', 'importCsv'],
    'customers/template' => ['CustomerController', 'downloadTemplate'],
    'customers/search' => ['CustomerController', 'searchJson'],

    'invoices' => ['InvoiceController', 'index'],
    'invoices/create' => ['InvoiceController', 'create'],
    'invoices/store' => ['InvoiceController', 'store'],
    'invoices/edit' => ['InvoiceController', 'edit'],
    'invoices/update' => ['InvoiceController', 'update'],
    'invoices/view' => ['InvoiceController', 'show'],
    'invoices/pay' => ['InvoiceController', 'recordPayment'],
    'invoices/delete' => ['InvoiceController', 'delete'],
    'invoices/next-number' => ['InvoiceController', 'nextNumberJson'],

    'settings' => ['SettingController', 'index'],
    'settings/update-business' => ['SettingController', 'updateBusiness'],
    'settings/update-password' => ['SettingController', 'updatePassword'],
];

if (!isset($routes[$route])) {
    http_response_code(404);
    if (Auth::check()) {
        Helpers::setFlash('warning', 'Halaman yang dituju tidak ditemukan.');
        Helpers::redirect('dashboard');
    }
    Helpers::redirect('login');
}

[$controllerClass, $action] = $routes[$route];
$controller = new $controllerClass();
$controller->$action();

