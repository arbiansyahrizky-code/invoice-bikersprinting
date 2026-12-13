<?php
declare(strict_types=1);

final class InvoiceController extends Controller
{
    private InvoiceModel $invoiceModel;
    private CustomerModel $customerModel;
    private SettingModel $settingModel;

    public function __construct()
    {
        $this->invoiceModel = new InvoiceModel();
        $this->customerModel = new CustomerModel();
        $this->settingModel = new SettingModel();
    }

    /**
     * Halaman Riwayat Invoice.
     */
    public function index(): void
    {
        Auth::requireLogin();

        $filters = [
            'q' => trim((string) ($_GET['q'] ?? '')),
            'date_from' => trim((string) ($_GET['date_from'] ?? '')),
            'date_to' => trim((string) ($_GET['date_to'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? '')),
            'jenis_transaksi' => trim((string) ($_GET['jenis_transaksi'] ?? '')),
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = $this->invoiceModel->paginate($filters, $page, 12);

        $this->render('invoices/index', [
            'pageTitle' => 'Riwayat Invoice',
            'activeMenu' => 'invoices',
            'result' => $result,
            'filters' => $filters,
        ]);
    }

    /**
     * Halaman Buat Invoice (mendukung pre-select pelanggan atau duplikat invoice).
     */
    public function create(): void
    {
        Auth::requireLogin();

        $preCustomerId = (int) ($_GET['customer_id'] ?? 0);
        $duplicateId = (int) ($_GET['duplicate_id'] ?? 0);

        $tanggal = date('Y-m-d');
        $invoiceData = [
            'id' => null,
            'no_invoice' => $this->invoiceModel->previewNextNoInvoice($tanggal),
            'customer_id' => $preCustomerId ?: '',
            'tanggal' => $tanggal,
            'jenis_transaksi' => 'WhatsApp Admin',
            'no_pesanan_siplah' => '',
            'dp' => 0,
            'catatan' => '',
            'items' => [
                ['deskripsi' => '', 'harga' => '', 'jumlah' => 1],
            ],
        ];

        if ($duplicateId > 0) {
            $source = $this->invoiceModel->findWithItems($duplicateId);
            if ($source) {
                $invoiceData['customer_id'] = (int) $source['customer_id'];
                $invoiceData['jenis_transaksi'] = $source['jenis_transaksi'];
                $invoiceData['no_pesanan_siplah'] = (string) ($source['no_pesanan_siplah'] ?? '');
                $invoiceData['catatan'] = (string) ($source['catatan'] ?? '');
                $invoiceData['dp'] = 0; // Invoice duplikat mulai pembayaran baru (DP 0)
                $invoiceData['items'] = array_map(static fn($it) => [
                    'deskripsi' => $it['deskripsi'],
                    'harga' => (float) $it['harga'],
                    'jumlah' => (float) $it['jumlah'],
                ], $source['items']);
            }
        }

        $customers = $this->customerModel->searchActive('', 200);
        $selectedCustomer = $invoiceData['customer_id'] ? $this->customerModel->find((int) $invoiceData['customer_id']) : null;
        if ($selectedCustomer && $selectedCustomer['status'] !== 'aktif') {
            $customers[] = $selectedCustomer;
        }

        $this->render('invoices/form', [
            'pageTitle' => $duplicateId > 0 ? 'Duplikat Invoice' : 'Buat Invoice',
            'activeMenu' => 'invoice_create',
            'mode' => 'create',
            'invoiceData' => $invoiceData,
            'customers' => $customers,
            'selectedCustomer' => $selectedCustomer,
            'appSetting' => $this->settingModel->get(),
        ]);
    }

    public function store(): void
    {
        Auth::requireLogin();
        $this->requirePost();

        try {
            $header = $this->extractHeaderFromPost();
            $rawItems = $this->extractItemsFromPost();
            $invoiceId = $this->invoiceModel->create($header, $rawItems, (int) Auth::id());

            Helpers::setFlash('success', 'Invoice berhasil disimpan.');
            Helpers::redirect('invoices/view?id=' . $invoiceId);
        } catch (InvalidArgumentException $e) {
            Helpers::setFlash('danger', $e->getMessage());
            Helpers::redirect('invoices/create');
        } catch (Throwable $e) {
            Helpers::setFlash('danger', 'Terjadi kesalahan saat menyimpan invoice.');
            Helpers::redirect('invoices/create');
        }
    }

    public function edit(): void
    {
        Auth::requireLogin();

        $id = (int) ($_GET['id'] ?? 0);
        $invoice = $this->invoiceModel->findWithItems($id);
        if (!$invoice) {
            Helpers::setFlash('danger', 'Invoice tidak ditemukan.');
            Helpers::redirect('invoices');
        }

        $customers = $this->customerModel->searchActive('', 200);
        $selectedCustomer = $this->customerModel->find((int) $invoice['customer_id']);
        $existsInList = false;
        foreach ($customers as $c) {
            if ((int) $c['id'] === (int) $invoice['customer_id']) {
                $existsInList = true;
                break;
            }
        }
        if (!$existsInList && $selectedCustomer) {
            $customers[] = $selectedCustomer;
        }

        $this->render('invoices/form', [
            'pageTitle' => 'Edit Invoice ' . $invoice['no_invoice'],
            'activeMenu' => 'invoices',
            'mode' => 'edit',
            'invoiceData' => $invoice,
            'customers' => $customers,
            'selectedCustomer' => $selectedCustomer,
            'appSetting' => $this->settingModel->get(),
        ]);
    }

    public function update(): void
    {
        Auth::requireLogin();
        $this->requirePost();

        $id = (int) ($_POST['id'] ?? 0);
        try {
            $header = $this->extractHeaderFromPost();
            $rawItems = $this->extractItemsFromPost();
            $this->invoiceModel->update($id, $header, $rawItems);

            Helpers::setFlash('success', 'Perubahan invoice berhasil disimpan.');
            Helpers::redirect('invoices/view?id=' . $id);
        } catch (InvalidArgumentException $e) {
            Helpers::setFlash('danger', $e->getMessage());
            Helpers::redirect('invoices/edit?id=' . $id);
        } catch (Throwable $e) {
            Helpers::setFlash('danger', 'Gagal memperbarui invoice.');
            Helpers::redirect('invoices/edit?id=' . $id);
        }
    }

    public function show(): void
    {
        Auth::requireLogin();

        $id = (int) ($_GET['id'] ?? 0);
        $invoice = $this->invoiceModel->findWithItems($id);
        if (!$invoice) {
            Helpers::setFlash('danger', 'Invoice tidak ditemukan.');
            Helpers::redirect('invoices');
        }

        $this->render('invoices/view', [
            'pageTitle' => 'Invoice ' . $invoice['no_invoice'],
            'activeMenu' => 'invoices',
            'invoice' => $invoice,
            'appSetting' => $this->settingModel->get(),
        ]);
    }

    public function recordPayment(): void
    {
        Auth::requireLogin();
        $this->requirePost();

        $id = (int) ($_POST['invoice_id'] ?? 0);
        $amount = $this->parseMoney($_POST['jumlah_bayar'] ?? 0);
        $tanggalBayar = trim((string) ($_POST['tanggal_bayar'] ?? date('Y-m-d')));
        $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalBayar)) {
            $tanggalBayar = date('Y-m-d');
        }

        try {
            $res = $this->invoiceModel->recordPayment($id, $amount, $tanggalBayar, $keterangan);
            Helpers::setFlash(
                'success',
                'Pembayaran ' . Helpers::rupiah($amount) . ' dicatat. Status invoice: ' . $res['status'] . '.'
            );
        } catch (InvalidArgumentException $e) {
            Helpers::setFlash('danger', $e->getMessage());
        } catch (Throwable $e) {
            Helpers::setFlash('danger', 'Gagal mencatat pembayaran.');
        }

        $redirectTo = ($_POST['redirect_to'] ?? '') === 'view'
            ? 'invoices/view?id=' . $id
            : 'invoices';
        Helpers::redirect($redirectTo);
    }

    public function delete(): void
    {
        Auth::requireLogin();
        $this->requirePost();

        $id = (int) ($_POST['id'] ?? 0);
        $invoice = $this->invoiceModel->findWithItems($id);
        if (!$invoice) {
            Helpers::setFlash('danger', 'Invoice tidak ditemukan.');
            Helpers::redirect('invoices');
        }

        $this->invoiceModel->delete($id);
        Helpers::setFlash('success', 'Invoice ' . $invoice['no_invoice'] . ' berhasil dihapus.');
        Helpers::redirect('invoices');
    }

    public function nextNumberJson(): void
    {
        Auth::requireLogin();
        $tanggal = trim((string) ($_GET['tanggal'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = date('Y-m-d');
        }
        Helpers::json([
            'ok' => true,
            'no_invoice' => $this->invoiceModel->previewNextNoInvoice($tanggal),
            'tanggal_indo' => Helpers::tanggalIndo($tanggal),
        ]);
    }

    private function extractHeaderFromPost(): array
    {
        $customerId = (int) ($_POST['customer_id'] ?? 0);
        $tanggal = trim((string) ($_POST['tanggal'] ?? ''));
        $jenis = trim((string) ($_POST['jenis_transaksi'] ?? ''));
        $noSiplah = trim((string) ($_POST['no_pesanan_siplah'] ?? ''));
        $dp = $this->parseMoney($_POST['dp'] ?? 0);
        $catatan = trim((string) ($_POST['catatan'] ?? ''));

        if ($customerId <= 0) {
            throw new InvalidArgumentException('Pelanggan wajib dipilih.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || strtotime($tanggal) === false) {
            throw new InvalidArgumentException('Format tanggal invoice tidak valid.');
        }
        if (!in_array($jenis, ['SIPLah', 'WhatsApp Admin'], true)) {
            throw new InvalidArgumentException('Jenis transaksi wajib dipilih (SIPLah atau WhatsApp Admin).');
        }

        return [
            'customer_id' => $customerId,
            'tanggal' => $tanggal,
            'jenis_transaksi' => $jenis,
            'no_pesanan_siplah' => $noSiplah,
            'dp' => $dp,
            'catatan' => $catatan,
        ];
    }

    private function extractItemsFromPost(): array
    {
        $deskripsis = (array) ($_POST['item_deskripsi'] ?? []);
        $hargas = (array) ($_POST['item_harga'] ?? []);
        $jumlahs = (array) ($_POST['item_jumlah'] ?? []);

        $items = [];
        $count = max(count($deskripsis), count($hargas), count($jumlahs));
        for ($i = 0; $i < $count; $i++) {
            $items[] = [
                'deskripsi' => (string) ($deskripsis[$i] ?? ''),
                'harga' => $this->parseMoney($hargas[$i] ?? 0),
                'jumlah' => (float) str_replace(',', '.', (string) ($jumlahs[$i] ?? 0)),
            ];
        }
        return $items;
    }

    private function parseMoney(mixed $val): float
    {
        if (is_int($val) || is_float($val)) {
            return (float) $val;
        }
        $str = trim((string) $val);
        if ($str === '') {
            return 0.0;
        }
        // Hilangkan format ribuan titik dan simbol Rp
        $clean = str_replace(['Rp', 'rp', ' ', '.'], '', $str);
        $clean = str_replace(',', '.', $clean);
        return (float) $clean;
    }
}

