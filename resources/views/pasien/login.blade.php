@extends('layouts.pasien')

@section('title', 'Masuk Pasien')
@section('footer_lead', 'Kesulitan masuk atau nama belum terdaftar?')

@section('content')
<main id="konten-utama" class="wrap wrap--narrow main-content main-content--login">

  @if ($activePatient)
    <div class="email-callout">
      <div class="email-callout__content">
        <h2 class="email-callout__title">Anda masih masuk sebagai {{ $activePatient->nama_lengkap }}</h2>
        <p class="email-callout__text">Anda dapat langsung melanjutkan ke beranda atau masuk menggunakan data pasien lain di bawah.</p>
        <div style="margin-top:0.85rem;display:flex;flex-wrap:wrap;gap:0.65rem;">
          <a href="{{ route('pasien.beranda') }}" class="btn btn--primary">Lanjut ke Beranda Saya</a>
          <form method="POST" action="{{ route('pasien.logout') }}">
            @csrf
            <button type="submit" class="btn btn--outline">Ganti Akun Pasien</button>
          </form>
        </div>
      </div>
    </div>
  @endif

  <section class="login-panel" aria-labelledby="judul-masuk">
    <div class="login-panel__header">
      <h1 id="judul-masuk" class="login-panel__title">Masuk Pasien</h1>
      <p class="login-panel__desc">Masukkan <strong>Nama Lengkap</strong> dan <strong>Tanggal Lahir</strong> Anda sesuai data pendaftaran di Puskesmas untuk melihat jadwal serta riwayat kontrol.</p>
    </div>

    @if ($errors->has('auth'))
      <div class="alert-box alert-box--error" role="alert">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2.2"/>
          <path d="M12 7.5v5.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
          <circle cx="12" cy="16.5" r="1.25" fill="currentColor"/>
        </svg>
        <div>
          <p class="alert-box__title">Belum dapat masuk</p>
          <p>{{ $errors->first('auth') }}</p>
        </div>
      </div>
    @endif

    <form method="POST" action="{{ route('pasien.login.submit') }}" class="login-form" novalidate>
      @csrf

      <div class="field">
        <label for="nama-lengkap" class="field__label">Nama Lengkap</label>
        <p id="hint-nama" class="field__hint">Tulis nama lengkap sesuai KTP (tanpa kata sandi).</p>
        <input
          type="text"
          id="nama-lengkap"
          name="nama_lengkap"
          value="{{ old('nama_lengkap') }}"
          class="input-control"
          autocomplete="name"
          placeholder="Contoh: Siti Aminah"
          aria-describedby="hint-nama"
          @if($errors->has('nama_lengkap')) aria-invalid="true" @endif
          required
        >
        @error('nama_lengkap')
          <p class="field__error" role="alert">{{ $message }}</p>
        @enderror
      </div>

      <fieldset class="field" aria-describedby="hint-dob">
        <legend class="field__label">Tanggal Lahir</legend>
        <p id="hint-dob" class="field__hint">Pilih tanggal dan bulan lahir, lalu ketik 4 angka tahun lahir Anda.</p>

        <div class="dob-grid">
          <div class="dob-field">
            <label for="tgl-hari" class="dob-field__sublabel">Tanggal</label>
            <select id="tgl-hari" name="tgl_hari" class="select-control tabular" @if($errors->has('tgl_hari') || $errors->has('tgl_dob')) aria-invalid="true" @endif required>
              <option value="">Tgl</option>
              @for ($d = 1; $d <= 31; $d++)
                <option value="{{ $d }}" @selected((int) old('tgl_hari') === $d)>{{ $d }}</option>
              @endfor
            </select>
          </div>

          <div class="dob-field">
            <label for="tgl-bulan" class="dob-field__sublabel">Bulan</label>
            @php
              $months = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
              ];
            @endphp
            <select id="tgl-bulan" name="tgl_bulan" class="select-control" @if($errors->has('tgl_bulan') || $errors->has('tgl_dob')) aria-invalid="true" @endif required>
              <option value="">Pilih Bulan</option>
              @foreach ($months as $num => $label)
                <option value="{{ $num }}" @selected((int) old('tgl_bulan') === $num)>{{ $label }}</option>
              @endforeach
            </select>
          </div>

          <div class="dob-field dob-field--year">
            <label for="tgl-tahun" class="dob-field__sublabel">Tahun Lahir (4 angka)</label>
            <input
              type="text"
              id="tgl-tahun"
              name="tgl_tahun"
              value="{{ old('tgl_tahun') }}"
              class="input-control tabular"
              inputmode="numeric"
              maxlength="4"
              placeholder="Contoh: 1958"
              @if($errors->has('tgl_tahun') || $errors->has('tgl_dob')) aria-invalid="true" @endif
              required
            >
          </div>
        </div>

        @if ($errors->hasAny(['tgl_hari', 'tgl_bulan', 'tgl_tahun', 'tgl_dob']))
          <p class="field__error" role="alert">
            {{ $errors->first('tgl_dob') ?: ($errors->first('tgl_hari') ?: ($errors->first('tgl_bulan') ?: $errors->first('tgl_tahun'))) }}
          </p>
        @endif
      </fieldset>

      <button type="submit" class="btn btn--primary btn--lg btn--block">
        <span>Lihat Jadwal &amp; Riwayat Saya</span>
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
      </button>
    </form>

    <div class="login-info-note">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2.1"/>
        <path d="M12 11v5.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
        <circle cx="12" cy="7.5" r="1.25" fill="currentColor"/>
      </svg>
      <p><strong>Belum pernah masuk?</strong> Pasien tidak perlu mendaftar sendiri. Akun Anda dibuat secara otomatis oleh petugas administrasi Puskesmas saat registrasi atau kontrol awal.</p>
    </div>
  </section>

</main>
@endsection
