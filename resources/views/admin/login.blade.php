<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Login Panel Administrasi PULIH menggunakan Google OAuth khusus email resmi fasilitas layanan kesehatan.">
  <title>Login Petugas Administrasi — PULIH Faskes</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
  @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body>

  <a class="skip-link" href="#panel-autentikasi">Lewati ke autentikasi petugas</a>

  <div class="auth-layout">
    <aside class="auth-aside" aria-label="Informasi sistem administrasi fasilitas kesehatan">
      <div class="auth-brand">
        <div class="auth-brand__mark" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="24" height="24">
            <path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
          </svg>
        </div>
        <div>
          <p class="auth-brand__name">PULIH · ADMIN FASKES</p>
          <p class="auth-brand__unit">{{ config('pulih.facility.name') }} — Sistem Layanan PTM</p>
        </div>
      </div>

      <div class="auth-aside__main">
        <h1 class="auth-aside__title">Workstation Administrasi Jadwal &amp; Pengingat Email Pasien PTM</h1>
        <p class="auth-aside__desc">Portal internal khusus petugas loket pendaftaran dan rekam medis untuk mencatat registrasi kontrol awal pasien, mengelola jadwal kunjungan, serta mengirimkan pengingat resmi via email.</p>

        <ul class="policy-list">
          <li class="policy-list__item">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l7 3v6c0 4.8-3 8.3-7 9.5-4-1.2-7-4.7-7-9.5V6l7-3z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M9 12l2 2 4-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span><strong>Akses Terbatas Akun Admin Resmi:</strong> Hanya mengizinkan Akun Google resmi admin yang terdaftar; akun Google lain otomatis ditolak.</span>
          </li>
          <li class="policy-list__item">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M3.5 19a5.5 5.5 0 0 1 11 0M18 8v6M15 11h6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            <span><strong>Auto-Create Akun Pasien:</strong> Penyimpanan data registrasi awal di MySQL otomatis mengaktifkan akun pasien tanpa registrasi mandiri.</span>
          </li>
          <li class="policy-list__item">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M4 8l8 6 8-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
            <span><strong>Email Slip Resmi (SMTP):</strong> Reminder dikirim dengan format HTML rapi bergaya slip/invoice lengkap beserta log status &amp; kirim ulang.</span>
          </li>
        </ul>
      </div>

      <p class="auth-aside__foot">PULIH v2.0 · Laravel + Vite + MySQL (XAMPP)</p>
    </aside>

    <main id="panel-autentikasi" class="auth-stage">
      <section class="auth-card" aria-labelledby="judul-login-admin">
        <div>
          <h2 id="judul-login-admin" class="auth-card__title">Autentikasi Petugas Administrasi</h2>
          <p class="auth-card__desc">Gunakan Akun Google resmi institusi layanan kesehatan Anda untuk melanjutkan ke Dashboard Administrasi.</p>
        </div>

        @if ($activeAdmin)
          <div class="callout callout--info">
            <div>
              <p class="callout__title">Sesi petugas aktif: {{ $activeAdmin->nama }}</p>
              <p class="callout__desc">Terautentikasi sebagai <strong>{{ $activeAdmin->email }}</strong>.</p>
              <div class="btn-row" style="margin-top:0.75rem;">
                <a href="{{ route('admin.dashboard') }}" class="btn btn--primary">Buka Dashboard Administrasi</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                  @csrf
                  <button type="submit" class="btn btn--outline">Ganti Akun Google</button>
                </form>
              </div>
            </div>
          </div>
        @endif

        @if (session('oauth_error_title'))
          <div class="callout callout--error" role="alert">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2.1"/>
              <path d="M12 7.5v5.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
              <circle cx="12" cy="16.5" r="1.2" fill="currentColor"/>
            </svg>
            <div>
              <p class="callout__title">{{ session('oauth_error_title') }}</p>
              <p class="callout__desc">{{ session('oauth_error_desc') }}</p>
            </div>
          </div>
        @endif

        <!-- Tombol Resmi Google OAuth 2.0 (Laravel Socialite) -->
        <a href="{{ route('admin.auth.google') }}" class="btn-google" style="text-decoration:none;">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
          </svg>
          <span>Masuk dengan Google</span>
        </a>

        @if (! $googleConfigured)
          <div class="callout callout--info">
            <div>
              <p class="callout__title">Mode Pengujian Lokal (GOOGLE_CLIENT_ID belum diisi)</p>
              <p class="callout__desc">Isi <code>GOOGLE_CLIENT_ID</code> &amp; <code>GOOGLE_CLIENT_SECRET</code> di file <code>.env</code> untuk autentikasi Google sungguhan. Sementara itu Anda dapat menguji validasi domain faskes &amp; penolakan <code>@gmail.com</code> di bawah.</p>
            </div>
          </div>
        @endif

        @if ($simulatorEnabled)
          <details class="oauth-chooser" @if(! $googleConfigured) open @endif>
            <summary class="oauth-chooser__title" style="cursor:pointer;">Pengujian Lokal Callback Google OAuth (Validasi BR-01)</summary>

            <div class="oauth-accounts" style="margin-top:0.75rem;">
              <form method="POST" action="{{ route('admin.auth.google.local') }}">
                @csrf
                <input type="hidden" name="email" value="pulihapps@gmail.com">
                <input type="hidden" name="nama" value="Admin PULIH">
                <button type="submit" class="oauth-account-btn">
                  <span class="oauth-account-btn__info">
                    <span class="oauth-account-btn__name">Admin PULIH</span>
                    <span class="oauth-account-btn__email">pulihapps@gmail.com</span>
                  </span>
                  <span class="badge badge--done">Diizinkan</span>
                </button>
              </form>

              <form method="POST" action="{{ route('admin.auth.google.local') }}">
                @csrf
                <input type="hidden" name="email" value="akun.lain@gmail.com">
                <input type="hidden" name="nama" value="Akun Lain">
                <button type="submit" class="oauth-account-btn">
                  <span class="oauth-account-btn__info">
                    <span class="oauth-account-btn__name">Akun Google Lain (Uji Penolakan)</span>
                    <span class="oauth-account-btn__email">akun.lain@gmail.com</span>
                  </span>
                  <span class="badge badge--failed">Ditolak</span>
                </button>
              </form>
            </div>
          </details>
        @endif

        <div class="domain-rules">
          <strong>Kebijakan Akses Admin:</strong> Hanya Akun Google admin resmi yang terdaftar (<code>{{ implode(', ', config('pulih.allowed_admin_emails', [])) }}</code>) yang diizinkan masuk ke Panel Administrasi. Seluruh Akun Google lain otomatis ditolak oleh sistem.
        </div>
      </section>
    </main>
  </div>

</body>
</html>
