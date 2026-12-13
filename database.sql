-- Database Schema for Aplikasi Invoice Pembayaran BIKERS PRINTING.
-- Compatible with MySQL 5.7+ / 8.0+ and MariaDB 10.4+ (XAMPP & cPanel)

CREATE DATABASE IF NOT EXISTS `bikers_printing_invoice`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `bikers_printing_invoice`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";

-- --------------------------------------------------------
-- 1. Tabel Users (Admin / Operator)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `invoice_payments`;
DROP TABLE IF EXISTS `invoice_items`;
DROP TABLE IF EXISTS `invoices`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin: username = admin, password = admin123
INSERT INTO `users` (`username`, `nama_lengkap`, `password_hash`) VALUES
('admin', 'Arbiansyah Rizki', '$2y$10$WGhdx.xMiDtlh9XU7ViFIeJVStU8mLln3.abkOK44tjWocNjiJc3a');

-- --------------------------------------------------------
-- 2. Tabel Settings (Data Usaha & Rekening)
-- --------------------------------------------------------
CREATE TABLE `settings` (
  `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `nama_usaha` VARCHAR(120) NOT NULL,
  `no_hp` VARCHAR(30) NOT NULL,
  `alamat` TEXT NOT NULL,
  `nama_bank` VARCHAR(100) NOT NULL,
  `no_rekening` VARCHAR(50) NOT NULL,
  `atas_nama` VARCHAR(120) NOT NULL,
  `jabatan_penanda_tangan` VARCHAR(80) NOT NULL DEFAULT 'Owner',
  `logo_path` VARCHAR(255) DEFAULT NULL,
  `ttd_path` VARCHAR(255) DEFAULT NULL,
  `stempel_path` VARCHAR(255) DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (
  `id`, `nama_usaha`, `no_hp`, `alamat`, `nama_bank`, `no_rekening`,
  `atas_nama`, `jabatan_penanda_tangan`, `logo_path`, `ttd_path`, `stempel_path`
) VALUES (
  1,
  'BIKERS PRINTING.',
  '+62 89604246681',
  'Jl. Plaosan Timur VII5, Blimbing, Kota Malang',
  'Bank Rakyat Indonesia',
  '742001005209539',
  'Arbiansyah Rizki',
  'Owner',
  'public/uploads/logo_bikers_printing.png',
  'public/uploads/ttd_bikers_printing.png',
  'public/uploads/stempel_bikers_printing.png'
);

-- --------------------------------------------------------
-- 3. Tabel Customers (Data Pelanggan)
-- --------------------------------------------------------
CREATE TABLE `customers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_pelanggan` VARCHAR(20) NOT NULL,
  `nama` VARCHAR(150) NOT NULL,
  `alamat` TEXT DEFAULT NULL,
  `no_wa` VARCHAR(25) NOT NULL,
  `email` VARCHAR(120) DEFAULT NULL,
  `catatan` TEXT DEFAULT NULL,
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_customers_kode` (`kode_pelanggan`),
  UNIQUE KEY `uk_customers_wa` (`no_wa`),
  KEY `idx_customers_nama` (`nama`),
  KEY `idx_customers_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. Tabel Invoices
-- --------------------------------------------------------
CREATE TABLE `invoices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_invoice` VARCHAR(30) NOT NULL,
  `customer_id` INT UNSIGNED NOT NULL,
  `pelanggan_nama` VARCHAR(150) NOT NULL,
  `pelanggan_alamat` TEXT DEFAULT NULL,
  `pelanggan_wa` VARCHAR(25) NOT NULL,
  `tanggal` DATE NOT NULL,
  `jenis_transaksi` ENUM('SIPLah', 'WhatsApp Admin') NOT NULL,
  `no_pesanan_siplah` VARCHAR(100) DEFAULT NULL,
  `total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `dp` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `sisa_bayar` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('Belum Bayar', 'DP', 'Lunas') NOT NULL DEFAULT 'Belum Bayar',
  `catatan` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_invoices_no` (`no_invoice`),
  KEY `idx_invoices_customer` (`customer_id`),
  KEY `idx_invoices_tanggal` (`tanggal`),
  KEY `idx_invoices_status` (`status`),
  KEY `idx_invoices_jenis` (`jenis_transaksi`),
  CONSTRAINT `fk_invoices_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_invoices_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. Tabel Invoice Items (Rincian Barang Manual)
-- --------------------------------------------------------
CREATE TABLE `invoice_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id` INT UNSIGNED NOT NULL,
  `urutan` INT UNSIGNED NOT NULL DEFAULT 1,
  `deskripsi` VARCHAR(255) NOT NULL,
  `harga` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `jumlah` DECIMAL(12,2) NOT NULL DEFAULT 1.00,
  `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_items_invoice` (`invoice_id`),
  CONSTRAINT `fk_items_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. Tabel Invoice Payments (Histori Pelunasan / DP)
-- --------------------------------------------------------
CREATE TABLE `invoice_payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id` INT UNSIGNED NOT NULL,
  `tanggal_bayar` DATE NOT NULL,
  `jumlah_bayar` DECIMAL(15,2) NOT NULL,
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_payments_invoice` (`invoice_id`),
  CONSTRAINT `fk_payments_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

