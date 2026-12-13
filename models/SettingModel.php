<?php
declare(strict_types=1);

final class SettingModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function get(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM settings WHERE id = 1 LIMIT 1');
        $row = $stmt->fetch();
        if ($row) {
            return $row;
        }

        return [
            'id' => 1,
            'nama_usaha' => 'BIKERS PRINTING.',
            'no_hp' => '+62 89604246681',
            'alamat' => 'Jl. Plaosan Timur VII5, Blimbing, Kota Malang',
            'nama_bank' => 'Bank Rakyat Indonesia',
            'no_rekening' => '742001005209539',
            'atas_nama' => 'Arbiansyah Rizki',
            'jabatan_penanda_tangan' => 'Owner',
            'logo_path' => null,
            'ttd_path' => null,
            'stempel_path' => null,
        ];
    }

    public function update(array $data): bool
    {
        $sql = 'UPDATE settings SET
                    nama_usaha = :nama_usaha,
                    no_hp = :no_hp,
                    alamat = :alamat,
                    nama_bank = :nama_bank,
                    no_rekening = :no_rekening,
                    atas_nama = :atas_nama,
                    jabatan_penanda_tangan = :jabatan_penanda_tangan,
                    logo_path = :logo_path,
                    ttd_path = :ttd_path,
                    stempel_path = :stempel_path
                WHERE id = 1';

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'nama_usaha' => $data['nama_usaha'],
            'no_hp' => $data['no_hp'],
            'alamat' => $data['alamat'],
            'nama_bank' => $data['nama_bank'],
            'no_rekening' => $data['no_rekening'],
            'atas_nama' => $data['atas_nama'],
            'jabatan_penanda_tangan' => $data['jabatan_penanda_tangan'],
            'logo_path' => $data['logo_path'],
            'ttd_path' => $data['ttd_path'],
            'stempel_path' => $data['stempel_path'],
        ]);
    }
}

