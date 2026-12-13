<?php
declare(strict_types=1);

/**
 * Validasi dan penyimpanan file gambar unggahan (logo, tanda tangan, stempel).
 */
final class Uploader
{
    /**
     * Mengunggah gambar dengan validasi MIME asli (finfo), ukuran, dan dimensi gambar.
     * Mengembalikan path relatif terhadap root proyek (mis. public/uploads/logo_xxx.png).
     *
     * @throws RuntimeException jika file tidak valid atau gagal disimpan.
     */
    public static function uploadImage(array $file, string $prefix, ?string $oldRelativePath = null): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Gagal mengunggah file (kode error: ' . (int) ($file['error'] ?? -1) . ').');
        }

        $maxSize = (int) Helpers::config('max_upload_size', 2 * 1024 * 1024);
        if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxSize) {
            throw new RuntimeException('Ukuran gambar maksimal 2 MB.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Sumber unggahan tidak sah.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        $allowed = (array) Helpers::config('allowed_image_mimes', []);
        if (!isset($allowed[$mime])) {
            throw new RuntimeException('Format gambar harus PNG, JPG, atau WEBP.');
        }

        $imgInfo = @getimagesize($tmpPath);
        if ($imgInfo === false) {
            throw new RuntimeException('File bukan gambar yang valid.');
        }

        $uploadDir = rtrim((string) Helpers::config('upload_dir'), '/\\');
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('Folder upload tidak dapat dibuat.');
        }

        $ext = $allowed[$mime];
        $filename = sprintf('%s_%s.%s', preg_replace('/[^a-z0-9_-]/i', '', $prefix), bin2hex(random_bytes(8)), $ext);
        $destPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            throw new RuntimeException('Gagal memindahkan file ke folder uploads.');
        }

        if ($oldRelativePath !== null && $oldRelativePath !== '') {
            self::deleteFile($oldRelativePath);
        }

        $uploadUrl = trim((string) Helpers::config('upload_url', 'public/uploads'), '/');
        return $uploadUrl . '/' . $filename;
    }

    public static function deleteFile(?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '') {
            return;
        }
        $clean = str_replace(['..', '\\'], ['', '/'], ltrim($relativePath, '/'));
        if (!str_starts_with($clean, 'public/uploads/')) {
            return;
        }
        $fullPath = __DIR__ . '/../' . $clean;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}

