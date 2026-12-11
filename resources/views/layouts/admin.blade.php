<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="description" content="Panel Administrasi Faskes PULIH untuk registrasi awal pasien PTM, pengelolaan jadwal/riwayat kontrol, dan pengiriman pengingat email.">
  <title>@yield('title', 'Panel Administrasi') — PULIH Faskes</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
  @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body>

  <a class="skip-link" href="#konten-admin">Lewati ke konten utama</a>

  <div class="admin-shell">
    <aside class="sidebar" aria-label="Navigasi administrasi">
      <div class="sidebar__top">
        <a href="{{ route('admin.dashboard') }}" class="sidebar__brand">
          <span class="sidebar__mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="20" height="20">
              <path d="M12 5v14M5 12h14" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round"/>
            </svg>
          </span>
          <span>
            <span class="sidebar__brand-title">PULIH ADMIN</span><br>
            <span class="sidebar__brand-sub">{{ config('pulih.facility.name') }}</span>
          </span>
        </a>
      </div>

      <nav class="sidebar__nav" aria-label="Menu utama petugas">
        <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
          <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1.5" fill="none" stroke="currentColor" stroke-width="2"/><rect x="13" y="3" width="8" height="8" rx="1.5" fill="none" stroke="currentColor" stroke-width="2"/><rect x="3" y="13" width="8" height="8" rx="1.5" fill="none" stroke="currentColor" stroke-width="2"/><rect x="13" y="13" width="8" height="8" rx="1.5" fill="none" stroke="currentColor" stroke-width="2"/></svg>
          <span>Dashboard</span>
        </a>
        <a href="{{ route('admin.pasien.index') }}" class="nav-item {{ request()->routeIs('admin.pasien.*') ? 'is-active' : '' }}" @if(request()->routeIs('admin.pasien.*')) aria-current="page" @endif>
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M3.5 19a5.5 5.5 0 0 1 11 0M17.5 10.5a2.5 2.5 0 1 0 0-5M20.5 19a4.5 4.5 0 0 0-4-4.4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
          <span>Data &amp; Registrasi Pasien</span>
          <span class="nav-badge tabular">{{ $sidebarCounts['active_patients'] ?? 0 }}</span>
        </a>
        <a href="{{ route('admin.jadwal.index') }}" class="nav-item {{ request()->routeIs('admin.jadwal.*') ? 'is-active' : '' }}" @if(request()->routeIs('admin.jadwal.*')) aria-current="page" @endif>
          <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M3.5 10h17M8 3v4M16 3v4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
          <span>Jadwal &amp; Riwayat Kontrol</span>
          @if (($sidebarCounts['reschedule_needed'] ?? 0) > 0)
            <span class="nav-badge nav-badge--alert tabular">{{ $sidebarCounts['reschedule_needed'] }} ubah</span>
          @else
            <span class="nav-badge tabular">{{ $sidebarCounts['upcoming_schedules'] ?? 0 }}</span>
          @endif
        </a>
        <a href="{{ route('admin.reminder.index') }}" class="nav-item {{ request()->routeIs('admin.reminder.*') ? 'is-active' : '' }}" @if(request()->routeIs('admin.reminder.*')) aria-current="page" @endif>
          <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5.5" width="18" height="13" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M4 7.5l8 6 8-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
          <span>Reminder Email</span>
          @if (($sidebarCounts['failed_reminders'] ?? 0) > 0)
            <span class="nav-badge nav-badge--alert tabular">{{ $sidebarCounts['failed_reminders'] }} gagal</span>
          @else
            <span class="nav-badge tabular">{{ $sidebarCounts['total_reminders'] ?? 0 }}</span>
          @endif
        </a>
      </nav>

      <div class="sidebar__footer">
        <div>
          <p class="sidebar__admin-name">{{ $currentAdmin->nama }}</p>
          <p class="sidebar__admin-email">{{ $currentAdmin->email }}</p>
        </div>
        <form method="POST" action="{{ route('admin.logout') }}">
          @csrf
          <button type="submit" class="btn btn--sm btn--outline" style="width:100%;">Keluar Sesi Google</button>
        </form>
      </div>
    </aside>

    <div class="workspace">
      <header class="workspace-topbar">
        <p class="workspace-topbar__meta">@yield('topbar_label', 'Operasional Loket PTM') · <strong>{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, j F Y') }}</strong></p>

        <div class="workspace-topbar__right">
          <div class="admin-chip">
            <span class="admin-chip__avatar">{{ $currentAdmin->initials() }}</span>
            <span class="admin-chip__email">{{ $currentAdmin->email }}</span>
          </div>
          <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="btn btn--sm btn--outline">Keluar</button>
          </form>
        </div>
      </header>

      <main id="konten-admin" class="workspace-body">
        @yield('content')
      </main>
    </div>
  </div>

  <div class="toast-region" aria-live="polite">
    @if (session('toast_success'))
      <div class="toast toast--success" role="status">
        <span>{{ session('toast_success') }}</span>
        <button type="button" class="toast__close" aria-label="Tutup">&times;</button>
      </div>
    @endif
    @if (session('toast_error'))
      <div class="toast toast--error" role="alert">
        <span>{{ session('toast_error') }}</span>
        <button type="button" class="toast__close" aria-label="Tutup">&times;</button>
      </div>
    @endif
  </div>

</body>
</html>
