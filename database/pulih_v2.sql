-- ============================================================================
-- PULIH v2.0 — Database Lengkap (Skema 5 Tabel Inti + Trigger + Data Simulasi)
-- Target DBMS : MySQL 8.0+ / MariaDB 10.4+ (phpMyAdmin XAMPP)
-- Referensi   : PRD_PULIH_v2.0.md Bagian 9
-- Cara Pakai  : Buka phpMyAdmin -> tab Import -> pilih file `pulih_v2.sql` -> Go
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

-- ============================================================================
-- BAGIAN A: STRUKTUR 5 TABEL INTI
-- ============================================================================

-- 1. Tabel `admins`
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

-- 2. Tabel `patients`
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

-- 3. Tabel `patient_accounts`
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

-- 4. Tabel `control_schedules`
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

-- 5. Tabel `email_reminders`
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

-- ============================================================================
-- BAGIAN B: TRIGGER AUTO-CREATE AKUN PASIEN (FR-03 & BR-02) & VIEW BANTU
-- ============================================================================

DELIMITER $$

CREATE TRIGGER `trg_patients_auto_create_account`
AFTER INSERT ON `patients`
FOR EACH ROW
BEGIN
  INSERT IGNORE INTO `patient_accounts` (`id_pasien`, `status`, `dibuat_otomatis_pada`)
  VALUES (NEW.`id`, 'active', COALESCE(NEW.`created_at`, NOW()));
END$$

DELIMITER ;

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

-- ============================================================================
-- BAGIAN C: DATA SIMULASI (SELARAS DENGAN ANTARMUKA HTML/CSS/JS)
-- ============================================================================

-- 1. Seed `admins` (Email Resmi Layanan Kesehatan)
INSERT INTO `admins` (`id`, `google_id`, `nama`, `email`, `avatar`, `created_at`, `updated_at`) VALUES
  (1, 'google-oauth2|10928374651029384756', 'Rina Kartika, A.Md.RMIK', 'rina.kartika@puskesmassukamaju.go.id', 'RK', '2026-08-01 07:30:00', '2026-12-10 07:45:00'),
  (2, 'google-oauth2|10485739201847563920', 'Budi Hartono, S.KM', 'budi.hartono@dinkes-sukamaju.go.id', 'BH', '2026-08-01 07:35:00', '2026-12-09 14:00:00');

-- 2. Seed `patients`
--    Catatan: Trigger `trg_patients_auto_create_account` akan otomatis membuat
--    4 baris akun `active` pada tabel `patient_accounts` saat INSERT ini dijalankan.
INSERT INTO `patients` (`id`, `id_admin`, `nik`, `nama_lengkap`, `tanggal_lahir`, `email`, `no_hp`, `alamat`, `catatan_admin`, `created_at`, `updated_at`) VALUES
  (1, 1, '3276015405580004', 'Siti Aminah', '1958-05-14', 'siti.aminah@gmail.com', '081288901122', 'Jl. Melati Raya No. 14, RT 03/RW 05, Sukamaju', 'Pasien kontrol rutin bulanan PTM. Didampingi putri saat kunjungan.', '2026-09-28 09:05:00', '2026-11-23 08:40:00'),
  (2, 1, '3276012008540002', 'Bambang Suryono', '1954-08-20', 'bambang.suryono54@gmail.com', '081399204455', 'Jl. Cempaka Putih No. 8, RT 01/RW 02, Sukamaju', 'Pasien baru registrasi kontrol awal Desember 2026.', '2026-12-10 08:15:00', '2026-12-10 08:15:00'),
  (3, 1, '3276014311600009', 'Ratna Kusuma', '1960-11-03', 'ratna.kusuma60@yahoo.com', '085677112233', 'Jl. Kenanga Blok B2 No. 5, Sukamaju', 'Menunggu penjadwalan kontrol berikutnya oleh petugas.', '2026-10-12 09:20:00', '2026-11-16 09:10:00'),
  (4, 2, '3276011202520007', 'Hendra Wijaya', '1952-02-12', 'hendra.wijaya52@gmail.com', '081122334455', 'Jl. Anggrek No. 21, Sukamaju', 'Pindah domisili faskes luar kota (akun dinonaktifkan).', '2026-08-05 08:40:00', '2026-10-01 11:00:00');

-- 3. Penyesuaian riwayat login & status akun simulasi pada `patient_accounts`
UPDATE `patient_accounts` SET `terakhir_login_pada` = '2026-12-10 08:30:00' WHERE `id_pasien` = 1;
UPDATE `patient_accounts` SET `terakhir_login_pada` = '2026-11-16 10:00:00' WHERE `id_pasien` = 3;
UPDATE `patient_accounts` SET `status` = 'inactive', `terakhir_login_pada` = '2026-09-05 09:10:00' WHERE `id_pasien` = 4;

-- 4. Seed `control_schedules` (`scheduled` = Jadwal Kontrol, `completed` = Riwayat Kontrol, `cancelled` = Dibatalkan)
INSERT INTO `control_schedules` (`id`, `id_pasien`, `id_admin`, `tanggal_kontrol`, `waktu_kontrol`, `poli_layanan`, `catatan`, `status`, `created_at`, `updated_at`) VALUES
  (101, 1, 1, '2026-12-21', '08:00:00', 'Poli Penyakit Dalam (PTM)', 'Mohon hadir 15 menit lebih awal serta membawa KTP dan kartu atau buku kontrol berobat.', 'scheduled', '2026-11-23 08:45:00', '2026-11-23 08:45:00'),
  (102, 1, 1, '2027-01-18', '08:30:00', 'Poli Lansia & PTM', 'Kontrol rutin lanjutan awal tahun. Bawa kartu berobat seperti biasa.', 'scheduled', '2026-12-01 10:00:00', '2026-12-01 10:00:00'),
  (201, 2, 1, '2026-12-17', '09:00:00', 'Poli Penyakit Dalam (PTM)', 'Kunjungan kontrol lanjutan pertama setelah registrasi awal. Mohon membawa KTP.', 'scheduled', '2026-12-10 08:20:00', '2026-12-10 08:20:00'),
  (103, 1, 1, '2026-11-23', '08:15:00', 'Poli Penyakit Dalam (PTM)', 'Kontrol rutin bulanan selesai dilaksanakan. Jadwal kontrol Desember telah dicatat petugas.', 'completed', '2026-10-26 08:30:00', '2026-11-23 08:40:00'),
  (301, 3, 1, '2026-11-16', '08:30:00', 'Poli Lansia & PTM', 'Kontrol berkala bulan November telah selesai dilaksanakan.', 'completed', '2026-10-12 09:25:00', '2026-11-16 09:05:00'),
  (104, 1, 1, '2026-10-26', '08:00:00', 'Poli Penyakit Dalam (PTM)', 'Kontrol rutin bulanan dan pembaruan jadwal kunjungan berikutnya.', 'completed', '2026-09-28 09:15:00', '2026-10-26 08:25:00'),
  (302, 3, 1, '2026-10-12', '09:15:00', 'Poli Umum — Registrasi Kontrol Awal', 'Registrasi awal pasien PTM oleh petugas administrasi.', 'completed', '2026-10-12 09:20:00', '2026-10-12 09:45:00'),
  (105, 1, 1, '2026-09-28', '09:00:00', 'Poli Umum — Registrasi Kontrol Awal', 'Pencatatan data registrasi awal pasien oleh petugas administrasi dan pembuatan akun pasien otomatis.', 'completed', '2026-09-28 09:05:00', '2026-09-28 09:30:00'),
  (202, 2, 1, '2026-12-14', '10:00:00', 'Poli Umum', 'Jadwal semula disesuaikan ke tanggal 17 Desember 2026 atas permintaan penyesuaian jam layanan.', 'cancelled', '2026-12-10 08:16:00', '2026-12-10 08:19:00');

-- 5. Seed `email_reminders` (`sent` & `failed` untuk menguji FR-06 Kirim Ulang)
INSERT INTO `email_reminders` (`id`, `id_admin`, `id_pasien`, `id_jadwal`, `subjek`, `isi_pesan`, `email_tujuan`, `status_kirim`, `dikirim_pada`, `created_at`) VALUES
  (501, 1, 1, 101,
   'Pengingat Jadwal Kontrol Rutin — Senin, 21 Desember 2026',
   'Yth. Ibu Siti Aminah,\n\nKami mengingatkan jadwal kontrol rutin Anda di UPTD Puskesmas Sukamaju pada:\n- Hari, Tanggal: Senin, 21 Desember 2026\n- Waktu: Pukul 08.00 WIB\n- Layanan: Poli Penyakit Dalam (PTM)\n\nMohon hadir 15 menit lebih awal dengan membawa KTP serta buku kontrol berobat.\n\nSalam sehat,\nAdministrasi UPTD Puskesmas Sukamaju',
   'siti.aminah@gmail.com', 'sent', '2026-12-10 08:45:00', '2026-12-10 08:45:00'),
  (502, 1, 2, 201,
   'Pengingat Jadwal Kontrol — Kamis, 17 Desember 2026',
   'Yth. Bapak Bambang Suryono,\n\nTerima kasih telah melakukan registrasi awal di UPTD Puskesmas Sukamaju. Kami mengingatkan jadwal kontrol lanjutan Anda pada:\n- Hari, Tanggal: Kamis, 17 Desember 2026\n- Waktu: Pukul 09.00 WIB\n- Layanan: Poli Penyakit Dalam (PTM)\n\nMohon membawa KTP dan kartu berobat saat berkunjung.\n\nSalam sehat,\nAdministrasi UPTD Puskesmas Sukamaju',
   'bambang.suryono54@gmail.com', 'failed', '2026-12-10 09:10:00', '2026-12-10 09:10:00'),
  (503, 1, 1, 103,
   'Pengingat Jadwal Kontrol — Senin, 23 November 2026',
   'Yth. Ibu Siti Aminah,\n\nKami mengingatkan jadwal kontrol Anda di Poli Penyakit Dalam (PTM) UPTD Puskesmas Sukamaju pada Senin, 23 November 2026 pukul 08.15 WIB.\n\nSalam sehat,\nAdministrasi UPTD Puskesmas Sukamaju',
   'siti.aminah@gmail.com', 'sent', '2026-11-20 09:00:00', '2026-11-20 09:00:00'),
  (504, 2, 3, 301,
   'Pengingat Jadwal Kontrol — Senin, 16 November 2026',
   'Yth. Ibu Ratna Kusuma,\n\nKami mengingatkan jadwal kontrol berkala Anda di Poli Lansia & PTM UPTD Puskesmas Sukamaju pada Senin, 16 November 2026 pukul 08.30 WIB.\n\nSalam sehat,\nAdministrasi UPTD Puskesmas Sukamaju',
   'ratna.kusuma60@yahoo.com', 'sent', '2026-11-13 10:15:00', '2026-11-13 10:15:00');
