-- Skema Database Asisten Pasar Sleman (Unit 2)
-- Kompatibel dengan MySQL / MariaDB (XAMPP)

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `pasar_sleman_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `pasar_sleman_db`;

-- 1. Tabel Admin / Verifikator (Pengurus Paguyuban & Staf UPTD)
DROP TABLE IF EXISTS `sinkronisasi_log`;
DROP TABLE IF EXISTS `pengingat`;
DROP TABLE IF EXISTS `pesan_log`;
DROP TABLE IF EXISTS `dokumen_faq`;
DROP TABLE IF EXISTS `bukti_bayar`;
DROP TABLE IF EXISTS `tagihan`;
DROP TABLE IF EXISTS `pedagang`;
DROP TABLE IF EXISTS `admin`;

CREATE TABLE `admin` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(120) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `nomor_hp` VARCHAR(20) NOT NULL,
  `peran` ENUM('pengurus', 'UPTD') NOT NULL DEFAULT 'pengurus',
  `wilayah` VARCHAR(120) NOT NULL DEFAULT 'Pasar Sleman Unit 2',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Pedagang
CREATE TABLE `pedagang` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(120) NOT NULL,
  `nomor_hp` VARCHAR(20) NOT NULL COMMENT 'Format E.164, contoh: +6281227004511',
  `telegram_chat_id` VARCHAR(64) NULL DEFAULT NULL,
  `telegram_username` VARCHAR(64) NULL DEFAULT NULL,
  `nomor_lapak` VARCHAR(30) NOT NULL,
  `blok` VARCHAR(30) NOT NULL,
  `komoditas` VARCHAR(80) NULL DEFAULT NULL,
  `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `status_stop_pengingat` TINYINT(1) NOT NULL DEFAULT 0,
  `tanggal_consent` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pedagang_hp_lapak` (`nomor_hp`, `nomor_lapak`),
  UNIQUE KEY `uq_pedagang_lapak` (`nomor_lapak`),
  KEY `idx_pedagang_hp` (`nomor_hp`),
  KEY `idx_pedagang_chat` (`telegram_chat_id`),
  KEY `idx_pedagang_blok` (`blok`),
  KEY `idx_pedagang_aktif` (`status_aktif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Tagihan Iuran Bulanan
CREATE TABLE `tagihan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pedagang_id` INT UNSIGNED NOT NULL,
  `periode` CHAR(7) NOT NULL COMMENT 'Format YYYY-MM, contoh: 2026-11',
  `nominal` INT UNSIGNED NOT NULL,
  `jatuh_tempo` DATE NOT NULL,
  `status` ENUM('belum_bayar', 'menunggu_verifikasi', 'lunas', 'ditolak') NOT NULL DEFAULT 'belum_bayar',
  `metode_bayar` ENUM('transfer', 'tunai') NULL DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tagihan_pedagang_periode` (`pedagang_id`, `periode`),
  KEY `idx_tagihan_periode_status` (`periode`, `status`),
  KEY `idx_tagihan_jatuh_tempo` (`jatuh_tempo`),
  CONSTRAINT `fk_tagihan_pedagang`
    FOREIGN KEY (`pedagang_id`) REFERENCES `pedagang` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Bukti Bayar
CREATE TABLE `bukti_bayar` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_referensi` VARCHAR(20) NOT NULL,
  `tagihan_id` INT UNSIGNED NOT NULL,
  `telegram_file_id` VARCHAR(150) NULL DEFAULT NULL,
  `file_url` VARCHAR(255) NOT NULL,
  `file_hash` CHAR(64) NOT NULL,
  `nominal_terbaca` INT UNSIGNED NULL DEFAULT NULL,
  `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('menunggu', 'disetujui', 'ditolak') NOT NULL DEFAULT 'menunggu',
  `verifikator_id` INT UNSIGNED NULL DEFAULT NULL,
  `catatan` TEXT NULL DEFAULT NULL,
  `verified_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bukti_kode` (`kode_referensi`),
  KEY `idx_bukti_status_uploaded` (`status`, `uploaded_at`),
  KEY `idx_bukti_hash` (`file_hash`),
  KEY `idx_bukti_tagihan` (`tagihan_id`),
  CONSTRAINT `fk_bukti_tagihan`
    FOREIGN KEY (`tagihan_id`) REFERENCES `tagihan` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bukti_verifikator`
    FOREIGN KEY (`verifikator_id`) REFERENCES `admin` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Dokumen FAQ (Basis Pengetahuan Terbatas Publik / Pedagang)
CREATE TABLE `dokumen_faq` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `judul` VARCHAR(180) NOT NULL,
  `kategori` VARCHAR(60) NOT NULL DEFAULT 'Aturan Pasar',
  `sumber` VARCHAR(180) NOT NULL,
  `status_akses` ENUM('publik', 'pedagang') NOT NULL DEFAULT 'publik' COMMENT 'Dokumen rahasia dilarang masuk sistem',
  `versi` VARCHAR(30) NOT NULL DEFAULT 'v1.0',
  `tanggal_berlaku` DATE NOT NULL,
  `kata_kunci` VARCHAR(255) NOT NULL,
  `isi_chunk` TEXT NOT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_faq_akses` (`status_akses`),
  KEY `idx_faq_kategori` (`kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Log Percakapan & Eskalasi Telegram Bot
CREATE TABLE `pesan_log` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `telegram_chat_id` VARCHAR(64) NOT NULL,
  `pedagang_id` INT UNSIGNED NULL DEFAULT NULL,
  `arah` ENUM('masuk', 'keluar') NOT NULL,
  `jenis` ENUM('teks', 'foto', 'callback', 'kontak', 'notifikasi') NOT NULL DEFAULT 'teks',
  `isi_pesan` TEXT NOT NULL,
  `lampiran_url` VARCHAR(255) NULL DEFAULT NULL,
  `sumber_faq` VARCHAR(180) NULL DEFAULT NULL,
  `intent` VARCHAR(60) NULL DEFAULT NULL,
  `status_jawaban` ENUM('terjawab', 'eskalasi', 'selesai') NOT NULL DEFAULT 'terjawab',
  `ditinjau_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `catatan_admin` TEXT NULL DEFAULT NULL,
  `timestamp` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_chat_time` (`telegram_chat_id`, `timestamp`),
  KEY `idx_log_status` (`status_jawaban`, `timestamp`),
  CONSTRAINT `fk_log_pedagang`
    FOREIGN KEY (`pedagang_id`) REFERENCES `pedagang` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_log_admin`
    FOREIGN KEY (`ditinjau_oleh`) REFERENCES `admin` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel Pengingat Tagihan H-3
CREATE TABLE `pengingat` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tagihan_id` INT UNSIGNED NOT NULL,
  `jadwal_kirim` DATE NOT NULL,
  `status_kirim` ENUM('terjadwal', 'terkirim', 'dibatalkan', 'gagal') NOT NULL DEFAULT 'terjadwal',
  `timestamp_kirim` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pengingat_tagihan_jadwal` (`tagihan_id`, `jadwal_kirim`),
  CONSTRAINT `fk_pengingat_tagihan`
    FOREIGN KEY (`tagihan_id`) REFERENCES `tagihan` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel Log Sinkronisasi CSV / Google Sheets
CREATE TABLE `sinkronisasi_log` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NULL DEFAULT NULL,
  `sumber_sync` VARCHAR(80) NOT NULL,
  `periode` CHAR(7) NOT NULL,
  `total_baris` INT UNSIGNED NOT NULL DEFAULT 0,
  `berhasil` INT UNSIGNED NOT NULL DEFAULT 0,
  `gagal` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sync_created` (`created_at`),
  CONSTRAINT `fk_sync_admin`
    FOREIGN KEY (`admin_id`) REFERENCES `admin` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
