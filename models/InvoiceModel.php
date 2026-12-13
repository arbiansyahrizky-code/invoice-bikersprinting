<?php
declare(strict_types=1);

final class InvoiceModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    /**
     * Menghasilkan nomor invoice unik format BPYYYYMMXXX (contoh: BP202612001)
     * menggunakan penguncian baris dalam transaksi database.
     */
    private function generateNoInvoiceInTx(string $tanggal): string
    {
        $ts = strtotime($tanggal) ?: time();
        $prefix = 'BP' . date('Ym', $ts);

        $stmt = $this->pdo->prepare(
            'SELECT no_invoice FROM invoices WHERE no_invoice LIKE :prefix ORDER BY no_invoice DESC LIMIT 1 FOR UPDATE'
        );
        $stmt->execute(['prefix' => $prefix . '%']);
        $lastNo = $stmt->fetchColumn();

        $nextSeq = 1;
        if ($lastNo && preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', (string) $lastNo, $m)) {
            $nextSeq = ((int) $m[1]) + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Validasi item & hitung ulang total, sisa bayar, dan status di server.
     *
     * @throws InvalidArgumentException
     */
    public function computeTotalsAndStatus(array $rawItems, float $dp): array
    {
        $items = [];
        $total = 0.0;

        foreach ($rawItems as $row) {
            $deskripsi = trim((string) ($row['deskripsi'] ?? ''));
            $harga = round((float) ($row['harga'] ?? 0), 2);
            $jumlah = round((float) ($row['jumlah'] ?? 0), 2);

            if ($deskripsi === '' && $harga == 0.0 && $jumlah == 0.0) {
                continue;
            }
            if ($deskripsi === '') {
                throw new InvalidArgumentException('Deskripsi barang tidak boleh kosong pada baris yang terisi.');
            }
            if ($harga < 0) {
                throw new InvalidArgumentException('Harga barang tidak boleh bernilai negatif.');
            }
            if ($jumlah <= 0) {
                throw new InvalidArgumentException('Jumlah barang harus lebih dari 0.');
            }

            $subtotal = round($harga * $jumlah, 2);
            $total = round($total + $subtotal, 2);
            $items[] = [
                'deskripsi' => $deskripsi,
                'harga' => $harga,
                'jumlah' => $jumlah,
                'subtotal' => $subtotal,
            ];
        }

        if ($items === []) {
            throw new InvalidArgumentException('Minimal harus ada 1 baris barang yang valid.');
        }

        $dp = round($dp, 2);
        if ($dp < 0) {
            throw new InvalidArgumentException('Nilai DP tidak boleh negatif.');
        }

        $sisaBayar = round($total - $dp, 2);
        if ($dp <= 0) {
            $status = 'Belum Bayar';
        } elseif ($sisaBayar <= 0) {
            $status = 'Lunas';
        } else {
            $status = 'DP';
        }

        return [
            'items' => $items,
            'total' => $total,
            'dp' => $dp,
            'sisa_bayar' => $sisaBayar,
            'status' => $status,
        ];
    }

    public function create(array $header, array $rawItems, int $userId): int
    {
        $calc = $this->computeTotalsAndStatus($rawItems, (float) ($header['dp'] ?? 0));

        $customerModel = new CustomerModel();
        $customer = $customerModel->find((int) $header['customer_id']);
        if (!$customer) {
            throw new InvalidArgumentException('Pelanggan tidak ditemukan.');
        }

        $this->pdo->beginTransaction();
        try {
            $noInvoice = $this->generateNoInvoiceInTx($header['tanggal']);

            $stmt = $this->pdo->prepare(
                'INSERT INTO invoices (
                    no_invoice, customer_id, pelanggan_nama, pelanggan_alamat, pelanggan_wa,
                    tanggal, jenis_transaksi, no_pesanan_siplah,
                    total, dp, sisa_bayar, status, catatan, created_by
                ) VALUES (
                    :no_invoice, :customer_id, :pelanggan_nama, :pelanggan_alamat, :pelanggan_wa,
                    :tanggal, :jenis_transaksi, :no_pesanan_siplah,
                    :total, :dp, :sisa_bayar, :status, :catatan, :created_by
                )'
            );
            $stmt->execute([
                'no_invoice' => $noInvoice,
                'customer_id' => (int) $customer['id'],
                'pelanggan_nama' => $customer['nama'],
                'pelanggan_alamat' => $customer['alamat'],
                'pelanggan_wa' => $customer['no_wa'],
                'tanggal' => $header['tanggal'],
                'jenis_transaksi' => $header['jenis_transaksi'],
                'no_pesanan_siplah' => $header['jenis_transaksi'] === 'SIPLah' && $header['no_pesanan_siplah'] !== ''
                    ? $header['no_pesanan_siplah']
                    : null,
                'total' => $calc['total'],
                'dp' => $calc['dp'],
                'sisa_bayar' => $calc['sisa_bayar'],
                'status' => $calc['status'],
                'catatan' => $header['catatan'] !== '' ? $header['catatan'] : null,
                'created_by' => $userId,
            ]);

            $invoiceId = (int) $this->pdo->lastInsertId();
            $this->insertItems($invoiceId, $calc['items']);

            if ($calc['dp'] > 0) {
                $payStmt = $this->pdo->prepare(
                    'INSERT INTO invoice_payments (invoice_id, tanggal_bayar, jumlah_bayar, keterangan)
                     VALUES (:invoice_id, :tanggal_bayar, :jumlah_bayar, :keterangan)'
                );
                $payStmt->execute([
                    'invoice_id' => $invoiceId,
                    'tanggal_bayar' => $header['tanggal'],
                    'jumlah_bayar' => $calc['dp'],
                    'keterangan' => $calc['status'] === 'Lunas' ? 'Pembayaran Lunas Awal' : 'Pembayaran DP Awal',
                ]);
            }

            $this->pdo->commit();
            return $invoiceId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $id, array $header, array $rawItems): bool
    {
        $existing = $this->findWithItems($id);
        if (!$existing) {
            throw new InvalidArgumentException('Invoice tidak ditemukan.');
        }

        $calc = $this->computeTotalsAndStatus($rawItems, (float) ($header['dp'] ?? 0));

        $customerId = (int) $header['customer_id'];
        $pelangganNama = $existing['pelanggan_nama'];
        $pelangganAlamat = $existing['pelanggan_alamat'];
        $pelangganWa = $existing['pelanggan_wa'];

        // Jika pelanggan diganti saat edit invoice, perbarui snapshot ke pelanggan baru
        if ($customerId !== (int) $existing['customer_id']) {
            $customerModel = new CustomerModel();
            $customer = $customerModel->find($customerId);
            if (!$customer) {
                throw new InvalidArgumentException('Pelanggan tidak ditemukan.');
            }
            $pelangganNama = $customer['nama'];
            $pelangganAlamat = $customer['alamat'];
            $pelangganWa = $customer['no_wa'];
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE invoices SET
                    customer_id = :customer_id,
                    pelanggan_nama = :pelanggan_nama,
                    pelanggan_alamat = :pelanggan_alamat,
                    pelanggan_wa = :pelanggan_wa,
                    tanggal = :tanggal,
                    jenis_transaksi = :jenis_transaksi,
                    no_pesanan_siplah = :no_pesanan_siplah,
                    total = :total,
                    dp = :dp,
                    sisa_bayar = :sisa_bayar,
                    status = :status,
                    catatan = :catatan
                 WHERE id = :id'
            );
            $stmt->execute([
                'customer_id' => $customerId,
                'pelanggan_nama' => $pelangganNama,
                'pelanggan_alamat' => $pelangganAlamat,
                'pelanggan_wa' => $pelangganWa,
                'tanggal' => $header['tanggal'],
                'jenis_transaksi' => $header['jenis_transaksi'],
                'no_pesanan_siplah' => $header['jenis_transaksi'] === 'SIPLah' && $header['no_pesanan_siplah'] !== ''
                    ? $header['no_pesanan_siplah']
                    : null,
                'total' => $calc['total'],
                'dp' => $calc['dp'],
                'sisa_bayar' => $calc['sisa_bayar'],
                'status' => $calc['status'],
                'catatan' => $header['catatan'] !== '' ? $header['catatan'] : null,
                'id' => $id,
            ]);

            $delStmt = $this->pdo->prepare('DELETE FROM invoice_items WHERE invoice_id = :id');
            $delStmt->execute(['id' => $id]);
            $this->insertItems($id, $calc['items']);

            $diff = round($calc['dp'] - (float) $existing['dp'], 2);
            if (abs($diff) >= 0.01) {
                $payStmt = $this->pdo->prepare(
                    'INSERT INTO invoice_payments (invoice_id, tanggal_bayar, jumlah_bayar, keterangan)
                     VALUES (:invoice_id, :tanggal_bayar, :jumlah_bayar, :keterangan)'
                );
                $payStmt->execute([
                    'invoice_id' => $id,
                    'tanggal_bayar' => date('Y-m-d'),
                    'jumlah_bayar' => $diff,
                    'keterangan' => 'Penyesuaian pembayaran saat edit invoice',
                ]);
            }

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function insertItems(int $invoiceId, array $items): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO invoice_items (invoice_id, urutan, deskripsi, harga, jumlah, subtotal)
             VALUES (:invoice_id, :urutan, :deskripsi, :harga, :jumlah, :subtotal)'
        );
        foreach ($items as $idx => $item) {
            $stmt->execute([
                'invoice_id' => $invoiceId,
                'urutan' => $idx + 1,
                'deskripsi' => $item['deskripsi'],
                'harga' => $item['harga'],
                'jumlah' => $item['jumlah'],
                'subtotal' => $item['subtotal'],
            ]);
        }
    }

    public function recordPayment(int $id, float $amount, string $tanggalBayar, string $keterangan = ''): array
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal pembayaran harus lebih dari 0.');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM invoices WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $invoice = $stmt->fetch();
            if (!$invoice) {
                throw new InvalidArgumentException('Invoice tidak ditemukan.');
            }

            $total = round((float) $invoice['total'], 2);
            $currentDp = round((float) $invoice['dp'], 2);
            $newDp = round($currentDp + $amount, 2);

            $sisaBayar = round($total - $newDp, 2);
            $status = $sisaBayar <= 0 ? 'Lunas' : 'DP';

            $updStmt = $this->pdo->prepare(
                'UPDATE invoices SET dp = :dp, sisa_bayar = :sisa_bayar, status = :status WHERE id = :id'
            );
            $updStmt->execute([
                'dp' => $newDp,
                'sisa_bayar' => $sisaBayar,
                'status' => $status,
                'id' => $id,
            ]);

            $payStmt = $this->pdo->prepare(
                'INSERT INTO invoice_payments (invoice_id, tanggal_bayar, jumlah_bayar, keterangan)
                 VALUES (:invoice_id, :tanggal_bayar, :jumlah_bayar, :keterangan)'
            );
            $payStmt->execute([
                'invoice_id' => $id,
                'tanggal_bayar' => $tanggalBayar,
                'jumlah_bayar' => $amount,
                'keterangan' => $keterangan !== '' ? $keterangan : ($status === 'Lunas' ? 'Pelunasan' : 'Cicilan / Tambah DP'),
            ]);

            $this->pdo->commit();
            return [
                'dp' => $newDp,
                'sisa_bayar' => $sisaBayar,
                'status' => $status,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM invoices WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function findWithItems(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT i.*, c.kode_pelanggan
             FROM invoices i
             LEFT JOIN customers c ON c.id = i.customer_id
             WHERE i.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $invoice = $stmt->fetch();
        if (!$invoice) {
            return null;
        }

        $itemStmt = $this->pdo->prepare('SELECT * FROM invoice_items WHERE invoice_id = :id ORDER BY urutan ASC, id ASC');
        $itemStmt->execute(['id' => $id]);
        $invoice['items'] = $itemStmt->fetchAll();

        $payStmt = $this->pdo->prepare('SELECT * FROM invoice_payments WHERE invoice_id = :id ORDER BY tanggal_bayar ASC, id ASC');
        $payStmt->execute(['id' => $id]);
        $invoice['payments'] = $payStmt->fetchAll();

        return $invoice;
    }

    public function getByCustomer(int $customerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM invoices WHERE customer_id = :id ORDER BY tanggal DESC, id DESC'
        );
        $stmt->execute(['id' => $customerId]);
        return $stmt->fetchAll();
    }

    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(i.no_invoice LIKE :q1 OR i.pelanggan_nama LIKE :q2 OR i.no_pesanan_siplah LIKE :q3 OR EXISTS (SELECT 1 FROM invoice_items ii WHERE ii.invoice_id = i.id AND ii.deskripsi LIKE :q4))';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $where[] = 'i.tanggal >= :date_from';
            $params['date_from'] = $dateFrom;
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $where[] = 'i.tanggal <= :date_to';
            $params['date_to'] = $dateTo;
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if (in_array($status, ['Belum Bayar', 'DP', 'Lunas'], true)) {
            $where[] = 'i.status = :status';
            $params['status'] = $status;
        }

        $jenis = trim((string) ($filters['jenis_transaksi'] ?? ''));
        if (in_array($jenis, ['SIPLah', 'WhatsApp Admin'], true)) {
            $where[] = 'i.jenis_transaksi = :jenis';
            $params['jenis'] = $jenis;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM invoices i $whereSql");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $summaryStmt = $this->pdo->prepare(
            "SELECT
                COALESCE(SUM(i.total), 0) AS sum_total,
                COALESCE(SUM(i.dp), 0) AS sum_dp,
                COALESCE(SUM(CASE WHEN i.sisa_bayar > 0 THEN i.sisa_bayar ELSE 0 END), 0) AS sum_sisa
             FROM invoices i $whereSql"
        );
        $summaryStmt->execute($params);
        $summary = $summaryStmt->fetch() ?: ['sum_total' => 0, 'sum_dp' => 0, 'sum_sisa' => 0];

        $sql = "SELECT i.*, c.kode_pelanggan
                FROM invoices i
                LEFT JOIN customers c ON c.id = i.customer_id
                $whereSql
                ORDER BY i.tanggal DESC, i.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => max(1, (int) ceil($total / $perPage)),
            'summary' => $summary,
        ];
    }

    public function getDashboardStats(): array
    {
        $custStats = $this->pdo->query(
            "SELECT
                COUNT(*) AS total_pelanggan,
                SUM(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END) AS pelanggan_aktif
             FROM customers"
        )->fetch() ?: ['total_pelanggan' => 0, 'pelanggan_aktif' => 0];

        $invStats = $this->pdo->query(
            'SELECT
                COUNT(*) AS total_invoice,
                COALESCE(SUM(total), 0) AS total_omzet,
                COALESCE(SUM(dp), 0) AS uang_masuk,
                COALESCE(SUM(CASE WHEN sisa_bayar > 0 THEN sisa_bayar ELSE 0 END), 0) AS total_piutang,
                SUM(CASE WHEN status != "Lunas" THEN 1 ELSE 0 END) AS invoice_belum_lunas
             FROM invoices'
        )->fetch() ?: [
            'total_invoice' => 0,
            'total_omzet' => 0,
            'uang_masuk' => 0,
            'total_piutang' => 0,
            'invoice_belum_lunas' => 0,
        ];

        $recent = $this->pdo->query(
            'SELECT i.*, c.kode_pelanggan
             FROM invoices i
             LEFT JOIN customers c ON c.id = i.customer_id
             ORDER BY i.created_at DESC, i.id DESC
             LIMIT 7'
        )->fetchAll();

        $piutangList = $this->pdo->query(
            "SELECT i.*, c.kode_pelanggan
             FROM invoices i
             LEFT JOIN customers c ON c.id = i.customer_id
             WHERE i.status IN ('Belum Bayar', 'DP')
             ORDER BY i.tanggal ASC, i.id ASC
             LIMIT 7"
        )->fetchAll();

        $monthly = $this->pdo->query(
            "SELECT
                DATE_FORMAT(tanggal, '%Y-%m') AS bulan,
                COALESCE(SUM(total), 0) AS omzet,
                COALESCE(SUM(dp), 0) AS masuk,
                COUNT(*) AS jumlah
             FROM invoices
             WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
             GROUP BY DATE_FORMAT(tanggal, '%Y-%m')
             ORDER BY bulan ASC"
        )->fetchAll();

        return [
            'total_pelanggan' => (int) ($custStats['total_pelanggan'] ?? 0),
            'pelanggan_aktif' => (int) ($custStats['pelanggan_aktif'] ?? 0),
            'total_invoice' => (int) ($invStats['total_invoice'] ?? 0),
            'total_omzet' => (float) ($invStats['total_omzet'] ?? 0),
            'uang_masuk' => (float) ($invStats['uang_masuk'] ?? 0),
            'total_piutang' => (float) ($invStats['total_piutang'] ?? 0),
            'invoice_belum_lunas' => (int) ($invStats['invoice_belum_lunas'] ?? 0),
            'recent_invoices' => $recent,
            'piutang_invoices' => $piutangList,
            'monthly' => $monthly,
        ];
    }

    public function previewNextNoInvoice(string $tanggal): string
    {
        $ts = strtotime($tanggal) ?: time();
        $prefix = 'BP' . date('Ym', $ts);
        $stmt = $this->pdo->prepare('SELECT no_invoice FROM invoices WHERE no_invoice LIKE :prefix ORDER BY no_invoice DESC LIMIT 1');
        $stmt->execute(['prefix' => $prefix . '%']);
        $lastNo = $stmt->fetchColumn();

        $nextSeq = 1;
        if ($lastNo && preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', (string) $lastNo, $m)) {
            $nextSeq = ((int) $m[1]) + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
    }
}

