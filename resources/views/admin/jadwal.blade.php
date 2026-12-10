@extends('layouts.admin')

@section('title', 'Kelola Jadwal & Riwayat Kontrol')
@section('topbar_label', 'Modul Jadwal & Riwayat Kunjungan')

@section('content')
<div class="page-header">
  <div>
    <h1 class="page-header__title">Kelola Jadwal &amp; Riwayat Kontrol</h1>
    <p class="page-header__desc">Tambahkan jadwal kontrol berikutnya atau tandai jadwal menjadi <strong>Selesai</strong> agar otomatis masuk ke halaman Riwayat Kontrol pasien.</p>
  </div>
</div>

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

<section class="panel" aria-labelledby="judul-tabel-jadwal">
  <div class="panel__head">
    <h2 id="judul-tabel-jadwal" class="panel__title">Daftar Jadwal &amp; Riwayat Kunjungan</h2>
  </div>

  <div class="toolbar">
    <div class="tab-strip" role="group" aria-label="Filter kategori jadwal">
      <a href="{{ route('admin.jadwal.index', ['tab' => 'ALL', 'q' => $search]) }}" class="tab-btn" aria-pressed="{{ $tab === 'ALL' ? 'true' : 'false' }}" style="text-decoration:none;">
        Semua (<span class="tabular">{{ $tabCounts['ALL'] }}</span>)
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
          <th>Status</th>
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
            <td>
              @if ($sc->status === 'scheduled')
                <span class="badge badge--scheduled">Jadwal Mendatang</span>
              @elseif ($sc->status === 'completed')
                <span class="badge badge--done">Selesai (Riwayat)</span>
              @else
                <span class="badge badge--cancelled">Dibatalkan</span>
              @endif
            </td>
            <td><div class="cell-sub">{{ $sc->catatan ?: '-' }}</div></td>
            <td class="cell-actions">
              @if ($sc->status === 'scheduled')
                <form method="POST" action="{{ route('admin.jadwal.complete', $sc) }}">
                  @csrf
                  @method('PATCH')
                  <button type="submit" class="btn btn--sm btn--success-soft">Tandai Selesai</button>
                </form>
                <a href="{{ route('admin.reminder.index', ['pasien' => $sc->id_pasien, 'jadwal' => $sc->id]) }}" class="btn btn--sm btn--outline">Reminder</a>
              @endif
              <a href="{{ route('admin.jadwal.index', ['edit' => $sc->id]) }}" class="btn btn--sm btn--outline">Ubah</a>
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
