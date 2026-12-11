@extends('layouts.pasien')

@section('title', 'Beranda Pasien')

@section('content')
<main id="konten-utama" class="wrap main-content">

  @if (session('patient_notice'))
    <div class="patient-flash" role="status">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <p>{{ session('patient_notice') }}</p>
    </div>
  @endif

  <!-- 1. Sapaan & Identitas Terdaftar -->
  <section class="welcome" aria-labelledby="judul-sapaan">
    <div class="welcome__header">
      <h1 id="judul-sapaan" class="welcome__title">{{ $greeting }}, <span>{{ $patient->nama_lengkap }}</span></h1>
      <p class="welcome__meta">Hari ini {{ $todayFormatted }} · Berikut ringkasan jadwal dan riwayat kunjungan kontrol Anda.</p>
    </div>

    <dl class="identity-bar" aria-label="Ringkasan data akun pasien">
      <div class="identity-bar__item">
        <dt>Tanggal Lahir</dt>
        <dd class="tabular">{{ $patient->tanggalLahirIndonesia() }}</dd>
      </div>
      <div class="identity-bar__item">
        <dt>Email Penerima Pengingat</dt>
        <dd class="identity-bar__email">{{ $patient->email }}</dd>
      </div>
      <div class="identity-bar__item">
        <dt>Status Akun Pasien</dt>
        <dd>
          <span class="badge badge--active">
            <span class="badge__dot" aria-hidden="true"></span>Aktif
          </span>
        </dd>
      </div>
    </dl>
  </section>

  <!-- 2. Jadwal Kontrol Mendatang -->
  <section id="jadwal-kontrol" class="section-block" aria-labelledby="judul-jadwal">
    <div class="section-head">
      <h2 id="judul-jadwal" class="section-head__title">Jadwal kontrol mendatang</h2>
      <div class="section-head__right">
        <span class="section-head__count tabular">{{ $upcomingCount }} jadwal terdaftar</span>
        <a href="{{ route('pasien.jadwal') }}" class="link-action">
          <span>Halaman Jadwal</span>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
      </div>
    </div>

    @if ($nearestSchedule)
      <article class="control-ticket" aria-labelledby="label-kontrol-terdekat">
        <div class="control-ticket__top">
          <h3 id="label-kontrol-terdekat" class="control-ticket__heading">Kunjungan kontrol terdekat Anda</h3>
          <span class="countdown-pill tabular">{{ $nearestSchedule->countdownLabel() }}</span>
        </div>

        <div class="control-ticket__body">
          <div class="calendar-stamp" aria-hidden="true">
            <span class="calendar-stamp__day">{{ $nearestSchedule->hariNama() }}</span>
            <span class="calendar-stamp__date tabular">{{ $nearestSchedule->tanggalAngka() }}</span>
            <span class="calendar-stamp__month tabular">{{ $nearestSchedule->bulanTahunLengkap() }}</span>
          </div>

          <dl class="ticket-specs">
            <div class="ticket-specs__row">
              <dt>
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M3.5 10h17M8 3v4M16 3v4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                Hari &amp; Tanggal
              </dt>
              <dd class="tabular">{{ $nearestSchedule->tanggalLengkap(true) }}</dd>
            </div>
            <div class="ticket-specs__row">
              <dt>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 7.5v4.8l3.2 1.9" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Waktu Kontrol
              </dt>
              <dd class="tabular">{{ $nearestSchedule->waktuWib() }}</dd>
            </div>
            <div class="ticket-specs__row">
              <dt>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6.5-5.8-6.5-11A6.5 6.5 0 0 1 18.5 10c0 5.2-6.5 11-6.5 11z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="12" cy="10" r="2.3" fill="none" stroke="currentColor" stroke-width="2"/></svg>
                Poli / Layanan
              </dt>
              <dd>{{ $nearestSchedule->poli_layanan }}</dd>
            </div>
            <div class="ticket-specs__row">
              <dt>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8.5 12.3l2.3 2.3 4.7-4.8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Status Jadwal
              </dt>
              <dd><span class="badge badge--scheduled-light">Terjadwal</span></dd>
            </div>
          </dl>
        </div>

        <div class="control-ticket__note">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2.1"/><path d="M12 11v5.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><circle cx="12" cy="7.5" r="1.25" fill="currentColor"/></svg>
          <p><strong>Catatan petugas:</strong> {{ $nearestSchedule->catatan ?: 'Mohon membawa KTP dan kartu atau buku kontrol berobat.' }}</p>
        </div>

        @include('pasien.partials.attendance-confirm', ['schedule' => $nearestSchedule, 'variant' => 'ticket'])

        <div class="control-ticket__actions">
          <a href="{{ route('pasien.jadwal') }}" class="btn btn--surface">
            <span>Lihat Semua Jadwal Kontrol ({{ $upcomingCount }})</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </a>
        </div>
      </article>

      @if ($otherUpcoming->isNotEmpty())
        <div class="upcoming-more" aria-label="Jadwal kontrol mendatang lainnya">
          <h3 class="upcoming-more__title">Jadwal berikutnya yang sudah tercatat</h3>
          <ul class="visit-list">
            @foreach ($otherUpcoming as $item)
              <li class="visit-row">
                <div class="visit-row__date tabular">
                  <span class="visit-row__day">{{ $item->tanggalAngka() }}</span>
                  <span class="visit-row__month">{{ $item->bulanTahunSingkat() }}</span>
                </div>
                <div class="visit-row__main">
                  <p class="visit-row__service">{{ $item->poli_layanan }}</p>
                  <p class="visit-row__time tabular">{{ $item->tanggalLengkap(true) }} · Pukul {{ $item->waktuWib() }}</p>
                  <p class="visit-row__note">{{ $item->catatan ?: '-' }}</p>
                </div>
                <div class="visit-row__status">
                  <span class="badge badge--scheduled">Terjadwal</span>
                </div>
              </li>
            @endforeach
          </ul>
        </div>
      @endif
    @else
      <div class="empty-state">
        <div class="empty-state__icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="15.5" rx="2.5" fill="none" stroke="currentColor" stroke-width="2.1"/><path d="M3.5 10h17M8 3v4M16 3v4" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"/></svg>
        </div>
        <h3 class="empty-state__title">Belum ada jadwal kontrol mendatang</h3>
        <p class="empty-state__desc">Saat ini belum ada jadwal kontrol berikutnya yang tercatat. Petugas administrasi akan mencatat jadwal baru saat kunjungan Anda atau mengirimkan pengingat ke email {{ $patient->email }}.</p>
      </div>
    @endif
  </section>

  <!-- 3. Pemberitahuan Kanal Pengingat Email -->
  <aside class="email-callout" aria-labelledby="judul-info-email">
    <div class="email-callout__icon" aria-hidden="true">
      <svg viewBox="0 0 48 48">
        <rect x="5" y="10" width="38" height="28" rx="5" fill="none" stroke="currentColor" stroke-width="3"/>
        <path d="M7 13.5L24 26l17-12.5" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
    </div>
    <div class="email-callout__content">
      <h2 id="judul-info-email" class="email-callout__title">Pengingat kontrol dikirim langsung ke email Anda</h2>
      <p class="email-callout__text">Petugas administrasi mengirimkan pesan pengingat jadwal kontrol hanya ke alamat email <strong>{{ $patient->email }}</strong>. Silakan periksa kotak masuk atau folder <em>Spam</em> email Anda menjelang hari kontrol. Apabila alamat email Anda berubah, sampaikan kepada petugas saat kunjungan berikutnya.</p>
    </div>
  </aside>

  <!-- 4. Riwayat Kontrol Terakhir -->
  <section id="riwayat-kontrol" class="section-block" aria-labelledby="judul-riwayat">
    <div class="section-head">
      <h2 id="judul-riwayat" class="section-head__title">Riwayat kontrol terakhir</h2>
      <div class="section-head__right">
        <span class="section-head__count tabular">{{ $completedCount }} kunjungan selesai</span>
        <a href="{{ route('pasien.riwayat') }}" class="link-action">
          <span>Semua Riwayat</span>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
      </div>
    </div>

    @if ($recentCompleted->isNotEmpty())
      <ol class="visit-list">
        @foreach ($recentCompleted as $item)
          <li class="visit-row">
            <div class="visit-row__date visit-row__date--past tabular">
              <span class="visit-row__day">{{ $item->tanggalAngka() }}</span>
              <span class="visit-row__month">{{ $item->bulanTahunSingkat() }}</span>
            </div>
            <div class="visit-row__main">
              <p class="visit-row__service">{{ $item->poli_layanan }}</p>
              <p class="visit-row__time tabular">{{ $item->tanggalLengkap(true) }} · Pukul {{ $item->waktuWib() }}</p>
              <p class="visit-row__note">{{ $item->catatan ?: '-' }}</p>
            </div>
            <div class="visit-row__status">
              <span class="badge badge--done">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Selesai
              </span>
            </div>
          </li>
        @endforeach
      </ol>
    @else
      <div class="empty-state">
        <div class="empty-state__icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M9 5H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-3" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"/><rect x="9" y="3" width="6" height="4" rx="1.2" fill="none" stroke="currentColor" stroke-width="2.1"/></svg>
        </div>
        <h3 class="empty-state__title">Belum ada riwayat kontrol selesai</h3>
        <p class="empty-state__desc">Riwayat kunjungan kontrol Anda akan tampil otomatis di sini setelah kunjungan ditandai selesai oleh petugas administrasi.</p>
      </div>
    @endif
  </section>

</main>
@endsection
