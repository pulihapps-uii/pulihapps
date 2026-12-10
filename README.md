# PULIH v2.0 — Aplikasi Web Pengingat Email, Jadwal & Riwayat Kontrol Pasien PTM

Aplikasi web berbasis **Laravel 13 (PHP) + Vite + MySQL (phpMyAdmin / XAMPP)** dengan **Google OAuth 2.0 (Laravel Socialite)** untuk Petugas Administrasi Faskes dan **Laravel Mail (Gmail SMTP)** untuk pengiriman email pengingat bergaya slip/invoice resmi.

---

## 1. Integrasi Database MySQL (XAMPP / phpMyAdmin)

1. Jalankan **Apache** dan **MySQL** di **XAMPP**.
2. Pilih salah satu cara menyiapkan database **`pulih_v2`** (5 tabel inti: `admins`, `patients`, `patient_accounts`, `control_schedules`, `email_reminders`):
   - **Cara A (via phpMyAdmin):** Buka `http://localhost/phpmyadmin` → tab **Import** → pilih **[database/pulih_v2.sql](database/pulih_v2.sql)** → klik **Import / Go**.
   - **Cara B (via Laravel Artisan):** Buat database kosong `pulih_v2` di phpMyAdmin, lalu jalankan:
     ```bash
     php artisan migrate --seed
     ```
3. Pastikan konfigurasi database di file `.env` sesuai XAMPP Anda:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=pulih_v2
   DB_USERNAME=root
   DB_PASSWORD=
   ```

---

## 2. Konfigurasi Login Admin via Google OAuth 2.0 (Khusus Email Faskes)

1. Buka [Google Cloud Console](https://console.cloud.google.com/) → **APIs & Services** → **Credentials** → **Create Credentials** → **OAuth client ID** → pilih **Web application**.
2. Pada **Authorized redirect URIs**, masukkan:
   ```text
   http://localhost:8000/admin/auth/google/callback
   ```
3. Salin **Client ID** dan **Client Secret** ke file `.env`:
   ```env
   GOOGLE_CLIENT_ID=isi_client_id_dari_google_cloud
   GOOGLE_CLIENT_SECRET=isi_client_secret_dari_google_cloud
   GOOGLE_REDIRECT_URI="http://localhost:8000/admin/auth/google/callback"
   ADMIN_ALLOWED_EMAIL_DOMAINS="puskesmassukamaju.go.id,dinkes-sukamaju.go.id,dinkes.go.id,kemkes.go.id"
   ```
   > **Aturan Keamanan (BR-01):** Akun Google dengan domain umum seperti `@gmail.com` atau `@yahoo.com` otomatis ditolak oleh `App\Services\HealthcareEmailPolicy`.
   >
   > Selama `GOOGLE_CLIENT_ID` belum diisi di mode lokal (`APP_ENV=local`), tersedia panel pengujian lokal di `/admin/login` untuk menguji validasi domain resmi vs penolakan `@gmail.com`.

---

## 3. Konfigurasi Pengiriman Email Bergaya Slip/Invoice (Gmail SMTP)

Email pengingat menggunakan template HTML bergaya slip/invoice resmi (`resources/views/emails/control-reminder.blade.php`) yang kompatibel dengan Gmail, Yahoo, Apple Mail, dan Outlook.

1. Aktifkan **Verifikasi 2 Langkah** di Akun Google pengirim ([myaccount.google.com/security](https://myaccount.google.com/security)).
2. Buka menu **Sandi Aplikasi (App Passwords)** → buat sandi baru untuk aplikasi `PULIH` → salin 16 karakter sandi aplikasi tersebut.
3. Masukkan ke file `.env`:
   ```env
   MAIL_MAILER=smtp
   MAIL_SCHEME=tls
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USERNAME=email.pengirim.anda@gmail.com
   MAIL_PASSWORD=xxxx xxxx xxxx xxxx
   MAIL_FROM_ADDRESS="email.pengirim.anda@gmail.com"
   MAIL_FROM_NAME="PULIH - UPTD Puskesmas Sukamaju"
   ```
   *(Jika ingin berpindah ke **Brevo**, **Resend**, atau **Mailtrap**, cukup ganti `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, dan `MAIL_PASSWORD` di `.env` tanpa mengubah kode PHP.)*

---

## 4. Menjalankan Aplikasi (Laravel + Vite)

Jalankan di 2 tab terminal (atau jalankan `npm run build` sekali jika hanya memakai `php artisan serve`):

```bash
# Terminal 1 — Server Laravel
php artisan serve

# Terminal 2 — Vite Dev Server (Hot Reload CSS & JS)
npm run dev
```

### Alamat Akses Utama
- **Portal Pasien (tanpa tombol/tautan admin):** `http://localhost:8000/login`
- **Panel Administrasi Faskes (Google OAuth):** `http://localhost:8000/admin/login`

---

## 5. Menjalankan Pengujian Otomatis

```bash
php artisan test
```
# pulihapps
