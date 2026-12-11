-- ============================================================================
-- PULIH v2.0 — Skema Database Inti (Struktur Saja / Tanpa Data Simulasi)
-- Target DBMS : MySQL 8.0+ / MariaDB 10.4+ (phpMyAdmin XAMPP)
-- Referensi   : PRD_PULIH_v2.0.md Bagian 9 (5 Tabel Inti)
-- Charset     : utf8mb4 / utf8mb4_unicode_ci (kompatibel XAMPP & MySQL 8)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `pulih_v2`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `pulih_v2`;

SET NAMES utf8mb4;
SET time_zone = '+07:00';
SET FOREIGN_KEY_CHECKS = 0;

DROP VIEW IF EXISTS `v_ringkasan_kpi_reminder`;
DROP VIEW IF EXISTS `v_pasien_aktif`;
DROP TRIGGER IF EXISTS `trg_patients_auto_create_account`;
DROP TABLE IF EXISTS `email_reminders`;
DROP TABLE IF EXISTS `control_schedules`;
DROP TABLE IF EXISTS `patient_accounts`;
DROP TABLE IF EXISTS `patients`;
DROP TABLE IF EXISTS `admins`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Tabel `admins`
--    Menyimpan petugas administrasi faskes yang masuk via Google OAuth
--    (khusus email resmi layanan kesehatan, menolak email umum — BR-01)
-- ----------------------------------------------------------------------------
CREATE TABLE `admins` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `google_id` VARCHAR(191) NOT NULL COMMENT 'ID unik dari Google OAuth (Laravel Socialite)',
  `nama` VARCHAR(150) NOT NULL,
  `email` VARCHAR(191) NOT NULL COMMENT 'Email Google resmi layanan kesehatan (non-umum)',
  `avatar` VARCHAR(255) DEFAULT NULL COMMENT 'URL foto profil Google atau inisial',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admins_google_id` (`google_id`),
  UNIQUE KEY `uk_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabel `patients`
--    Menyimpan data registrasi awal pasien PTM yang dicatat Admin (FR-02)
-- ----------------------------------------------------------------------------
CREATE TABLE `patients` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_admin` BIGINT UNSIGNED NOT NULL COMMENT 'Admin yang mencatat registrasi awal pasien',
  `nik` CHAR(16) NOT NULL COMMENT 'Nomor Induk Kependudukan 16 digit (unik)',
  `nama_lengkap` VARCHAR(150) NOT NULL,
  `tanggal_lahir` DATE NOT NULL,
  `email` VARCHAR(191) NOT NULL COMMENT 'Alamat email tunggal penerima reminder (BR-04)',
  `no_hp` VARCHAR(25) NOT NULL,
  `alamat` TEXT NOT NULL,
  `catatan_admin` TEXT DEFAULT NULL COMMENT 'Catatan administratif loket (bukan diagnosis sensitif)',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_patients_nik` (`nik`),
  UNIQUE KEY `uk_patients_email` (`email`),
  KEY `idx_patients_login_lookup` (`nama_lengkap`, `tanggal_lahir`),
  KEY `idx_patients_admin` (`id_admin`),
  CONSTRAINT `fk_patients_admin`
    FOREIGN KEY (`id_admin`) REFERENCES `admins` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabel `patient_accounts`
--    Akun pasien dibuat OTOMATIS berstatus `active` saat registrasi (FR-03, BR-02)
-- ----------------------------------------------------------------------------
CREATE TABLE `patient_accounts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pasien` BIGINT UNSIGNED NOT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `dibuat_otomatis_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `terakhir_login_pada` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_patient_accounts_pasien` (`id_pasien`),
  KEY `idx_patient_accounts_status` (`status`),
  CONSTRAINT `fk_patient_accounts_pasien`
    FOREIGN KEY (`id_pasien`) REFERENCES `patients` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabel `control_schedules`
--    Menyimpan jadwal kontrol (`scheduled`) & riwayat kontrol (`completed`)
-- ----------------------------------------------------------------------------
CREATE TABLE `control_schedules` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pasien` BIGINT UNSIGNED NOT NULL,
  `id_admin` BIGINT UNSIGNED NOT NULL,
  `tanggal_kontrol` DATE NOT NULL,
  `waktu_kontrol` TIME NOT NULL,
  `poli_layanan` VARCHAR(120) NOT NULL,
  `catatan` TEXT DEFAULT NULL COMMENT 'Catatan ringkas kontrol (tanpa data medis sensitif)',
  `status` ENUM('scheduled', 'completed', 'cancelled') NOT NULL DEFAULT 'scheduled',
  `konfirmasi_pasien` ENUM('belum_konfirmasi', 'hadir', 'tidak_hadir') NOT NULL DEFAULT 'belum_konfirmasi',
  `alasan_tidak_hadir` VARCHAR(255) DEFAULT NULL,
  `dikonfirmasi_pada` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_schedules_pasien_status_tgl` (`id_pasien`, `status`, `tanggal_kontrol`),
  KEY `idx_schedules_admin` (`id_admin`),
  CONSTRAINT `fk_schedules_pasien`
    FOREIGN KEY (`id_pasien`) REFERENCES `patients` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_schedules_admin`
    FOREIGN KEY (`id_admin`) REFERENCES `admins` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabel `email_reminders`
--    Mencatat setiap pengingat yang dikirim Admin ke email pasien (FR-05, FR-06, BR-07)
-- ----------------------------------------------------------------------------
CREATE TABLE `email_reminders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_admin` BIGINT UNSIGNED NOT NULL,
  `id_pasien` BIGINT UNSIGNED NOT NULL,
  `id_jadwal` BIGINT UNSIGNED DEFAULT NULL COMMENT 'Opsional: tautan ke jadwal kontrol tertentu',
  `subjek` VARCHAR(200) NOT NULL,
  `isi_pesan` TEXT NOT NULL COMMENT 'Pesan sopan & singkat tanpa diagnosis/hasil lab (BR-06)',
  `email_tujuan` VARCHAR(191) NOT NULL,
  `status_kirim` ENUM('queued', 'sent', 'failed') NOT NULL DEFAULT 'queued',
  `dikirim_pada` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reminders_status_waktu` (`status_kirim`, `dikirim_pada`),
  KEY `idx_reminders_pasien` (`id_pasien`),
  KEY `idx_reminders_admin` (`id_admin`),
  KEY `idx_reminders_jadwal` (`id_jadwal`),
  CONSTRAINT `fk_reminders_admin`
    FOREIGN KEY (`id_admin`) REFERENCES `admins` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_reminders_pasien`
    FOREIGN KEY (`id_pasien`) REFERENCES `patients` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_reminders_jadwal`
    FOREIGN KEY (`id_jadwal`) REFERENCES `control_schedules` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Trigger Otomatis FR-03 & BR-02:
-- Begitu Admin menyimpan baris baru di `patients`, akun pasien di
-- `patient_accounts` langsung dibuat otomatis berstatus `active`.
-- ----------------------------------------------------------------------------
DELIMITER $$

CREATE TRIGGER `trg_patients_auto_create_account`
AFTER INSERT ON `patients`
FOR EACH ROW
BEGIN
  INSERT IGNORE INTO `patient_accounts` (`id_pasien`, `status`, `dibuat_otomatis_pada`)
  VALUES (NEW.`id`, 'active', COALESCE(NEW.`created_at`, NOW()));
END$$

DELIMITER ;

-- ----------------------------------------------------------------------------
-- View Bantu Operasional (Read-Only)
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW `v_pasien_aktif` AS
SELECT
  p.`id` AS `id_pasien`,
  p.`nik`,
  p.`nama_lengkap`,
  p.`tanggal_lahir`,
  p.`email`,
  p.`no_hp`,
  p.`alamat`,
  pa.`status` AS `status_akun`,
  pa.`dibuat_otomatis_pada`,
  pa.`terakhir_login_pada`
FROM `patients` p
INNER JOIN `patient_accounts` pa ON pa.`id_pasien` = p.`id`
WHERE pa.`status` = 'active';

CREATE OR REPLACE VIEW `v_ringkasan_kpi_reminder` AS
SELECT
  COUNT(*) AS `total_reminder`,
  SUM(CASE WHEN `status_kirim` = 'sent' THEN 1 ELSE 0 END) AS `total_terkirim`,
  SUM(CASE WHEN `status_kirim` = 'failed' THEN 1 ELSE 0 END) AS `total_gagal`,
  SUM(CASE WHEN `status_kirim` = 'queued' THEN 1 ELSE 0 END) AS `total_antrean`,
  ROUND(
    IF(COUNT(*) = 0, 100, (SUM(CASE WHEN `status_kirim` = 'sent' THEN 1 ELSE 0 END) / COUNT(*)) * 100),
    2
  ) AS `persentase_keberhasilan`
FROM `email_reminders`;
