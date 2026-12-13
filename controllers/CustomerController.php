<?php
declare(strict_types=1);

final class CustomerController extends Controller
{
    private CustomerModel $customerModel;

    public function __construct()
    {
        $this->customerModel = new CustomerModel();
    }

    public function index(): void
    {
        Auth::requireLogin();

        $q = trim((string) ($_GET['q'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = $this->customerModel->paginate($q, $status, $page, 12);

        $this->render('customers/index', [
            'pageTitle' => 'Data Pelanggan',
            'activeMenu' => 'customers',
            'result' => $result,
            'q' => $q,
            'status' => $status,
            'nextKode' => $this->customerModel->generateNextCode(),
        ]);
    }

    public function show(): void
    {
        Auth::requireLogin();

        $id = (int) ($_GET['id'] ?? 0);
        $customer = $this->customerModel->find($id);
        if (!$customer) {
            Helpers::setFlash('danger', 'Pelanggan tidak ditemukan.');
            Helpers::redirect('customers');
        }

        $invoiceModel = new InvoiceModel();
        $invoices = $invoiceModel->getByCustomer($id);
        $summary = $this->customerModel->getSummary($id);

        $this->render('customers/show', [
            'pageTitle' => 'Detail Pelanggan — ' . $customer['nama'],
            'activeMenu' => 'customers',
            'customer' => $customer,
            'invoices' => $invoices,
            'summary' => $summary,
        ]);
    }

    public function store(): void
    {
        Auth::requireLogin();
        $this->requirePost();

        $nama = trim((string) ($_POST['nama'] ?? ''));
        $alamat = trim((string) ($_POST['alamat'] ?? ''));
        $waRaw = trim((string) ($_POST['no_wa'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $catatan = trim((string) ($_POST['catatan'] ?? ''));

        $noWa = Helpers::normalizeWa($waRaw);

        $errors = [];
        if ($nama === '') {
            $errors[] = 'Nama / Instansi pelanggan wajib diisi.';
        }
        if ($noWa === '') {
            $errors[] = 'Nomor WhatsApp wajib diisi dengan format valid (contoh: 628123456789).';
        } elseif ($this->customerModel->findByWa($noWa) !== null) {
            $errors[] = 'Nomor WhatsApp ' . $noWa . ' sudah terdaftar pada pelanggan lain.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }

        if ($errors !== []) {
            $msg = implode(' ', $errors);
            if (Helpers::isAjax()) {
                Helpers::json(['ok' => false, 'message' => $msg], 422);
            }
            Helpers::setFlash('danger', $msg);
            Helpers::redirect('customers');
        }

        $newId = $this->customerModel->create([
            'nama' => $nama,
            'alamat' => $alamat,
            'no_wa' => $noWa,
            'email' => $email,
            'catatan' => $catatan,
            'status' => 'aktif',
        ]);
        $created = $this->customerModel->find($newId);

        if (Helpers::isAjax()) {
            Helpers::json([
                'ok' => true,
                'message' => 'Pelanggan berhasil ditambahkan.',
                'customer' => $created,
            ]);
        }

        Helpers::setFlash('success', 'Pelanggan ' . ($created['kode_pelanggan'] ?? '') . ' berhasil ditambahkan.');
        Helpers::redirect('customers');
    }

    public function update(): void
    {
        Auth::requireLogin();
        $this->requirePost();

        $id = (int) ($_POST['id'] ?? 0);
        $existing = $this->customerModel->find($id);
        if (!$existing) {
            Helpers::setFlash('danger', 'Pelanggan tidak ditemukan.');
            Helpers::redirect('customers');
        }

        $nama = trim((string) ($_POST['nama'] ?? ''));
        $alamat = trim((string) ($_POST['alamat'] ?? ''));
        $waRaw = trim((string) ($_POST['no_wa'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        $status = in_array($_POST['status'] ?? 'aktif', ['aktif', 'nonaktif'], true)
            ? (string) $_POST['status']
            : $existing['status'];

        $noWa = Helpers::normalizeWa($waRaw);

        $errors = [];
        if ($nama === '') {
            $errors[] = 'Nama / Instansi pelanggan wajib diisi.';
        }
        if ($noWa === '') {
            $errors[] = 'Nomor WhatsApp wajib berformat 62 (contoh: 628123456789).';
        } elseif ($this->customerModel->findByWa($noWa, $id) !== null) {
            $errors[] = 'Nomor WhatsApp ' . $noWa . ' sudah digunakan pelanggan lain.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }

        if ($errors !== []) {
            Helpers::setFlash('danger', implode(' ', $errors));
            Helpers::redirect('customers');
        }

        $this->customerModel->update($id, [
            'nama' => $nama,
            'alamat' => $alamat,
            'no_wa' => $noWa,
            'email' => $email,
            'catatan' => $catatan,
            'status' => $status,
        ]);

        Helpers::setFlash('success', 'Data pelanggan ' . $existing['kode_pelanggan'] . ' berhasil diperbarui.');
        Helpers::redirect('customers');
    }

    public function toggleStatus(): void
    {
        Auth::requireLogin();
        $this->requirePost();

        $id = (int) ($_POST['id'] ?? 0);
        $customer = $this->customerModel->find($id);
        if (!$customer) {
            Helpers::setFlash('danger', 'Pelanggan tidak ditemukan.');
            Helpers::redirect('customers');
        }

        $newStatus = $customer['status'] === 'aktif' ? 'nonaktif' : 'aktif';
        $this->customerModel->setStatus($id, $newStatus);

        $label = $newStatus === 'aktif' ? 'diaktifkan kembali' : 'dinonaktifkan';
        Helpers::setFlash('success', 'Pelanggan ' . $customer['nama'] . ' berhasil ' . $label . '.');
        Helpers::redirect('customers');
    }

    public function delete(): void
    {
        Auth::requireLogin();
        $this->requirePost();

        $id = (int) ($_POST['id'] ?? 0);
        $customer = $this->customerModel->find($id);
        if (!$customer) {
            Helpers::setFlash('danger', 'Pelanggan tidak ditemukan.');
            Helpers::redirect('customers');
        }

        if ($this->customerModel->hasInvoices($id)) {
            Helpers::setFlash(
                'warning',
                'Pelanggan ' . $customer['nama'] . ' sudah memiliki riwayat invoice sehingga tidak dapat dihapus, silakan nonaktifkan saja.'
            );
            Helpers::redirect('customers');
        }

        $this->customerModel->delete($id);
        Helpers::setFlash('success', 'Pelanggan ' . $customer['nama'] . ' berhasil dihapus permanen.');
        Helpers::redirect('customers');
    }

    public function exportCsv(): void
    {
        Auth::requireLogin();

        $rows = $this->customerModel->allForExport();
        $filename = 'data-pelanggan-bikers-printing-' . date('Ymd-His') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'wb');
        // UTF-8 BOM agar terbaca rapi di Microsoft Excel
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, [
            'Kode Pelanggan',
            'Nama / Instansi',
            'Alamat',
            'No. WhatsApp',
            'Email',
            'Catatan',
            'Status',
            'Tanggal Daftar',
            'Total Invoice',
            'Total Transaksi',
            'Sisa Piutang',
        ]);

        foreach ($rows as $r) {
            fputcsv($out, [
                $r['kode_pelanggan'],
                $r['nama'],
                $r['alamat'] ?? '',
                $r['no_wa'],
                $r['email'] ?? '',
                $r['catatan'] ?? '',
                $r['status'],
                date('Y-m-d', strtotime($r['created_at'])),
                (int) $r['total_invoice'],
                (float) $r['total_transaksi'],
                (float) $r['sisa_piutang'],
            ]);
        }

        fclose($out);
        exit;
    }

    public function downloadTemplate(): void
    {
        Auth::requireLogin();

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="template-impor-pelanggan.csv"');

        $out = fopen('php://output', 'wb');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['nama', 'alamat', 'no_wa', 'email', 'catatan']);
        fputcsv($out, [
            'SMK Negeri 1 Malang',
            'Jl. Sonokembang No. 1, Malang',
            '6281234567890',
            'tu@smkn1malang.sch.id',
            'Pelanggan SIPLah',
        ]);
        fclose($out);
        exit;
    }

    public function importCsv(): void
    {
        Auth::requireLogin();
        $this->requirePost();

        if (empty($_FILES['csv_file']) || ($_FILES['csv_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Helpers::setFlash('danger', 'Pilih file CSV yang valid untuk diimpor.');
            Helpers::redirect('customers');
        }

        $ext = strtolower(pathinfo((string) ($_FILES['csv_file']['name'] ?? ''), PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            Helpers::setFlash('danger', 'Format file harus .csv.');
            Helpers::redirect('customers');
        }

        $tmpPath = (string) $_FILES['csv_file']['tmp_name'];
        $handle = fopen($tmpPath, 'rb');
        if (!$handle) {
            Helpers::setFlash('danger', 'Gagal membaca file CSV.');
            Helpers::redirect('customers');
        }

        // Deteksi separator koma atau titik koma (umum di Excel region Indonesia)
        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            Helpers::setFlash('danger', 'File CSV kosong.');
            Helpers::redirect('customers');
        }
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $header = fgetcsv($handle, 0, $delimiter);
        if (!$header) {
            fclose($handle);
            Helpers::setFlash('danger', 'Header CSV tidak ditemukan.');
            Helpers::redirect('customers');
        }

        // Bersihkan UTF-8 BOM pada kolom pertama
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $normalizedHeader = array_map(static fn($h) => strtolower(trim((string) $h)), $header);

        $colMap = [
            'nama' => array_search('nama', $normalizedHeader, true),
            'alamat' => array_search('alamat', $normalizedHeader, true),
            'no_wa' => array_search('no_wa', $normalizedHeader, true),
            'email' => array_search('email', $normalizedHeader, true),
            'catatan' => array_search('catatan', $normalizedHeader, true),
        ];

        // Dukung juga header berbahasa Indonesia dari hasil ekspor
        if ($colMap['nama'] === false) {
            $colMap['nama'] = array_search('nama / instansi', $normalizedHeader, true);
        }
        if ($colMap['no_wa'] === false) {
            $colMap['no_wa'] = array_search('no. whatsapp', $normalizedHeader, true);
        }

        if ($colMap['nama'] === false || $colMap['no_wa'] === false) {
            fclose($handle);
            Helpers::setFlash('danger', 'Header CSV wajib memuat kolom "nama" dan "no_wa". Unduh template CSV terlebih dahulu.');
            Helpers::redirect('customers');
        }

        $imported = 0;
        $skipped = 0;
        $rowNum = 1;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rowNum++;
            $nama = trim((string) ($row[$colMap['nama']] ?? ''));
            $waRaw = trim((string) ($row[$colMap['no_wa']] ?? ''));
            $alamat = $colMap['alamat'] !== false ? trim((string) ($row[$colMap['alamat']] ?? '')) : '';
            $email = $colMap['email'] !== false ? trim((string) ($row[$colMap['email']] ?? '')) : '';
            $catatan = $colMap['catatan'] !== false ? trim((string) ($row[$colMap['catatan']] ?? '')) : '';

            $noWa = Helpers::normalizeWa($waRaw);
            if ($nama === '' || $noWa === '') {
                $skipped++;
                continue;
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $email = '';
            }
            if ($this->customerModel->findByWa($noWa) !== null) {
                $skipped++;
                continue;
            }

            $this->customerModel->create([
                'nama' => $nama,
                'alamat' => $alamat,
                'no_wa' => $noWa,
                'email' => $email,
                'catatan' => $catatan,
                'status' => 'aktif',
            ]);
            $imported++;
        }

        fclose($handle);
        Helpers::setFlash(
            $imported > 0 ? 'success' : 'warning',
            "Impor selesai: {$imported} pelanggan ditambahkan, {$skipped} baris dilewati (kosong/tidak valid/WA ganda)."
        );
        Helpers::redirect('customers');
    }

    public function searchJson(): void
    {
        Auth::requireLogin();
        $q = trim((string) ($_GET['q'] ?? ''));
        $items = $this->customerModel->searchActive($q, 40);
        Helpers::json(['ok' => true, 'items' => $items]);
    }
}

