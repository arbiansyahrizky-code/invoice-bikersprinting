<?php
declare(strict_types=1);

final class DashboardController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();

        $invoiceModel = new InvoiceModel();
        $stats = $invoiceModel->getDashboardStats();

        $this->render('dashboard/index', [
            'pageTitle' => 'Dashboard',
            'activeMenu' => 'dashboard',
            'stats' => $stats,
        ]);
    }
}

