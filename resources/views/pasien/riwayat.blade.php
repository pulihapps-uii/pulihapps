@extends('layouts.pasien')

@section('title', 'Riwayat Kontrol')

@section('content')
<main id="konten-utama" class="wrap main-content">

  <section class="page-intro" aria-labelledby="judul-hal-riwayat">
    <div class="page-intro__top">
      <div class="page-intro__copy">
        <h1 id="judul-hal-riwayat" class="page-intro__title">Riwayat Kontrol Sebelumnya</h1>
        <p class="page-intro__desc">Catatan seluruh kunjungan kontrol yang telah selesai dijalani oleh {{ $patient->nama_lengkap }}.</p>
      </div>

      <button type="button" class="btn btn--outline no-print" data-action="print">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M6 9V4h12v5M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          <rect x="6" y="14" width="12" height="6" rx="1" fill="none" stroke="currentColor" stroke-width="2"/>
        </svg>
        <span>Cetak Riwayat</span>
      </button>
    </div>

    <div class="filter-bar">
      @if ($poliCounts->count() > 1)
        <div class="filter-pills" role="group" aria-label="Filter layanan poli">
          <a href="{{ route('pasien.riwayat') }}" class="filter-pill" aria-pressed="{{ $selectedPoli === 'ALL' ? 'true' : 'false' }}" style="text-decoration:none;">
            <span>Semua Layanan</span>
            <span class="filter-pill__num tabular">{{ $totalCompleted }}</span>
          </a>
          @foreach ($poliCounts as $poliName => $count)
            <a href="{{ route('pasien.riwayat', ['poli' => $poliName]) }}" class="filter-pill" aria-pressed="{{ $selectedPoli === $poliName ? 'true' : 'false' }}" style="text-decoration:none;">
              <span>{{ $poliName }}</span>
              <span class="filter-pill__num tabular">{{ $count }}</span>
            </a>
          @endforeach
        </div>
      @endif

      <span class="section-head__count tabular">{{ $totalCompleted }} kunjungan selesai</span>
    </div>
  </section>

  <section class="section-block" aria-label="Daftar riwayat kunjungan kontrol">
    @if ($completedList->isNotEmpty())
      <ol class="visit-list">
        @foreach ($completedList as $item)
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
        <h2 class="empty-state__title">Belum ada riwayat kunjungan kontrol</h2>
        <p class="empty-state__desc">Anda belum memiliki catatan kontrol berstatus selesai. Setelah Anda menjalani kontrol di Puskesmas, riwayatnya akan tercatat otomatis di halaman ini.</p>
      </div>
    @endif
  </section>

</main>
@endsection
