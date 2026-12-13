<?php
declare(strict_types=1);

final class UserModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updatePassword(int $id, string $newPassword): bool
    {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $this->pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        return $stmt->execute([
            'hash' => $hash,
            'id' => $id,
        ]);
    }

    public function updateProfile(int $id, string $namaLengkap): bool
    {
        $stmt = $this->pdo->prepare('UPDATE users SET nama_lengkap = :nama WHERE id = :id');
        return $stmt->execute([
            'nama' => $namaLengkap,
            'id' => $id,
        ]);
    }
}

