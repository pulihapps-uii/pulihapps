<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Portal pasien PULIH untuk melihat jadwal kontrol mendatang dan riwayat kontrol sebelumnya secara ramah lansia.">
  <title>@yield('title', 'Portal Pasien') — PULIH</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
  @vite(['resources/css/pasien.css', 'resources/js/pasien.js'])
</head>
<body>

  <a class="skip-link" href="#konten-utama">Lewati ke isi utama</a>

  <header class="site-header">
    <div class="wrap site-header__top">
      <a href="{{ isset($currentPatient) ? route('pasien.beranda') : route('pasien.login') }}" class="brand" aria-label="PULIH {{ config('pulih.facility.name') }}">
        <span class="brand__mark" aria-hidden="true">
          <svg viewBox="0 0 40 40" width="44" height="44">
            <rect width="40" height="40" rx="11" fill="currentColor"/>
            <path d="M20 11v18M11 20h18" stroke="#FFFFFF" stroke-width="4.2" stroke-linecap="round"/>
          </svg>
        </span>
        <span class="brand__copy">
          <span class="brand__name">PULIH</span>
          <span class="brand__faskes">{{ config('pulih.facility.name') }}</span>
        </span>
      </a>

      @if (isset($currentPatient))
        <div class="header-actions">
          <form method="POST" action="{{ route('pasien.logout') }}" class="header-logout-desktop">
            @csrf
            <button type="submit" class="btn btn--outline btn--logout" aria-label="Keluar dari akun pasien">
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l-5-5 5-5M5 12h11" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              <span>Keluar</span>
            </button>
          </form>

          <button type="button" id="btn-pasien-menu" class="pasien-menu-btn" aria-label="Buka menu navigasi" aria-controls="pasien-mobile-drawer" aria-expanded="false">
            <svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true">
              <path d="M4 7h16M4 12h16M4 17h16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
            </svg>
          </button>
        </div>
      @endif
    </div>

    @if (isset($currentPatient))
      <div class="site-header__nav-bar">
        <nav class="wrap primary-nav" aria-label="Menu halaman pasien">
          <a href="{{ route('pasien.beranda') }}" class="primary-nav__link {{ request()->routeIs('pasien.beranda') ? 'is-active' : '' }}" @if(request()->routeIs('pasien.beranda')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M4 10.5L12 4l8 6.5V19a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 19v-8.5z" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linejoin="round"/>
              <path d="M9.5 20.5v-6h5v6" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linejoin="round"/>
            </svg>
            <span>Beranda</span>
          </a>
          <a href="{{ route('pasien.jadwal') }}" class="primary-nav__link {{ request()->routeIs('pasien.jadwal') ? 'is-active' : '' }}" @if(request()->routeIs('pasien.jadwal')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <rect x="3.5" y="5" width="17" height="15.5" rx="2.5" fill="none" stroke="currentColor" stroke-width="2.1"/>
              <path d="M3.5 10h17M8 3v4M16 3v4" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"/>
            </svg>
            <span>Jadwal Kontrol</span>
          </a>
          <a href="{{ route('pasien.riwayat') }}" class="primary-nav__link {{ request()->routeIs('pasien.riwayat') ? 'is-active' : '' }}" @if(request()->routeIs('pasien.riwayat')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M9 5H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-3" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"/>
              <rect x="9" y="3" width="6" height="4" rx="1.2" fill="none" stroke="currentColor" stroke-width="2.1"/>
              <path d="M8.5 12.5l2.2 2.2 4.8-4.8" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>Riwayat Kontrol</span>
          </a>
        </nav>
      </div>
    @endif
  </header>

  @if (isset($currentPatient))
    <div id="pasien-drawer-backdrop" class="pasien-drawer-backdrop" hidden></div>
    <aside id="pasien-mobile-drawer" class="pasien-drawer" aria-label="Menu navigasi pasien" aria-hidden="true">
      <div class="pasien-drawer__head">
        <div class="pasien-drawer__user">
          <span class="pasien-drawer__name">{{ $currentPatient->nama_lengkap }}</span>
          <span class="pasien-drawer__email">{{ $currentPatient->email }}</span>
        </div>
        <button type="button" id="btn-pasien-drawer-close" class="pasien-drawer__close" aria-label="Tutup menu navigasi">
          <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true">
            <path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
          </svg>
        </button>
      </div>

      <nav class="pasien-drawer__nav" aria-label="Menu halaman pasien mobile">
        <a href="{{ route('pasien.beranda') }}" class="pasien-drawer__link {{ request()->routeIs('pasien.beranda') ? 'is-active' : '' }}" @if(request()->routeIs('pasien.beranda')) aria-current="page" @endif>
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M4 10.5L12 4l8 6.5V19a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 19v-8.5z" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linejoin="round"/>
            <path d="M9.5 20.5v-6h5v6" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linejoin="round"/>
          </svg>
          <span>Beranda</span>
        </a>
        <a href="{{ route('pasien.jadwal') }}" class="pasien-drawer__link {{ request()->routeIs('pasien.jadwal') ? 'is-active' : '' }}" @if(request()->routeIs('pasien.jadwal')) aria-current="page" @endif>
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <rect x="3.5" y="5" width="17" height="15.5" rx="2.5" fill="none" stroke="currentColor" stroke-width="2.1"/>
            <path d="M3.5 10h17M8 3v4M16 3v4" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"/>
          </svg>
          <span>Jadwal Kontrol</span>
        </a>
        <a href="{{ route('pasien.riwayat') }}" class="pasien-drawer__link {{ request()->routeIs('pasien.riwayat') ? 'is-active' : '' }}" @if(request()->routeIs('pasien.riwayat')) aria-current="page" @endif>
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M9 5H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-3" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"/>
            <rect x="9" y="3" width="6" height="4" rx="1.2" fill="none" stroke="currentColor" stroke-width="2.1"/>
            <path d="M8.5 12.5l2.2 2.2 4.8-4.8" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          <span>Riwayat Kontrol</span>
        </a>
      </nav>

      <div class="pasien-drawer__foot">
        <form method="POST" action="{{ route('pasien.logout') }}">
          @csrf
          <button type="submit" class="btn btn--outline btn--block">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l-5-5 5-5M5 12h11" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>Keluar</span>
          </button>
        </form>
      </div>
    </aside>
  @endif

  @yield('content')

  <footer class="site-footer">
    <div class="wrap site-footer__inner">
      <div class="site-footer__help">
        <p class="site-footer__lead">@yield('footer_lead', 'Butuh bantuan atau informasi jadwal kontrol?')</p>
        <p>Hubungi loket administrasi {{ config('pulih.facility.name') }} pada jam kerja ({{ config('pulih.facility.hours') }}) melalui telepon <a href="tel:{{ config('pulih.facility.phone_tel') }}" class="tabular">{{ config('pulih.facility.phone') }}</a>.</p>
      </div>
      <p class="site-footer__copy">PULIH v2.0 · Layanan Informasi Jadwal &amp; Riwayat Kontrol Pasien PTM</p>
    </div>
  </footer>

</body>
</html>
