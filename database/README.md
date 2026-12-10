# Database PULIH v2.0 (MySQL / phpMyAdmin XAMPP)

Folder ini berisi skema database MySQL resmi **PULIH v2.0** sesuai [PRD_PULIH_v2.0.md](../PRD_PULIH_v2.0.md) Bagian 9 (5 tabel inti), dirancang kompatibel dengan **MariaDB 10.4+ (XAMPP)** maupun **MySQL 8.0+**.

## Daftar File

- **[pulih_v2.sql](pulih_v2.sql)** — Skema lengkap (5 tabel inti + *trigger* auto-create akun + 2 *view*) **beserta data simulasi** yang selaras dengan antarmuka HTML/CSS/JS. Cocok untuk demo, pengembangan, dan pengujian QA.
- **[schema_only.sql](schema_only.sql)** — Struktur database bersih **tanpa data simulasi** untuk lingkungan kosong/produksi.

---

## Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    admins ||--o{ patients : "mencatat registrasi awal"
    admins ||--o{ control_schedules : "mengelola jadwal"
    admins ||--o{ email_reminders : "mengirim reminder"
    patients ||--|| patient_accounts : "memiliki akun otomatis"
    patients ||--o{ control_schedules : "memiliki jadwal & riwayat"
    patients ||--o{ email_reminders : "menerima email"
    control_schedules |o--o{ email_reminders : "dikaitkan opsional"

    admins {
        BIGINT id PK
        VARCHAR google_id UK
        VARCHAR nama
        VARCHAR email UK
        VARCHAR avatar
        DATETIME created_at
        DATETIME updated_at
    }

    patients {
        BIGINT id PK
        BIGINT id_admin FK
        CHAR nik UK
        VARCHAR nama_lengkap
        DATE tanggal_lahir
        VARCHAR email UK
        VARCHAR no_hp
        TEXT alamat
        TEXT catatan_admin
        DATETIME created_at
        DATETIME updated_at
    }

    patient_accounts {
        BIGINT id PK
        BIGINT id_pasien FK, UK
        ENUM status "active | inactive"
        DATETIME dibuat_otomatis_pada
        DATETIME terakhir_login_pada
    }

    control_schedules {
        BIGINT id PK
        BIGINT id_pasien FK
        BIGINT id_admin FK
        DATE tanggal_kontrol
        TIME waktu_kontrol
        VARCHAR poli_layanan
        TEXT catatan
        ENUM status "scheduled | completed | cancelled"
        DATETIME created_at
        DATETIME updated_at
    }

    email_reminders {
        BIGINT id PK
        BIGINT id_admin FK
        BIGINT id_pasien FK
        BIGINT id_jadwal FK "nullable"
        VARCHAR subjek
        TEXT isi_pesan
        VARCHAR email_tujuan
        ENUM status_kirim "queued | sent | failed"
        DATETIME dikirim_pada
        DATETIME created_at
    }
```

---

## Cara Import ke phpMyAdmin (XAMPP)

1. Jalankan **Apache** dan **MySQL** di **XAMPP**.
2. Buka browser ke `http://localhost/phpmyadmin`.
3. Klik tab **Import** pada menu bagian atas (tidak perlu membuat database dulu karena `pulih_v2.sql` sudah menyertakan `CREATE DATABASE IF NOT EXISTS pulih_v2`).
4. Klik **Choose File**, pilih file `database/pulih_v2.sql` (atau `database/schema_only.sql` untuk database kosong).
5. Klik tombol **Import / Go** di bagian bawah.
6. Database **`pulih_v2`** akan muncul di panel kiri phpMyAdmin lengkap dengan 5 tabel inti, *trigger* `trg_patients_auto_create_account`, dan *view* bantu (`v_pasien_aktif`, `v_ringkasan_kpi_reminder`).

### Alternatif Import via Terminal (macOS XAMPP)

```bash
/Applications/XAMPP/xamppfiles/bin/mysql -u root < database/pulih_v2.sql
```

*(Tambahkan `-p` jika user `root` MySQL Anda menggunakan kata sandi.)*

---

## Fitur Otomatis & Contoh Kueri Uji (Tab SQL phpMyAdmin)

### 1. Uji Auto-Create Akun Pasien (`FR-03` & `BR-02`)
Saat Admin menambahkan pasien baru ke tabel `patients`, *trigger* `trg_patients_auto_create_account` otomatis membuat baris di `patient_accounts` dengan status `active`:

```sql
INSERT INTO patients (id_admin, nik, nama_lengkap, tanggal_lahir, email, no_hp, alamat, catatan_admin)
VALUES (1, '3276011003550088', 'Ahmad Dahlan', '1955-03-10', 'ahmad.dahlan55@gmail.com', '081277889900', 'Jl. Merpati No. 10, Sukamaju', 'Kontrol awal PTM');

-- Cek hasilnya: akun otomatis aktif!
SELECT * FROM v_pasien_aktif WHERE nik = '3276011003550088';
```

### 2. Kueri Login Pasien (`FR-07`, `US-05`, `BR-03`)

```sql
SELECT p.id, p.nama_lengkap, p.tanggal_lahir, p.email, pa.status
FROM patients p
INNER JOIN patient_accounts pa ON pa.id_pasien = p.id
WHERE LOWER(TRIM(p.nama_lengkap)) = LOWER(TRIM('Siti Aminah'))
  AND p.tanggal_lahir = '1958-05-14'
  AND pa.status = 'active'
LIMIT 1;
```

### 3. Kueri Jadwal Mendatang & Riwayat Kontrol Pasien (`FR-08` & `FR-09`)

```sql
-- Jadwal Kontrol Mendatang (scheduled)
SELECT tanggal_kontrol, waktu_kontrol, poli_layanan, catatan
FROM control_schedules
WHERE id_pasien = 1 AND status = 'scheduled'
ORDER BY tanggal_kontrol ASC, waktu_kontrol ASC;

-- Riwayat Kontrol Sebelumnya (completed)
SELECT tanggal_kontrol, waktu_kontrol, poli_layanan, catatan
FROM control_schedules
WHERE id_pasien = 1 AND status = 'completed'
ORDER BY tanggal_kontrol DESC, waktu_kontrol DESC;
```

### 4. Kueri Hitung KPI-01 Keberhasilan Email Reminder

```sql
SELECT * FROM v_ringkasan_kpi_reminder;
```

### 5. Kueri Konfigurasi `.env` Laravel (untuk Tahap Integrasi Backend)

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pulih_v2
DB_USERNAME=root
DB_PASSWORD=
```
