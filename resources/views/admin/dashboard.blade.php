@extends('layouts.admin')

@section('title', 'Dashboard Administrasi')
@section('topbar_label', 'Operasional Loket PTM')

@section('content')
<script id="emailjs-config" type="application/json">@json($emailjsConfig)</script>
<div class="page-header">
  <div>
    <h1 class="page-header__title">Dashboard Administrasi</h1>
    <p class="page-header__desc">Ringkasan operasional registrasi pasien PTM, jadwal kontrol mendatang, dan keterkiriman pengingat email.</p>
  </div>
  <div class="btn-row">
    <a href="{{ route('admin.pasien.index', ['aksi' => 'baru']) }}" class="btn btn--primary">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>
      <span>Registrasi Pasien Baru</span>
    </a>
    <a href="{{ route('admin.jadwal.index') }}" class="btn btn--outline">Tambah Jadwal</a>
    <a href="{{ route('admin.reminder.index') }}" class="btn btn--outline">Kirim Reminder Email</a>
  </div>
</div>

<section class="summary-strip" aria-label="Ringkasan indikator layanan">
  <div class="summary-cell">
    <p class="summary-cell__label">Akun Pasien Aktif</p>
    <p class="summary-cell__value tabular">{{ $stats['active_accounts'] }}</p>
    <p class="summary-cell__sub">Dari {{ $stats['total_patients'] }} pasien terdaftar (akun otomatis)</p>
  </div>
  <div class="summary-cell">
    <p class="summary-cell__label">Jadwal Kontrol Mendatang</p>
    <p class="summary-cell__value tabular">{{ $stats['upcoming_count'] }}</p>
    <p class="summary-cell__sub">Berstatus terjadwal (scheduled)</p>
  </div>
  <div class="summary-cell">
    <p class="summary-cell__label">Kunjungan Selesai</p>
    <p class="summary-cell__value tabular">{{ $stats['completed_count'] }}</p>
    <p class="summary-cell__sub">Tercatat di Riwayat Kontrol pasien</p>
  </div>
  <div class="summary-cell">
    <p class="summary-cell__label">Keberhasilan Email Reminder</p>
    <p class="summary-cell__value tabular">{{ $stats['sent_rate'] }}%</p>
    <p class="summary-cell__sub tabular">{{ $stats['sent_reminders'] }} terkirim · {{ $stats['failed_reminders'] }} gagal (Target KPI ≥95%)</p>
  </div>
</section>

@if ($rescheduleRequests->isNotEmpty())
  <section class="callout callout--warn" role="region" aria-label="Permintaan jadwalkan ulang pasien">
    <div style="width:100%;">
      <p class="callout__title">{{ $rescheduleRequests->count() }} Pasien Mengabarkan Berhalangan Hadir — Perlu Dijadwalkan Ulang</p>
      <div style="display:grid;gap:0.6rem;margin-top:0.65rem;">
        @foreach ($rescheduleRequests as $req)
          <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:0.6rem;padding:0.65rem 0.85rem;background:#FFFFFF;border:1px solid #ECCB78;border-radius:8px;">
            <div>
              <strong>{{ $req->patient->nama_lengkap }}</strong> · Jadwal semula: <span class="tabular">{{ $req->tanggalLengkap(true) }} ({{ $req->waktuWib() }})</span>
              @if ($req->alasan_tidak_hadir)
                <div class="cell-sub" style="color:#5A3C00;">Alasan pasien: "{{ $req->alasan_tidak_hadir }}"</div>
              @endif
            </div>
            <a href="{{ route('admin.jadwal.index', ['reschedule' => $req->id]) }}" class="btn btn--sm btn--primary">Jadwalkan Ulang</a>
          </div>
        @endforeach
      </div>
    </div>
  </section>
@endif

<section class="panel" aria-labelledby="judul-dash-jadwal">
  <div class="panel__head">
    <div>
      <h2 id="judul-dash-jadwal" class="panel__title">Jadwal Kontrol Terdekat</h2>
      <p class="panel__sub">Kirim pengingat email ke pasien atau tandai selesai setelah pasien hadir kontrol.</p>
    </div>
    <a href="{{ route('admin.jadwal.index') }}" class="btn btn--sm btn--outline">Kelola Semua Jadwal</a>
  </div>
  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th>Pasien &amp; Email</th>
          <th>Tanggal &amp; Waktu</th>
          <th>Poli / Layanan</th>
          <th class="col-center">Status</th>
          <th>Tindakan Cepat</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($upcomingSchedules as $sc)
          <tr>
            <td>
              <div class="cell-primary">{{ $sc->patient->nama_lengkap }}</div>
              <div class="cell-sub">{{ $sc->patient->email }}</div>
            </td>
            <td class="tabular">
              <div class="cell-primary">{{ $sc->tanggalLengkap(true) }}</div>
              <div class="cell-sub">Pukul {{ $sc->waktuWib() }}</div>
            </td>
            <td>{{ $sc->poli_layanan }}</td>
            <td class="col-center">
              <div class="status-stack">
                @if ($sc->konfirmasi_pasien === 'tidak_hadir')
                  <span class="badge badge--warn">Berhalangan Hadir</span>
                  @if ($sc->alasan_tidak_hadir)
                    <div class="cell-sub">{{ $sc->alasan_tidak_hadir }}</div>
                  @endif
                @elseif ($sc->konfirmasi_pasien === 'hadir')
                  <span class="badge badge--done">Pasien Hadir</span>
                @else
                  <span class="badge badge--scheduled">Terjadwal</span>
                @endif
              </div>
            </td>
            <td class="cell-actions">
              <div class="cell-actions__group">
                @if ($sc->konfirmasi_pasien === 'tidak_hadir')
                  <a href="{{ route('admin.jadwal.index', ['reschedule' => $sc->id]) }}" class="btn btn--sm btn--primary">Jadwalkan Ulang</a>
                @else
                  <a href="{{ route('admin.reminder.index', ['pasien' => $sc->id_pasien, 'jadwal' => $sc->id]) }}" class="btn btn--sm btn--outline">Kirim Email</a>
                  <form method="POST" action="{{ route('admin.jadwal.complete', $sc) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn--sm btn--success-soft">Tandai Selesai</button>
                  </form>
                @endif
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="5" class="table-empty">Belum ada jadwal kontrol mendatang.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>

<section class="panel" aria-labelledby="judul-dash-reminder">
  <div class="panel__head">
    <div>
      <h2 id="judul-dash-reminder" class="panel__title">Status Pengiriman Email Reminder Terakhir</h2>
      <p class="panel__sub">Pantau pengiriman berstatus gagal untuk segera dikirim ulang.</p>
    </div>
    <a href="{{ route('admin.reminder.index') }}" class="btn btn--sm btn--outline">Buka Log Reminder</a>
  </div>
  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th>Pasien &amp; Tujuan</th>
          <th>Subjek Pengingat</th>
          <th>Waktu Kirim</th>
          <th class="col-center">Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($recentReminders as $rm)
          <tr>
            <td>
              <div class="cell-primary">{{ $rm->patient->nama_lengkap }}</div>
              <div class="cell-sub">{{ $rm->email_tujuan }}</div>
            </td>
            <td>{{ $rm->subjek }}</td>
            <td class="tabular">{{ ($rm->dikirim_pada ?? $rm->created_at)?->locale('id')->translatedFormat('j M Y · H.i') }} WIB</td>
            <td class="col-center">
              @if ($rm->status_kirim === 'sent')
                <span class="badge badge--done">Terkirim</span>
              @elseif ($rm->status_kirim === 'failed')
                <span class="badge badge--failed">Gagal</span>
              @else
                <span class="badge badge--scheduled">Antrean</span>
              @endif
            </td>
            <td class="cell-actions">
              <div class="cell-actions__group">
                @if ($rm->status_kirim === 'failed')
                  <form method="POST" action="{{ route('admin.reminder.retry', $rm) }}" data-emailjs-retry>
                    @csrf
                    <button type="submit" class="btn btn--sm btn--primary">Kirim Ulang</button>
                  </form>
                @endif
                <a href="{{ route('admin.reminder.preview', $rm) }}" target="_blank" rel="noopener" class="btn btn--sm btn--outline">Lihat Slip</a>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="5" class="table-empty">Belum ada catatan pengiriman email reminder.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
@endsection
