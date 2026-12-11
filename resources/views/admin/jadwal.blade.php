@extends('layouts.admin')

@section('title', 'Kelola Jadwal & Riwayat Kontrol')
@section('topbar_label', 'Modul Jadwal & Riwayat Kunjungan')

@section('content')
<div class="page-header">
  <div>
    <h1 class="page-header__title">Kelola Jadwal &amp; Riwayat Kontrol</h1>
    <p class="page-header__desc">Tambahkan jadwal kontrol berikutnya, jadwalkan ulang pasien yang berhalangan hadir, atau tandai jadwal <strong>Selesai</strong> agar masuk ke Riwayat Kontrol pasien.</p>
  </div>
</div>

@if (session('rescheduled_schedule_id'))
  @php $reschedObj = \App\Models\ControlSchedule::with('patient')->find(session('rescheduled_schedule_id')); @endphp
  @if ($reschedObj)
    <div class="callout callout--success">
      <div>
        <p class="callout__title">Jadwal Baru Berhasil Disimpan untuk {{ $reschedObj->patient->nama_lengkap }}</p>
        <p class="callout__desc">Jadwal baru: <strong>{{ $reschedObj->tanggalLengkap(true) }} pukul {{ $reschedObj->waktuWib() }}</strong> ({{ $reschedObj->poli_layanan }}). Segera kirim email jadwal terbaru agar pasien menerima pemberitahuan.</p>
        <div class="btn-row" style="margin-top:0.75rem;">
          <a href="{{ route('admin.reminder.index', ['pasien' => $reschedObj->id_pasien, 'jadwal' => $reschedObj->id]) }}" class="btn btn--sm btn--primary">Kirim Email Jadwal Baru ke Pasien</a>
        </div>
      </div>
    </div>
  @endif
@endif

@if ($reschedulingSchedule)
  <section class="panel" aria-labelledby="reschedule-form-title" style="border:2px solid #0077B6;">
    <div class="panel__head" style="background:#FFF4D6;">
      <div>
        <h2 id="reschedule-form-title" class="panel__title">Jadwalkan Ulang — {{ $reschedulingSchedule->patient->nama_lengkap }}</h2>
        <p class="panel__sub" style="color:#5A3C00;">
          Jadwal sebelumnya: <strong>{{ $reschedulingSchedule->tanggalLengkap(true) }} ({{ $reschedulingSchedule->waktuWib() }})</strong>
          @if ($reschedulingSchedule->alasan_tidak_hadir)
            · Alasan berhalangan hadir: <strong>"{{ $reschedulingSchedule->alasan_tidak_hadir }}"</strong>
          @endif
        </p>
      </div>
    </div>
    <div class="panel__body">
      <form method="POST" action="{{ route('admin.jadwal.reschedule', $reschedulingSchedule) }}">
        @csrf
        @method('PATCH')
        <div class="form-grid form-grid--3col">
          <div class="form-field">
            <label for="resched-date" class="form-label">Tanggal Kontrol Baru *</label>
            <input type="date" id="resched-date" name="tanggal_kontrol" class="form-input tabular" value="{{ old('tanggal_kontrol', $reschedulingSchedule->tanggal_kontrol->addDays(7)->format('Y-m-d')) }}" required>
          </div>
          <div class="form-field">
            <label for="resched-time" class="form-label">Waktu Kontrol Baru (WIB) *</label>
            <input type="time" id="resched-time" name="waktu_kontrol" class="form-input tabular" value="{{ old('waktu_kontrol', $reschedulingSchedule->waktuInput()) }}" required>
          </div>
          <div class="form-field">
            <label for="resched-poli" class="form-label">Poli / Layanan *</label>
            <select id="resched-poli" name="poli_layanan" class="form-select" required>
              @foreach (['Poli Penyakit Dalam (PTM)', 'Poli Lansia & PTM', 'Poli Umum', 'Poli Umum — Registrasi Kontrol Awal'] as $poli)
                <option value="{{ $poli }}" @selected(old('poli_layanan', $reschedulingSchedule->poli_layanan) === $poli)>{{ $poli }}</option>
              @endforeach
            </select>
          </div>
          <div class="form-field form-field--full">
            <label for="resched-note" class="form-label">Catatan Penyesuaian Jadwal</label>
            <input type="text" id="resched-note" name="catatan" class="form-input" value="{{ old('catatan', 'Jadwal kontrol telah disesuaikan ulang oleh petugas administrasi. Mohon membawa KTP dan buku kontrol.') }}">
          </div>
        </div>
        <div class="btn-row" style="margin-top:1.15rem;">
          <button type="submit" class="btn btn--primary">Simpan Jadwal Baru</button>
          <a href="{{ route('admin.jadwal.index') }}" class="btn btn--outline">Batal</a>
        </div>
      </form>
    </div>
  </section>
@endif

<section class="panel" aria-labelledby="schedule-form-title">
  <div class="panel__head">
    <div>
      <h2 id="schedule-form-title" class="panel__title">
        {{ $editingSchedule ? 'Ubah Jadwal Kontrol #'.$editingSchedule->id : 'Tambah Jadwal Kontrol Baru' }}
      </h2>
      <p class="panel__sub">Status <em>Terjadwal</em> tampil di Jadwal Kontrol pasien; status <em>Selesai</em> tampil di Riwayat Kontrol pasien.</p>
    </div>
  </div>
  <div class="panel__body">
    @if ($errors->any())
      <div class="callout callout--error" role="alert" style="margin-bottom:1rem;">
        <div>
          <p class="callout__title">Validasi gagal</p>
          <p class="callout__desc">{{ $errors->first() }}</p>
        </div>
      </div>
    @endif

    <form method="POST" action="{{ $editingSchedule ? route('admin.jadwal.update', $editingSchedule) : route('admin.jadwal.store') }}">
      @csrf
      @if ($editingSchedule)
        @method('PUT')
      @endif

      <div class="form-grid form-grid--3col">
        <div class="form-field">
          <label for="sched-patient" class="form-label">Pasien *</label>
          @php $chosenPid = old('id_pasien', $editingSchedule?->id_pasien ?? $preselectPatientId); @endphp
          <select id="sched-patient" name="id_pasien" class="form-select" required>
            <option value="">-- Pilih Pasien Terdaftar --</option>
            @foreach ($patients as $pt)
              <option value="{{ $pt->id }}" @selected((string) $chosenPid === (string) $pt->id)>{{ $pt->nama_lengkap }} — NIK {{ $pt->nik }}</option>
            @endforeach
          </select>
        </div>

        <div class="form-field">
          <label for="sched-date" class="form-label">Tanggal Kontrol *</label>
          <input type="date" id="sched-date" name="tanggal_kontrol" class="form-input tabular" value="{{ old('tanggal_kontrol', $editingSchedule?->tanggal_kontrol?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required>
        </div>

        <div class="form-field">
          <label for="sched-time" class="form-label">Waktu Kontrol (WIB) *</label>
          <input type="time" id="sched-time" name="waktu_kontrol" class="form-input tabular" value="{{ old('waktu_kontrol', $editingSchedule?->waktuInput() ?? '08:00') }}" required>
        </div>

        <div class="form-field">
          <label for="sched-poli" class="form-label">Poli / Layanan *</label>
          @php $chosenPoli = old('poli_layanan', $editingSchedule?->poli_layanan ?? 'Poli Penyakit Dalam (PTM)'); @endphp
          <select id="sched-poli" name="poli_layanan" class="form-select" required>
            @foreach (['Poli Penyakit Dalam (PTM)', 'Poli Lansia & PTM', 'Poli Umum', 'Poli Umum — Registrasi Kontrol Awal'] as $poli)
              <option value="{{ $poli }}" @selected($chosenPoli === $poli)>{{ $poli }}</option>
            @endforeach
          </select>
        </div>

        <div class="form-field">
          <label for="sched-status" class="form-label">Status Kunjungan *</label>
          @php $chosenStatus = old('status', $editingSchedule?->status ?? 'scheduled'); @endphp
          <select id="sched-status" name="status" class="form-select" required>
            <option value="scheduled" @selected($chosenStatus === 'scheduled')>Terjadwal (Jadwal Mendatang)</option>
            <option value="completed" @selected($chosenStatus === 'completed')>Selesai (Masuk Riwayat Kontrol)</option>
            <option value="cancelled" @selected($chosenStatus === 'cancelled')>Dibatalkan / Dijadwalkan Ulang</option>
          </select>
        </div>

        <div class="form-field">
          <label for="sched-note" class="form-label">Catatan Singkat Petugas</label>
          <input type="text" id="sched-note" name="catatan" class="form-input" value="{{ old('catatan', $editingSchedule?->catatan) }}" placeholder="Contoh: Bawa KTP &amp; buku kontrol (tanpa data lab sensitif)">
        </div>
      </div>

      <div class="btn-row" style="margin-top:1.15rem;">
        <button type="submit" class="btn btn--primary">{{ $editingSchedule ? 'Simpan Perubahan Jadwal' : 'Simpan Jadwal Kontrol' }}</button>
        @if ($editingSchedule)
          <a href="{{ route('admin.jadwal.index') }}" class="btn btn--outline">Batal Ubah</a>
        @endif
      </div>
    </form>
  </div>
</section>

<section id="jadwal-list-panel" class="panel" data-ajax-panel aria-labelledby="judul-tabel-jadwal">
  <div class="panel__head">
    <h2 id="judul-tabel-jadwal" class="panel__title">Daftar Jadwal &amp; Riwayat Kunjungan</h2>
  </div>

  <div class="toolbar">
    <div class="tab-strip" role="group" aria-label="Filter kategori jadwal">
      <a href="{{ route('admin.jadwal.index', ['tab' => 'ALL', 'q' => $search]) }}" class="tab-btn" aria-pressed="{{ $tab === 'ALL' ? 'true' : 'false' }}" style="text-decoration:none;">
        Semua (<span class="tabular">{{ $tabCounts['ALL'] }}</span>)
      </a>
      <a href="{{ route('admin.jadwal.index', ['tab' => 'reschedule', 'q' => $search]) }}" class="tab-btn" aria-pressed="{{ $tab === 'reschedule' ? 'true' : 'false' }}" style="text-decoration:none;">
        Perlu Dijadwalkan Ulang (<span class="tabular">{{ $tabCounts['reschedule'] }}</span>)
      </a>
      <a href="{{ route('admin.jadwal.index', ['tab' => 'scheduled', 'q' => $search]) }}" class="tab-btn" aria-pressed="{{ $tab === 'scheduled' ? 'true' : 'false' }}" style="text-decoration:none;">
        Jadwal Mendatang (<span class="tabular">{{ $tabCounts['scheduled'] }}</span>)
      </a>
      <a href="{{ route('admin.jadwal.index', ['tab' => 'completed', 'q' => $search]) }}" class="tab-btn" aria-pressed="{{ $tab === 'completed' ? 'true' : 'false' }}" style="text-decoration:none;">
        Riwayat Selesai (<span class="tabular">{{ $tabCounts['completed'] }}</span>)
      </a>
      <a href="{{ route('admin.jadwal.index', ['tab' => 'cancelled', 'q' => $search]) }}" class="tab-btn" aria-pressed="{{ $tab === 'cancelled' ? 'true' : 'false' }}" style="text-decoration:none;">
        Dibatalkan (<span class="tabular">{{ $tabCounts['cancelled'] }}</span>)
      </a>
    </div>

    <form method="GET" action="{{ route('admin.jadwal.index') }}" class="toolbar__search" style="display:flex;gap:0.45rem;">
      <input type="hidden" name="tab" value="{{ $tab }}">
      <input type="search" name="q" value="{{ $search }}" class="form-input" placeholder="Cari nama pasien, poli, catatan...">
      <button type="submit" class="btn btn--outline">Cari</button>
    </form>
  </div>

  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th>Pasien</th>
          <th>Tanggal &amp; Jam</th>
          <th>Poli / Layanan</th>
          <th class="col-center">Status &amp; Konfirmasi</th>
          <th>Catatan Singkat</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($schedules as $sc)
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
                @if ($sc->status === 'scheduled')
                  @if ($sc->konfirmasi_pasien === 'tidak_hadir')
                    <span class="badge badge--warn">Berhalangan Hadir</span>
                    @if ($sc->alasan_tidak_hadir)
                      <div class="cell-error">Alasan: {{ $sc->alasan_tidak_hadir }}</div>
                    @endif
                  @elseif ($sc->konfirmasi_pasien === 'hadir')
                    <span class="badge badge--done">Pasien Bisa Hadir</span>
                  @else
                    <span class="badge badge--scheduled">Jadwal Mendatang</span>
                    <div class="cell-sub">Belum konfirmasi</div>
                  @endif
                @elseif ($sc->status === 'completed')
                  <span class="badge badge--done">Selesai (Riwayat)</span>
                @else
                  <span class="badge badge--cancelled">Dibatalkan</span>
                @endif
              </div>
            </td>
            <td><div class="cell-sub">{{ $sc->catatan ?: '-' }}</div></td>
            <td class="cell-actions">
              <div class="cell-actions__group">
                @if ($sc->status === 'scheduled')
                  @if ($sc->konfirmasi_pasien === 'tidak_hadir')
                    <a href="{{ route('admin.jadwal.index', ['reschedule' => $sc->id]) }}" class="btn btn--sm btn--primary">Jadwalkan Ulang</a>
                  @else
                    <form method="POST" action="{{ route('admin.jadwal.complete', $sc) }}" data-ajax-action data-toast-msg="Jadwal ditandai Selesai dan otomatis pindah ke Riwayat Kontrol pasien.">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="btn btn--sm btn--success-soft">Tandai Selesai</button>
                    </form>
                  @endif
                  <a href="{{ route('admin.reminder.index', ['pasien' => $sc->id_pasien, 'jadwal' => $sc->id]) }}" class="btn btn--sm btn--outline">Reminder</a>
                @endif
                <a href="{{ route('admin.jadwal.index', ['edit' => $sc->id]) }}" class="btn btn--sm btn--outline">Ubah</a>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="table-empty">Tidak ada jadwal atau riwayat kontrol pada kategori ini.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
@endsection
