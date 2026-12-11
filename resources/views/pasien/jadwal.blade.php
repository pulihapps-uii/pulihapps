@extends('layouts.pasien')

@section('title', 'Jadwal Kontrol')

@section('content')
<main id="konten-utama" class="wrap main-content">

  @if (session('patient_notice'))
    <div class="patient-flash" role="status">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <p>{{ session('patient_notice') }}</p>
    </div>
  @endif

  <section class="page-intro" aria-labelledby="judul-hal-jadwal">
    <div class="page-intro__top">
      <div class="page-intro__copy">
        <h1 id="judul-hal-jadwal" class="page-intro__title">Jadwal Kontrol Mendatang</h1>
        <p class="page-intro__desc">Daftar jadwal kontrol mendatang milik {{ $patient->nama_lengkap }} di {{ config('pulih.facility.name') }}.</p>
      </div>

      <a href="{{ route('pasien.jadwal.pdf') }}" class="btn btn--outline no-print">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M12 4v11m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span>Unduh Jadwal (PDF)</span>
      </a>
    </div>

    @if ($cancelledCount > 0)
      <div class="filter-pills" role="group" aria-label="Filter status jadwal">
        <a href="{{ route('pasien.jadwal', ['filter' => 'scheduled']) }}" class="filter-pill" aria-pressed="{{ $filter !== 'all' ? 'true' : 'false' }}" style="text-decoration:none;">
          <span>Jadwal Aktif</span>
          <span class="filter-pill__num tabular">{{ $upcomingCount }}</span>
        </a>
        <a href="{{ route('pasien.jadwal', ['filter' => 'all']) }}" class="filter-pill" aria-pressed="{{ $filter === 'all' ? 'true' : 'false' }}" style="text-decoration:none;">
          <span>Termasuk Dibatalkan</span>
          <span class="filter-pill__num tabular">{{ $upcomingCount + $cancelledCount }}</span>
        </a>
      </div>
    @endif
  </section>

  <section class="section-block" aria-label="Rincian jadwal kontrol">
    @if ($nearestSchedule)
      <article class="control-ticket" aria-labelledby="label-kontrol-terdekat">
        <div class="control-ticket__top">
          <h2 id="label-kontrol-terdekat" class="control-ticket__heading">Kunjungan kontrol terdekat Anda</h2>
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
              <dt>Hari &amp; Tanggal</dt>
              <dd class="tabular">{{ $nearestSchedule->tanggalLengkap(true) }}</dd>
            </div>
            <div class="ticket-specs__row">
              <dt>Waktu Kontrol</dt>
              <dd class="tabular">{{ $nearestSchedule->waktuWib() }}</dd>
            </div>
            <div class="ticket-specs__row">
              <dt>Poli / Layanan</dt>
              <dd>{{ $nearestSchedule->poli_layanan }}</dd>
            </div>
            <div class="ticket-specs__row">
              <dt>Status Jadwal</dt>
              <dd><span class="badge badge--scheduled-light">Terjadwal</span></dd>
            </div>
          </dl>
        </div>

        <div class="control-ticket__note">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2.1"/><path d="M12 11v5.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><circle cx="12" cy="7.5" r="1.25" fill="currentColor"/></svg>
          <p><strong>Catatan petugas:</strong> {{ $nearestSchedule->catatan ?: 'Mohon membawa KTP dan kartu kontrol berobat.' }}</p>
        </div>

        @include('pasien.partials.attendance-confirm', ['schedule' => $nearestSchedule, 'variant' => 'ticket'])
      </article>
    @elseif ($filter !== 'all')
      <div class="empty-state">
        <div class="empty-state__icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="15.5" rx="2.5" fill="none" stroke="currentColor" stroke-width="2.1"/><path d="M3.5 10h17M8 3v4M16 3v4" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"/></svg>
        </div>
        <h2 class="empty-state__title">Belum ada jadwal kontrol mendatang</h2>
        <p class="empty-state__desc">Saat ini belum ada jadwal kontrol aktif atas nama {{ $patient->nama_lengkap }}. Silakan periksa email {{ $patient->email }} atau tanyakan ke loket administrasi Puskesmas.</p>
      </div>
    @endif

    @php
      $extraList = $otherUpcoming;
      if ($filter === 'all') {
        $extraList = $otherUpcoming->concat($cancelled);
      }
    @endphp

    @if ($extraList->isNotEmpty())
      <div class="upcoming-more">
        <h2 class="section-head__title" style="margin-bottom:1rem;">
          {{ $filter === 'all' ? 'Jadwal lainnya & jadwal yang disesuaikan' : 'Jadwal kontrol berikutnya' }}
        </h2>
        <ul class="visit-list">
          @foreach ($extraList as $item)
            <li class="visit-row {{ $item->status === 'cancelled' ? 'visit-row--cancelled' : '' }}">
              <div class="visit-row__date {{ $item->status === 'cancelled' ? 'visit-row__date--cancelled' : '' }} tabular">
                <span class="visit-row__day">{{ $item->tanggalAngka() }}</span>
                <span class="visit-row__month">{{ $item->bulanTahunSingkat() }}</span>
              </div>
              <div class="visit-row__main">
                <p class="visit-row__service">{{ $item->poli_layanan }}</p>
                <p class="visit-row__time tabular">{{ $item->tanggalLengkap(true) }} · Pukul {{ $item->waktuWib() }}</p>
                <p class="visit-row__note">{{ $item->catatan ?: '-' }}</p>
                @if ($item->status === 'scheduled')
                  @include('pasien.partials.attendance-confirm', ['schedule' => $item, 'variant' => 'row'])
                @endif
              </div>
              <div class="visit-row__status">
                @if ($item->status === 'cancelled')
                  <span class="badge badge--cancelled">Dibatalkan</span>
                @else
                  <span class="badge badge--scheduled">Terjadwal</span>
                @endif
              </div>
            </li>
          @endforeach
        </ul>
      </div>
    @endif
  </section>

  <section class="prep-box" aria-labelledby="judul-persiapan">
    <h2 id="judul-persiapan" class="prep-box__title">Hal yang perlu disiapkan saat datang kontrol</h2>
    <ul class="prep-list">
      <li class="prep-list__item">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span>Hadir sekitar 15 menit sebelum waktu kontrol yang tertera.</span>
      </li>
      <li class="prep-list__item">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span>Membawa KTP asli serta kartu atau buku kontrol berobat Puskesmas.</span>
      </li>
      <li class="prep-list__item">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span>Membawa kemasan obat rutin yang sedang dikonsumsi bila ada.</span>
      </li>
      <li class="prep-list__item">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span>Hubungi loket administrasi bila berhalangan hadir pada tanggal tersebut.</span>
      </li>
    </ul>
  </section>

  <aside class="email-callout" aria-labelledby="judul-info-email">
    <div class="email-callout__icon" aria-hidden="true">
      <svg viewBox="0 0 48 48">
        <rect x="5" y="10" width="38" height="28" rx="5" fill="none" stroke="currentColor" stroke-width="3"/>
        <path d="M7 13.5L24 26l17-12.5" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
    </div>
    <div class="email-callout__content">
      <h2 id="judul-info-email" class="email-callout__title">Pengingat jadwal dikirim melalui email</h2>
      <p class="email-callout__text">Pesan pengingat untuk jadwal di atas dikirim langsung oleh petugas ke <strong>{{ $patient->email }}</strong>. Perubahan atau penambahan jadwal dilakukan oleh petugas administrasi Puskesmas.</p>
    </div>
  </aside>

</main>
@endsection
