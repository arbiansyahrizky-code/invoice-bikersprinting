<?php
declare(strict_types=1);

final class CustomerModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function generateNextCode(bool $forUpdate = false): string
    {
        $sql = 'SELECT kode_pelanggan FROM customers ORDER BY id DESC LIMIT 1';
        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $this->pdo->query($sql);
        $last = $stmt->fetchColumn();

        $nextNumber = 1;
        if ($last && preg_match('/PLG-(\d+)/i', (string) $last, $m)) {
            $nextNumber = ((int) $m[1]) + 1;
        } else {
            $maxStmt = $this->pdo->query('SELECT MAX(id) FROM customers');
            $maxId = (int) $maxStmt->fetchColumn();
            if ($maxId > 0) {
                $nextNumber = $maxId + 1;
            }
        }

        return sprintf('PLG-%03d', $nextNumber);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM customers WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByWa(string $noWa, ?int $excludeId = null): ?array
    {
        $sql = 'SELECT * FROM customers WHERE no_wa = :no_wa';
        $params = ['no_wa' => $noWa];
        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $excludeId;
        }
        $sql .= ' LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function hasInvoices(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM invoices WHERE customer_id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetchColumn();
    }

    public function getSummary(int $id): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                COUNT(*) AS invoice_count,
                COALESCE(SUM(total), 0) AS total_transaksi,
                COALESCE(SUM(dp), 0) AS total_dibayar,
                COALESCE(SUM(CASE WHEN sisa_bayar > 0 THEN sisa_bayar ELSE 0 END), 0) AS sisa_piutang
             FROM invoices
             WHERE customer_id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: [
            'invoice_count' => 0,
            'total_transaksi' => 0,
            'total_dibayar' => 0,
            'sisa_piutang' => 0,
        ];
    }

    public function paginate(string $search = '', string $status = '', int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(c.kode_pelanggan LIKE :q1 OR c.nama LIKE :q2 OR c.no_wa LIKE :q3 OR c.alamat LIKE :q4)';
            $like = '%' . $search . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
        }

        if (in_array($status, ['aktif', 'nonaktif'], true)) {
            $where[] = 'c.status = :status';
            $params['status'] = $status;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM customers c $whereSql");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT
                    c.*,
                    COUNT(i.id) AS invoice_count,
                    COALESCE(SUM(i.total), 0) AS total_transaksi,
                    COALESCE(SUM(CASE WHEN i.sisa_bayar > 0 THEN i.sisa_bayar ELSE 0 END), 0) AS sisa_piutang
                FROM customers c
                LEFT JOIN invoices i ON i.customer_id = c.id
                $whereSql
                GROUP BY c.id
                ORDER BY c.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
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
        ];
    }

    public function searchActive(string $query = '', int $limit = 50): array
    {
        $sql = "SELECT id, kode_pelanggan, nama, alamat, no_wa
                FROM customers
                WHERE status = 'aktif'";
        $params = [];
        if ($query !== '') {
            $sql .= ' AND (kode_pelanggan LIKE :q1 OR nama LIKE :q2 OR no_wa LIKE :q3)';
            $like = '%' . $query . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        $sql .= ' ORDER BY nama ASC LIMIT :limit';

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $this->pdo->beginTransaction();
        try {
            $kode = $this->generateNextCode(true);
            $stmt = $this->pdo->prepare(
                'INSERT INTO customers (kode_pelanggan, nama, alamat, no_wa, email, catatan, status)
                 VALUES (:kode, :nama, :alamat, :no_wa, :email, :catatan, :status)'
            );
            $stmt->execute([
                'kode' => $kode,
                'nama' => $data['nama'],
                'alamat' => $data['alamat'] !== '' ? $data['alamat'] : null,
                'no_wa' => $data['no_wa'],
                'email' => $data['email'] !== '' ? $data['email'] : null,
                'catatan' => $data['catatan'] !== '' ? $data['catatan'] : null,
                'status' => $data['status'] ?? 'aktif',
            ]);
            $id = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();
            return $id;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE customers SET
                nama = :nama,
                alamat = :alamat,
                no_wa = :no_wa,
                email = :email,
                catatan = :catatan,
                status = :status
             WHERE id = :id'
        );
        return $stmt->execute([
            'nama' => $data['nama'],
            'alamat' => $data['alamat'] !== '' ? $data['alamat'] : null,
            'no_wa' => $data['no_wa'],
            'email' => $data['email'] !== '' ? $data['email'] : null,
            'catatan' => $data['catatan'] !== '' ? $data['catatan'] : null,
            'status' => $data['status'],
            'id' => $id,
        ]);
    }

    public function setStatus(int $id, string $status): bool
    {
        $stmt = $this->pdo->prepare('UPDATE customers SET status = :status WHERE id = :id');
        return $stmt->execute([
            'status' => $status,
            'id' => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        if ($this->hasInvoices($id)) {
            return false;
        }
        $stmt = $this->pdo->prepare('DELETE FROM customers WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function allForExport(): array
    {
        $sql = 'SELECT
                    c.kode_pelanggan,
                    c.nama,
                    c.alamat,
                    c.no_wa,
                    c.email,
                    c.catatan,
                    c.status,
                    c.created_at,
                    COUNT(i.id) AS total_invoice,
                    COALESCE(SUM(i.total), 0) AS total_transaksi,
                    COALESCE(SUM(CASE WHEN i.sisa_bayar > 0 THEN i.sisa_bayar ELSE 0 END), 0) AS sisa_piutang
                FROM customers c
                LEFT JOIN invoices i ON i.customer_id = c.id
                GROUP BY c.id
                ORDER BY c.id ASC';
        return $this->pdo->query($sql)->fetchAll();
    }
}

