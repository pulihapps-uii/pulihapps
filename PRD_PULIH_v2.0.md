# Product Requirements Document (PRD)

# PULIH (v2.0 — Revisi Administrasi, Email Reminder, Jadwal & Riwayat Kontrol)

**Aplikasi Web Pengingat Email, Jadwal, dan Riwayat Kontrol Pasien PTM**

| Informasi          | Detail                                                                                                                               |
| ------------------ | ------------------------------------------------------------------------------------------------------------------------------------ |
| Nama aplikasi      | **PULIH**                                                                                                                            |
| Jenis produk       | Aplikasi web remainder pasien PTM        |
| Versi dokumen      | **2.0 (Revisi)** — Pembaruan alur registrasi oleh administrasi, login pasien sederhana, email reminder, serta jadwal & riwayat kontrol |
| Tanggal dokumen    | 10 Desember 2026                                                                                                                     |
| Status             | Revisi aktif untuk pengerjaan tugas Desember 2026                                                                                    |
| Tim                | Tim affh iyh                                                                                                                         |
| Project Manager    | Didar Muktafa Billah                                                                                                                 |
| Stack              | HTML, CSS, JavaScript, Bootstrap, Vite, Laravel (PHP), MySQL (phpMyAdmin / XAMPP)                                                    |
| Dokumen sebelumnya | [PRD_PULIH_v1.2.md](file:///Users/didarmuktafabillah/Documents/EXPOsmt3/PULIH/PRD_PULIH_v1.2.md) (v1.4)                              |

> **Catatan Revisi v2.0 (10 Desember 2026):** Alur aplikasi diperbarui agar sesuai kebutuhan operasional layanan kesehatan yang praktis dan ramah lansia:
> 1. **Pembuatan akun pasien dilakukan oleh Administrasi (Admin)** pada saat **registrasi awal / kontrol awal** (mencatat Nama Lengkap, Tanggal Lahir, NIK, Email, dan data administrasi lainnya). Begitu data disimpan di web, **akun pasien terbuat secara otomatis**.
> 2. **Login Admin** menggunakan **Akun Google (Google OAuth / Sign in with Google)**, namun **dibatasi hanya untuk email resmi layanan kesehatan** (tidak menerima email umum seperti `@gmail.com`).
> 3. **Login Pasien** sangat sederhana: **hanya menggunakan Nama Lengkap dan Tanggal Lahir**.
> 4. **Pasien** menggunakan web untuk **melihat Jadwal Kontrol** dan **melihat Riwayat Kontrol**, sedangkan **pengingat (reminder) hanya diterima melalui Email**.
> 5. **Admin** mengisi isi reminder di aplikasi web, lalu sistem mengirimkannya langsung ke **email pasien**.
> 6. **Tech Stack** menggunakan **HTML, CSS, JavaScript, Bootstrap, Vite, Laravel (PHP)** dengan database **MySQL via phpMyAdmin (XAMPP)**.

---

## 1. Ringkasan Produk

**PULIH v2.0** adalah aplikasi web yang membantu petugas administrasi fasilitas kesehatan dalam mencatat data registrasi awal pasien Penyakit Tidak Menular (PTM), mengelola jadwal serta riwayat kontrol, dan mengirimkan **pengingat (reminder) langsung ke email pasien**.

Alurnya dirancang praktis bagi petugas administrasi dan sangat mudah digunakan oleh pasien (khususnya lansia):
- **Admin (Petugas Administrasi)** login menggunakan **Akun Google khusus email resmi layanan kesehatan** (bukan email umum), mencatat data pasien pada saat registrasi/kontrol awal (Nama Lengkap, Tanggal Lahir, NIK, Email, No. HP, Alamat, dan data pendukung lain), lalu sistem **secara otomatis membuat akun pasien**.
- **Admin** mencatat jadwal kontrol berikutnya serta riwayat kontrol pasien, kemudian menuliskan isi **reminder** di aplikasi web untuk **dikirim langsung ke email pasien**.
- **Pasien** cukup **menerima reminder melalui email**, serta dapat **login ke web hanya menggunakan Nama Lengkap dan Tanggal Lahir** untuk melihat **jadwal kontrol** dan **riwayat kontrol** miliknya dengan tampilan besar, jelas, dan ramah lansia.

### 1.1 Masalah yang Diselesaikan

1. **Pasien pelupa melewatkan jadwal kontrol:** Pasien (terutama lansia) sering lupa kapan harus datang kontrol kembali karena tidak ada pengingat langsung yang masuk ke email mereka dan tidak punya akses mudah untuk mengecek jadwal/riwayat kontrol.
2. **Hambatan login yang rumit bagi lansia:** Pasien kesulitan mengingat username dan kata sandi yang kompleks, sehingga login cukup menggunakan Nama Lengkap dan Tanggal Lahir.
3. **Pencatatan data pasien & pengiriman reminder manual belum terintegrasi:** Petugas administrasi membutuhkan satu aplikasi untuk mencatat data registrasi awal pasien sekaligus otomatis membuatkan akun pasien, mengelola jadwal/riwayat kontrol, dan mengirim reminder ke email secara tercatat.

### 1.2 Tujuan Produk

1. Menyediakan alur registrasi awal oleh Administrasi yang langsung membuat akun pasien secara otomatis tanpa pasien perlu mendaftar mandiri.
2. Menyediakan pengiriman reminder dari aplikasi web langsung ke **email pasien** dengan pencatatan status pengiriman yang jelas.
3. Memudahkan pasien melihat **jadwal kontrol** dan **riwayat kontrol** melalui web dengan login sederhana (Nama Lengkap + Tanggal Lahir).
4. Menyelesaikan pengembangan dan pengujian tepat waktu pada **Desember 2026** menggunakan stack Laravel + Bootstrap + Vite + MySQL (phpMyAdmin/XAMPP).

### 1.3 Indikator Keberhasilan (KPI)

| ID     | KPI                               | Target     | Cara ukur                                                                                   |
| ------ | --------------------------------- | ---------- | ------------------------------------------------------------------------------------------- |
| KPI-01 | Reminder email berhasil terkirim  | ≥95%       | `reminder berstatus sent / total reminder yang dikirim × 100%`                              |
| KPI-02 | Efisiensi registrasi & kirim info | ≤2 menit   | Waktu Admin dari input data pasien awal (akun otomatis terbuat) hingga mengirim email reminder |
| KPI-03 | Kemudahan akses di sisi pasien    | 100% mudah | Pasien dapat login hanya dengan Nama Lengkap & Tanggal Lahir lalu langsung melihat jadwal & riwayat kontrol |

---

## 2. Pemangku Kepentingan

| Peran                   | Nama / pihak              | Tanggung jawab                                                                                 |
| ----------------------- | ------------------------- | ---------------------------------------------------------------------------------------------- |
| Project Manager (PM)    | Didar Muktafa Billah      | Perencanaan, koordinasi, pengendalian ruang lingkup.                                           |
| System Analyst (SA)     | Keysha Indira Satya Putri | Analisis kebutuhan administrasi, alur pasien/admin, dokumentasi PRD & ERD.                     |
| Backend Developer (BE)  | Farel Putra Ragil Wiyono  | Laravel (PHP), Google OAuth (Laravel Socialite), pembuatan akun otomatis, email reminder, MySQL (phpMyAdmin / XAMPP). |
| Frontend Developer (FE) | Didar Muktafa Billah      | HTML, CSS, JavaScript, Bootstrap, Vite, UI ramah lansia untuk jadwal & riwayat kontrol.        |
| Quality Assurance (QA)  | Rizka Nabila Nuraini      | Skenario uji registrasi awal, login admin/pasien, jadwal & riwayat kontrol, dan email reminder. |
| Pengguna akhir          | Admin & Pasien PTM        | Mengelola data, jadwal, riwayat, & kirim reminder email (Admin); cek jadwal, riwayat, & terima email (Pasien). |

---

## 3. Ruang Lingkup

### 3.1 In Scope (Versi 2.0 — Revisi)

- **Login Admin (Google OAuth — Email Layanan Kesehatan):** Admin masuk ke panel administrasi menggunakan **Akun Google (Sign in with Google)** yang dibatasi khusus untuk **email resmi layanan kesehatan** (email umum/pribadi seperti `@gmail.com` ditolak).
- **Registrasi Awal Pasien oleh Administrasi (Auto-Create Akun):** Pada saat kontrol awal, Admin mencatat data pasien lengkap (Nama Lengkap, Tanggal Lahir, NIK, Email, No. HP, Alamat, dan data administrasi lainnya). Saat data disimpan ke web, **akun pasien dibuat secara otomatis** (`active`).
- **Kelola Jadwal & Riwayat Kontrol oleh Admin:** Admin menambahkan jadwal kontrol pasien yang akan datang serta mencatat/memperbarui riwayat kontrol yang telah selesai.
- **Kirim Reminder dari Web ke Email Pasien:** Admin menulis subjek dan isi reminder pada aplikasi web lalu mengirimkannya langsung ke **email pasien**, lengkap dengan riwayat status pengiriman (`sent` / `failed`) dan tombol **kirim ulang**.
- **Login Pasien (Nama Lengkap & Tanggal Lahir):** Pasien login ke web **hanya menggunakan Nama Lengkap dan Tanggal Lahir** tanpa password/PIN.
- **Lihat Jadwal & Riwayat Kontrol di Web (Pasien):** Setelah login, pasien dapat melihat **Jadwal Kontrol** mendatang dan **Riwayat Kontrol** sebelumnya dengan tampilan ramah lansia (*read-only*).
- **Penerimaan Reminder Khusus via Email (Pasien):** Pasien menerima pesan pengingat dari Admin **hanya melalui email** (tidak ada kanal Telegram atau kotak masuk notifikasi terpisah di dalam web).

### 3.2 Out of Scope (Tidak Dikerjakan di v2.0)

Seluruh fitur berikut **tidak dikerjakan** pada versi 2.0 demi efisiensi waktu Desember 2026:
- ❌ **Pendaftaran / registrasi mandiri oleh pasien** (seluruh registrasi dilakukan melalui petugas administrasi).
- ❌ **Pengiriman reminder via Telegram, WhatsApp, SMS, atau inbox notifikasi di dalam web** (reminder pasien 100% melalui email).
- ❌ **Booking jadwal kontrol mandiri** oleh pasien, pembatalan booking mandiri, dan manajemen slot kapasitas dokter.
- ❌ **Nomor antrean** dan estimasi jam kedatangan.
- ❌ **Peran Dokter**, input hasil pemeriksaan klinis mendalam (lab kolesterol/gula darah rinci), keputusan medis (`kontrol` / `rujuk`), dan **surat rujukan BPJS**.
- ❌ Pemisahan jalur BPJS / non-BPJS.
- ❌ Pembayaran, telekonsultasi, laporan analitik kompleks, dan integrasi sistem faskes eksternal.

---

## 4. Peran dan Hak Akses

Hanya terdapat **2 peran** dalam sistem:

| Aktivitas                                                             | Pasien | Admin |
| --------------------------------------------------------------------- | :----: | :---: |
| Login menggunakan Akun Google (khusus email resmi layanan kesehatan)  |   —    |   ✓   |
| Mencatat data registrasi awal pasien (akun pasien terbuat otomatis)   |   —    |   ✓   |
| Melihat dan mencari daftar data pasien                                |   —    |   ✓   |
| Menambah & memperbarui jadwal kontrol serta riwayat kontrol pasien    |   —    |   ✓   |
| Menulis isi reminder di web dan mengirimkannya ke email pasien        |   —    |   ✓   |
| Melihat status pengiriman reminder email (`sent`/`failed`) & kirim ulang |   —    |   ✓   |
| Login ke web hanya menggunakan Nama Lengkap dan Tanggal Lahir         |   ✓    |   —   |
| Melihat jadwal kontrol miliknya di web                                |   ✓    |   —   |
| Melihat riwayat kontrol miliknya di web                               |   ✓    |   —   |
| Menerima reminder pengingat melalui Email                             |   ✓    |   —   |

---

## 5. Alur Bisnis End-to-End

Alur sistem terdiri dari 5 langkah utama:

1. **Login Admin:** Petugas administrasi login ke aplikasi menggunakan **Akun Google (Sign in with Google)** dengan **email resmi layanan kesehatan** (akun Google berdomain email umum ditolak).
2. **Registrasi Awal Pasien & Pembuatan Akun Otomatis:** Saat pasien datang untuk kontrol awal, petugas administrasi meminta dan menginput data pasien (Nama Lengkap, Tanggal Lahir, NIK, Email, No. HP, Alamat, dan data administrasi lainnya) ke aplikasi web. Ketika data disimpan, **sistem secara otomatis membuat dan mengaktifkan akun pasien** (`active`).
3. **Pencatatan Jadwal & Riwayat Kontrol:** Admin menginput jadwal kontrol berikutnya bagi pasien dan mencatat status/riwayat kontrol yang sudah dijalani.
4. **Pengiriman Reminder ke Email Pasien:** Admin memilih pasien, menuliskan isi reminder di aplikasi web, lalu menekan **Kirim Reminder**. Sistem mengirim isi reminder tersebut langsung ke **email pasien** dan mencatat statusnya (`sent` atau `failed`) di MySQL.
5. **Akses Pasien (Email & Web):**
   - Pasien **menerima reminder hanya lewat email** pribadinya.
   - Pasien dapat membuka web dan **login hanya menggunakan Nama Lengkap dan Tanggal Lahir** untuk **melihat jadwal kontrol** serta **melihat riwayat kontrol** miliknya.

```mermaid
flowchart LR
    A1[Admin Login via Google<br/>Khusus Email Layanan Kesehatan] --> A2[Input Data Registrasi Awal Pasien<br/>Nama, Tgl Lahir, NIK, Email, dll.]
    A2 --> S1[Sistem Otomatis Membuat<br/>Akun Pasien Active]
    A2 --> A3[Admin Input Jadwal &<br/>Riwayat Kontrol]
    A3 --> A4[Admin Isi Reminder di Web<br/>& Kirim]
    A4 --> S2[Sistem Kirim ke Email Pasien<br/>Status: Sent / Failed]
    S2 --> P1[Pasien Menerima Reminder<br/>lewat Email]
    S1 --> P2[Pasien Login Web<br/>Nama Lengkap + Tgl Lahir]
    A3 --> P3[Web Pasien: Lihat Jadwal<br/>& Riwayat Kontrol]
    P2 --> P3
```

### 5.1 Status Entitas Minimum

| Entitas                  | Status                                | Catatan                                                                                 |
| ------------------------ | ------------------------------------- | --------------------------------------------------------------------------------------- |
| Akun Pasien              | `active`, `inactive`                  | Dibuat otomatis dan langsung `active` begitu Admin menyimpan data registrasi awal pasien. |
| Jadwal & Riwayat Kontrol | `scheduled`, `completed`, `cancelled` | `scheduled` tampil di **Jadwal Kontrol**; `completed` tampil di **Riwayat Kontrol**.     |
| Email Reminder           | `queued`, `sent`, `failed`            | Mencatat status pengiriman reminder dari web Admin ke alamat email pasien.              |

---

## 6. Kebutuhan Fungsional (Functional Requirements)

### 6.1 Ringkasan Fitur Inti (v2.0 — Revisi)

| No | Fitur                                       | Deskripsi                                                                                                            | Aktor         | Prioritas |
| :-: | :------------------------------------------ | :------------------------------------------------------------------------------------------------------------------- | :------------ | :-------: |
| 1  | **Login Admin (Google OAuth Faskes)**       | Admin masuk menggunakan Akun Google yang dibatasi khusus email resmi layanan kesehatan (bukan email umum).           | Admin         | Must      |
| 2  | **Registrasi Awal & Akun Pasien Otomatis**  | Admin mencatat data pasien saat kontrol awal (Nama, Tgl Lahir, NIK, Email, dll.) dan sistem otomatis membuat akun pasien. | Admin, Sistem | Must      |
| 3  | **Kelola Jadwal & Riwayat Kontrol**         | Admin menambahkan jadwal kontrol berikutnya dan mencatat riwayat kontrol pasien.                                     | Admin         | Must      |
| 4  | **Kirim Reminder dari Web ke Email Pasien** | Admin menulis isi reminder di web lalu mengirimkannya langsung ke email pasien, beserta status kirim & kirim ulang.  | Admin, Sistem | Must      |
| 5  | **Login Pasien Sederhana**                  | Pasien masuk ke web hanya dengan memasukkan **Nama Lengkap** dan **Tanggal Lahir**.                                  | Pasien        | Must      |
| 6  | **Lihat Jadwal & Riwayat Kontrol (Web)**    | Pasien melihat daftar jadwal kontrol mendatang dan riwayat kontrol sebelumnya dengan tampilan ramah lansia.          | Pasien        | Must      |

### 6.2 Daftar Kebutuhan Fungsional (FR)

| ID    | Modul / Fitur                         | Kebutuhan Sistem                                                                                                                                               | Aktor         | Prioritas |
| ----- | ------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------- | :-------: |
| FR-01 | **Login Admin (Google OAuth Faskes)** | Admin login menggunakan **Akun Google (Google OAuth / Laravel Socialite)** dengan validasi ketat: hanya email resmi layanan kesehatan yang diizinkan masuk; email umum (seperti `@gmail.com`) otomatis ditolak. | Admin         | Must      |
| FR-02 | **Registrasi Awal Pasien oleh Admin** | Admin dapat menginput data pasien saat kontrol awal: Nama Lengkap, Tanggal Lahir, NIK, Email, No. HP, Alamat, dan data administrasi lainnya.                   | Admin         | Must      |
| FR-03 | **Pembuatan Akun Pasien Otomatis**    | Saat Admin menyimpan data registrasi pasien, sistem secara otomatis membuat entri akun pasien berstatus `active` tanpa perlu pendaftaran mandiri oleh pasien.  | Sistem        | Must      |
| FR-04 | **Kelola Jadwal & Riwayat Kontrol**   | Admin dapat menambah, mengubah, dan menandai selesai (`completed`) jadwal kontrol pasien beserta catatan singkat kontrol.                                      | Admin         | Must      |
| FR-05 | **Tulis & Kirim Reminder ke Email**   | Admin memilih pasien, menulis subjek & isi pesan reminder di web (tersedia template cepat), lalu mengirimkannya ke email pasien melalui layanan email Laravel. | Admin, Sistem | Must      |
| FR-06 | **Status & Kirim Ulang Reminder**     | Admin dapat melihat riwayat pengiriman reminder email beserta status (`sent` / `failed`), waktu kirim, dan tombol **Kirim Ulang** jika gagal.                  | Admin         | Must      |
| FR-07 | **Login Pasien (Nama & Tgl Lahir)**   | Pasien login ke web hanya dengan memasukkan **Nama Lengkap** dan **Tanggal Lahir** yang cocok dengan data hasil registrasi administrasi.                       | Pasien        | Must      |
| FR-08 | **Lihat Jadwal Kontrol (Pasien)**     | Pasien yang sudah login dapat melihat jadwal kontrol yang akan datang (tanggal, jam, poli/layanan, dan catatan) pada halaman web ramah lansia.                 | Pasien        | Must      |
| FR-09 | **Lihat Riwayat Kontrol (Pasien)**    | Pasien yang sudah login dapat melihat daftar riwayat kontrol sebelumnya (tanggal kontrol, poli/layanan, status selesai, dan catatan ringkas).                  | Pasien        | Must      |
| FR-10 | **Terima Reminder via Email**         | Pasien menerima isi reminder yang dikirim Admin langsung di kotak masuk email miliknya dengan format yang rapi dan mudah dibaca.                               | Pasien        | Must      |

### 6.3 Aturan Bisnis Kritis

- **BR-01:** Login Admin menggunakan **Sign in with Google (Google OAuth)** dan **hanya** diizinkan bagi email resmi layanan kesehatan (domain/akun faskes terdaftar); akun Google dengan email umum/pribadi (seperti `@gmail.com`) wajib ditolak oleh sistem.
- **BR-02:** Pasien tidak mendaftar sendiri; akun pasien dibuat **secara otomatis** oleh sistem saat petugas administrasi menyimpan data registrasi awal pasien.
- **BR-03:** Login pasien **hanya** menggunakan kombinasi **Nama Lengkap** dan **Tanggal Lahir** yang sesuai dengan data registrasi administrasi yang berstatus `active`.
- **BR-04:** Pasien **hanya menerima reminder melalui email**. Isi reminder dibuat oleh Admin melalui web dan dikirim langsung ke alamat email pasien yang tercatat.
- **BR-05:** Pasien hanya dapat melihat jadwal kontrol dan riwayat kontrol miliknya sendiri (*read-only*), tidak dapat mengubah data maupun melihat data pasien lain.
- **BR-06:** Isi reminder email wajib singkat, sopan, jelas, dan **tidak memuat data medis sensitif** (seperti diagnosis detail atau hasil laboratorium).
- **BR-07:** Setiap pengiriman email reminder wajib tercatat di database lengkap dengan Admin pengirim, Pasien penerima, alamat email tujuan, waktu kirim, dan status pengirimannya.

---

## 7. User Stories dan Acceptance Criteria

### US-01 — Login Admin dengan Akun Google Layanan Kesehatan (Admin)
**Sebagai** Admin (petugas administrasi), **saya ingin** login menggunakan Akun Google resmi layanan kesehatan **agar** proses masuk cepat, aman, dan hanya petugas resmi fasilitas kesehatan yang dapat mengelola data pasien serta mengirim reminder.

**Acceptance criteria:**
- Halaman login Admin menyediakan tombol **Masuk dengan Google** (*Sign in with Google*).
- Setelah autentikasi Google berhasil, sistem memvalidasi domain/alamat email tersebut adalah email resmi layanan kesehatan yang diizinkan.
- Jika pengguna memilih akun Google dengan email umum/pribadi (misalnya `@gmail.com`), sistem menolak akses dan menampilkan pesan error bahwa hanya email resmi layanan kesehatan yang diperbolehkan.
- Jika valid, Admin langsung diarahkan ke Dashboard Administrasi.

### US-02 — Registrasi Awal Pasien & Pembuatan Akun Otomatis (Admin)
**Sebagai** Admin, **saya ingin** mencatat seluruh data pasien saat kontrol awal di aplikasi web dan sistem otomatis membuatkan akun pasien **agar** pasien tidak perlu repot mendaftar sendiri.

**Acceptance criteria:**
- Admin dapat mengisi form registrasi pasien: Nama Lengkap, Tanggal Lahir, NIK, Email, No. HP, Alamat, dan keterangan tambahan.
- Sistem memvalidasi format NIK, email, serta mencegah duplikasi NIK.
- Saat tombol **Simpan** ditekan, data pasien tersimpan di MySQL dan **akun pasien langsung dibuat otomatis** (`active`) sehingga pasien siap login menggunakan Nama Lengkap dan Tanggal Lahir.

### US-03 — Kelola Jadwal & Riwayat Kontrol Pasien (Admin)
**Sebagai** Admin, **saya ingin** mencatat jadwal kontrol dan riwayat kontrol pasien **agar** pasien dapat memantau jadwal mendatang maupun kunjungan sebelumnya melalui web.

**Acceptance criteria:**
- Admin dapat menambahkan jadwal kontrol baru untuk pasien (tanggal, waktu, poli/layanan, catatan).
- Admin dapat memperbarui status jadwal kontrol menjadi `completed` setelah kontrol terlaksana sehingga otomatis masuk ke **Riwayat Kontrol** pasien.

### US-04 — Kirim Reminder dari Web ke Email Pasien & Pantau Status (Admin)
**Sebagai** Admin, **saya ingin** menulis isi reminder di aplikasi web dan mengirimkannya ke email pasien **agar** pasien mendapatkan pengingat langsung di emailnya dan saya bisa memantau status pengiriman.

**Acceptance criteria:**
- Admin dapat memilih pasien (atau mengaitkan dengan jadwal kontrol tertentu), mengisi subjek dan isi pesan reminder di web, lalu menekan **Kirim Reminder**.
- Sistem mengirim isi reminder tersebut ke alamat email pasien melalui SMTP/Laravel Mail dan mencatat status `sent` atau `failed`.
- Halaman riwayat reminder menampilkan nama pasien, email tujuan, subjek, waktu kirim, badge status (`Terkirim` / `Gagal`), serta tombol **Kirim Ulang** bila gagal.

### US-05 — Login Pasien dengan Nama Lengkap & Tanggal Lahir (Pasien)
**Sebagai** Pasien (lansia), **saya ingin** login ke web hanya menggunakan Nama Lengkap dan Tanggal Lahir **agar** saya tidak kesulitan mengingat username atau kata sandi.

**Acceptance criteria:**
- Halaman login pasien hanya menampilkan 2 input utama: **Nama Lengkap** dan **Tanggal Lahir**.
- Jika cocok dengan data pasien yang telah diregistrasikan oleh Admin (`active`), pasien langsung masuk ke halaman utama pasien.
- Jika data tidak ditemukan atau tidak cocok, sistem menampilkan pesan kesalahan dengan bahasa yang sopan dan mudah dipahami.

### US-06 — Melihat Jadwal Kontrol & Riwayat Kontrol di Web (Pasien)
**Sebagai** Pasien, **saya ingin** melihat jadwal kontrol yang akan datang dan riwayat kontrol saya sebelumnya melalui web **agar** saya tahu kapan harus kembali dan kontrol apa saja yang sudah saya jalani.

**Acceptance criteria:**
- Setelah login, pasien langsung melihat dua informasi utama yang jelas: **Jadwal Kontrol** (mendatang) dan **Riwayat Kontrol** (sudah selesai).
- Tampilan menggunakan huruf besar, kontras tinggi, dan tombol navigasi sederhana (tanpa menu booking atau form rumit).
- Pasien hanya melihat data jadwal dan riwayat miliknya sendiri.

### US-07 — Menerima Reminder lewat Email (Pasien)
**Sebagai** Pasien, **saya ingin** menerima pengingat jadwal kontrol langsung di email saya **agar** saya selalu ingat waktu kontrol tanpa harus membuka aplikasi web terus-menerus.

**Acceptance criteria:**
- Isi reminder yang ditulis Admin di web terkirim dan diterima di kotak masuk email pasien.
- Format email jelas, ramah dibaca, mencantumkan nama pasien, pesan pengingat/jadwal kontrol, dan identitas fasilitas kesehatan.

---

## 8. Kebutuhan Nonfungsional (Ringkas)

| ID     | Kategori            | Kebutuhan / kriteria                                                                                                           |
| ------ | ------------------- | ------------------------------------------------------------------------------------------------------------------------------ |
| NFR-01 | Keamanan dasar      | Autentikasi Admin via Google OAuth (dibatasi khusus email resmi layanan kesehatan, menolak email umum), proteksi CSRF Laravel, validasi input server-side, dan isolasi data per pasien. |
| NFR-02 | Ramah Lansia        | Menggunakan Bootstrap dengan tipografi besar (`Atkinson Hyperlegible`), kontras tinggi, tombol jelas, dan login 2 kolom (Nama + Tgl Lahir). |
| NFR-03 | Kinerja             | Aset dikompilasi ringan dengan Vite, halaman dimuat cepat (≤3 detik), dan pengiriman email reminder tertangani rapi tanpa macet. |
| NFR-04 | Kemudahan Perawatan | Struktur kode Laravel rapi dan skema database ringkas (5 tabel inti di MySQL / phpMyAdmin XAMPP) agar mudah dikembangkan & diuji. |

---

## 9. Kebutuhan Data (5 Tabel Inti — MySQL / phpMyAdmin XAMPP)

Skema database dirancang ringkas menggunakan **MySQL** yang dikelola melalui **phpMyAdmin (XAMPP)** dengan **5 tabel inti**:

| Tabel               | Isi utama                                                                                                                                                                 |
| ------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `admins`            | `id` (PK), `google_id` (UK), `nama`, `email` (UK — email Google resmi layanan kesehatan), `avatar`, `created_at`, `updated_at`                                            |
| `patients`          | `id` (PK), `id_admin` (FK → `admins.id`), `nik` (UK), `nama_lengkap`, `tanggal_lahir`, `email` (UK), `no_hp`, `alamat`, `catatan_admin`, `created_at`, `updated_at`       |
| `patient_accounts`  | `id` (PK), `id_pasien` (FK, UK → `patients.id`), `status` (`active`/`inactive`), `dibuat_otomatis_pada`, `terakhir_login_pada`                                             |
| `control_schedules` | `id` (PK), `id_pasien` (FK → `patients.id`), `id_admin` (FK → `admins.id`), `tanggal_kontrol`, `waktu_kontrol`, `poli_layanan`, `catatan`, `status` (`scheduled`/`completed`/`cancelled`), `created_at`, `updated_at` |
| `email_reminders`   | `id` (PK), `id_admin` (FK → `admins.id`), `id_pasien` (FK → `patients.id`), `id_jadwal` (FK nullable → `control_schedules.id`), `subjek`, `isi_pesan`, `email_tujuan`, `status_kirim` (`queued`/`sent`/`failed`), `dikirim_pada`, `created_at` |

---

## 10. Antarmuka / Halaman Minimum

| Peran  | Halaman / Kanal Minimum                                                                                                                                                                                                |
| ------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Pasien | 1. **Login Pasien** (hanya input Nama Lengkap & Tanggal Lahir)<br>2. **Halaman Jadwal Kontrol** (menampilkan jadwal kontrol mendatang)<br>3. **Halaman Riwayat Kontrol** (menampilkan daftar kontrol yang sudah selesai)<br>4. **Email Pasien** (kanal tunggal untuk menerima reminder dari Admin) |
| Admin  | 1. **Login Admin** (tombol *Sign in with Google* khusus email resmi layanan kesehatan)<br>2. **Data & Registrasi Awal Pasien** (input data lengkap pasien + pembuatan akun otomatis)<br>3. **Kelola Jadwal & Riwayat Kontrol** (tambah jadwal & tandai kontrol selesai)<br>4. **Kirim Reminder Email** (form isi reminder di web + riwayat status pengiriman `sent`/`failed` & kirim ulang) |

---

## 11. Rancangan Teknis Ringkas

- **Frontend:** HTML, CSS, JavaScript, **Bootstrap**, **Vite**, Laravel Blade (palet Ocean Blue `#0077B6`, latar `#F0F8FF`, font `Atkinson Hyperlegible` ramah lansia).
- **Backend:** **Laravel (PHP)** — autentikasi Admin via **Google OAuth (Laravel Socialite)** dengan validasi domain email layanan kesehatan, registrasi awal pasien + auto-create akun, autentikasi Pasien (Nama Lengkap + Tanggal Lahir), CRUD jadwal & riwayat kontrol, serta pengiriman reminder via **Laravel Mail (SMTP)**.
- **Database:** **MySQL** yang dikelola menggunakan **phpMyAdmin dengan XAMPP** (5 tabel inti: `admins`, `patients`, `patient_accounts`, `control_schedules`, `email_reminders`).

```mermaid
flowchart TD
    A[Browser Admin<br/>HTML, CSS, JS, Bootstrap, Vite] --> C[Laravel Backend PHP]
    B[Browser Pasien<br/>Lihat Jadwal & Riwayat Kontrol] --> C
    C --> D[(MySQL via phpMyAdmin / XAMPP<br/>5 Tabel Inti)]
    C --> E[Laravel Mail / SMTP]
    E --> F[Email Pasien<br/>Menerima Reminder]
```

---

## 12. Jadwal Pengerjaan Ringkas (Desember 2026)

| Tahap                 | Target Waktu        | Output Utama                                                                                                                |
| --------------------- | ------------------- | --------------------------------------------------------------------------------------------------------------------------- |
| Finalisasi Revisi v2.0 | 8–10 Desember 2026  | Pengesahan PRD v2.0 (revisi), setup Laravel + Vite + Bootstrap, dan konfigurasi database MySQL (phpMyAdmin / XAMPP).        |
| Implementasi Backend  | 11–14 Desember 2026 | Migrasi 5 tabel, login Admin via Google OAuth (khusus email layanan kesehatan), registrasi pasien + auto-create akun, login pasien (Nama & Tgl Lahir), CRUD jadwal/riwayat, dan kirim email reminder. |
| Implementasi Frontend | 13–17 Desember 2026 | UI Admin (registrasi pasien, jadwal/riwayat, form kirim reminder email) & UI Pasien ramah lansia (login sederhana, jadwal & riwayat kontrol). |
| Testing & Finalisasi  | 18–20 Desember 2026 | Uji end-to-end registrasi awal, pembuatan akun otomatis, login pasien & admin, tampilan jadwal/riwayat, serta penerimaan reminder di email. |

---

## 13. Riwayat Perubahan

| Versi            | Tanggal              | Perubahan                                                                                                                                                                                                                                 |
| ---------------- | -------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1.0–1.4          | Okt–Nov 2026         | Versi awal hingga 8 fitur inti lengkap (booking, jadwal kontrol, antrean, kehadiran, riwayat medis, rujukan).                                                                                                                             |
| 2.0              | 8 Desember 2026      | Penyederhanaan besar (pivot MVP) berfokus pada alur notifikasi pasien dengan PostgreSQL dan Telegram/Web Inbox.                                                                                                                           |
| **2.0 (Revisi)** | **10 Desember 2026** | **Penyesuaian alur & tech stack:** (1) Pembuatan akun pasien dilakukan otomatis oleh sistem saat Admin mencatat data registrasi awal/kontrol awal (Nama, Tgl Lahir, NIK, Email, dll.); (2) Login Admin menggunakan **Akun Google (Google OAuth / Laravel Socialite)** yang dibatasi khusus email resmi layanan kesehatan (menolak email umum); (3) Login Pasien disederhanakan hanya menggunakan Nama Lengkap & Tanggal Lahir; (4) Pasien hanya menerima reminder lewat Email (isi reminder ditulis Admin di web), dan menggunakan web untuk melihat **Jadwal Kontrol** serta **Riwayat Kontrol**; (5) Pembaruan tech stack ke **HTML, CSS, JavaScript, Bootstrap, Vite, Laravel (PHP)** dengan database **MySQL via phpMyAdmin (XAMPP)**. |
