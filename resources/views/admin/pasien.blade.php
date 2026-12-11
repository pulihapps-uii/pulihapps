@extends('layouts.admin')

@section('title', 'Data & Registrasi Pasien')
@section('topbar_label', 'Modul Registrasi & Akun Pasien')

@section('content')
<div class="page-header">
  <div>
    <h1 class="page-header__title">Data &amp; Registrasi Awal Pasien</h1>
    <p class="page-header__desc">Catat data pasien pada saat kontrol awal. Begitu disimpan ke MySQL, akun pasien berstatus <strong>Aktif</strong> terbuat otomatis untuk login Nama Lengkap + Tanggal Lahir.</p>
  </div>
  <button type="button" id="btn-toggle-patient-form" class="btn btn--primary">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>
    <span>Registrasi Pasien Baru</span>
  </button>
</div>

@if (session('auto_created_patient_id'))
  @php $newPt = \App\Models\Patient::find(session('auto_created_patient_id')); @endphp
  @if ($newPt)
    <div class="callout callout--success">
      <div>
        <p class="callout__title">Data Tersimpan &amp; Akun Pasien Otomatis Aktif</p>
        <p class="callout__desc">Akun untuk <strong>{{ $newPt->nama_lengkap }}</strong> (Lahir: <strong>{{ $newPt->tanggalLahirIndonesia() }}</strong>) kini aktif di tabel <code>patient_accounts</code>. Pasien sudah dapat masuk ke Portal Pasien menggunakan Nama Lengkap &amp; Tanggal Lahir.</p>
        <div class="btn-row" style="margin-top:0.75rem;">
          <a href="{{ route('admin.jadwal.index', ['pasien' => $newPt->id]) }}" class="btn btn--sm btn--primary">Tambah Jadwal Kontrol Pertama</a>
          <a href="{{ route('admin.reminder.index', ['pasien' => $newPt->id]) }}" class="btn btn--sm btn--outline">Kirim Email Pengingat</a>
        </div>
      </div>
    </div>
  @endif
@endif

<section id="patient-form-panel" class="panel" aria-labelledby="patient-form-title" @if(! $openForm) hidden @endif>
  <div class="panel__head">
    <div>
      <h2 id="patient-form-title" class="panel__title">
        {{ $editingPatient ? 'Perbarui Data Pasien — '.$editingPatient->nama_lengkap : 'Registrasi Awal Pasien Baru (Auto-Create Akun)' }}
      </h2>
      <p class="panel__sub">Sistem memvalidasi NIK 16 digit serta mencegah duplikasi NIK dan alamat email.</p>
    </div>
  </div>
  <div class="panel__body">
    @if ($errors->any())
      <div class="callout callout--error" role="alert" style="margin-bottom:1rem;">
        <div>
          <p class="callout__title">Mohon periksa isian formulir</p>
          <p class="callout__desc">{{ $errors->first() }}</p>
        </div>
      </div>
    @endif

    <form method="POST" action="{{ $editingPatient ? route('admin.pasien.update', $editingPatient) : route('admin.pasien.store') }}">
      @csrf
      @if ($editingPatient)
        @method('PUT')
      @endif

      <div class="form-grid form-grid--3col">
        <div class="form-field">
          <label for="reg-nama" class="form-label">Nama Lengkap (Sesuai KTP) *</label>
          <input type="text" id="reg-nama" name="nama_lengkap" class="form-input" value="{{ old('nama_lengkap', $editingPatient?->nama_lengkap) }}" placeholder="Contoh: Ahmad Dahlan" required>
        </div>

        <div class="form-field">
          <label for="reg-dob" class="form-label">Tanggal Lahir *</label>
          <input type="date" id="reg-dob" name="tanggal_lahir" class="form-input tabular" value="{{ old('tanggal_lahir', $editingPatient?->tanggal_lahir?->format('Y-m-d')) }}" required>
        </div>

        <div class="form-field">
          <label for="reg-nik" class="form-label">NIK (16 Digit Angka) *</label>
          <input type="text" id="reg-nik" name="nik" class="form-input tabular" inputmode="numeric" maxlength="16" value="{{ old('nik', $editingPatient?->nik) }}" placeholder="327601xxxxxxxxxx" required>
        </div>

        <div class="form-field">
          <label for="reg-email" class="form-label">Email Pasien (Penerima Reminder) *</label>
          <input type="email" id="reg-email" name="email" class="form-input" value="{{ old('email', $editingPatient?->email) }}" placeholder="nama.pasien@gmail.com" required>
        </div>

        <div class="form-field">
          <label for="reg-hp" class="form-label">Nomor HP / Telepon *</label>
          <input type="tel" id="reg-hp" name="no_hp" class="form-input tabular" value="{{ old('no_hp', $editingPatient?->no_hp) }}" placeholder="0812xxxxxxxx" required>
        </div>

        <div class="form-field">
          <label for="reg-catatan" class="form-label">Catatan Administrasi (Opsional)</label>
          <input type="text" id="reg-catatan" name="catatan_admin" class="form-input" value="{{ old('catatan_admin', $editingPatient?->catatan_admin) }}" placeholder="Keterangan pendamping keluarga / catatan loket">
        </div>

        <div class="form-field form-field--full">
          <label for="reg-alamat" class="form-label">Alamat Lengkap *</label>
          <input type="text" id="reg-alamat" name="alamat" class="form-input" value="{{ old('alamat', $editingPatient?->alamat) }}" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan" required>
        </div>
      </div>

      <div class="btn-row" style="margin-top:1.25rem;">
        <button type="submit" class="btn btn--primary">{{ $editingPatient ? 'Simpan Perubahan Data' : 'Simpan & Aktifkan Akun Pasien' }}</button>
        @if ($editingPatient)
          <a href="{{ route('admin.pasien.index') }}" class="btn btn--outline">Batal</a>
        @else
          <button type="button" id="btn-cancel-patient-form" class="btn btn--outline">Batal</button>
        @endif
      </div>
    </form>
  </div>
</section>

<section class="panel" aria-labelledby="judul-daftar-pasien">
  <div class="panel__head">
    <div>
      <h2 id="judul-daftar-pasien" class="panel__title">Daftar Pasien Terdaftar</h2>
      <p class="panel__sub">Menampilkan {{ $patients->count() }} dari {{ $totalPatients }} pasien di database MySQL.</p>
    </div>
  </div>

  <form method="GET" action="{{ route('admin.pasien.index') }}" class="toolbar">
    <div class="toolbar__search">
      <label for="search-patient" class="skip-link">Cari nama, NIK, atau email pasien</label>
      <input type="search" id="search-patient" name="q" value="{{ $search }}" class="form-input" placeholder="Cari Nama Lengkap, NIK, Email, atau No. HP...">
    </div>

    <div class="btn-row">
      <select name="status" class="form-select" aria-label="Filter status akun">
        <option value="ALL" @selected($statusFilter === 'ALL')>Semua Status Akun</option>
        <option value="active" @selected($statusFilter === 'active')>Akun Aktif</option>
        <option value="inactive" @selected($statusFilter === 'inactive')>Akun Nonaktif</option>
      </select>
      <button type="submit" class="btn btn--outline">Terapkan</button>
      @if ($search !== '' || $statusFilter !== 'ALL')
        <a href="{{ route('admin.pasien.index') }}" class="btn btn--ghost">Reset</a>
      @endif
    </div>
  </form>

  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th>Nama Lengkap &amp; Tgl Lahir</th>
          <th>NIK</th>
          <th>Email &amp; No. HP</th>
          <th class="col-center">Status Akun</th>
          <th>Alamat &amp; Catatan</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($patients as $p)
          @php $isActive = $p->account?->isActive(); @endphp
          <tr>
            <td>
              <div class="cell-primary">{{ $p->nama_lengkap }}</div>
              <div class="cell-sub tabular">Lahir: {{ $p->tanggalLahirIndonesia() }}</div>
            </td>
            <td class="tabular">{{ $p->nik }}</td>
            <td>
              <div class="cell-primary">{{ $p->email }}</div>
              <div class="cell-sub tabular">{{ $p->no_hp }}</div>
            </td>
            <td class="col-center">
              <div class="status-stack">
                @if ($isActive)
                  <span class="badge badge--done">Aktif (Auto)</span>
                @else
                  <span class="badge badge--cancelled">Nonaktif</span>
                @endif
                <div class="cell-sub tabular">Jadwal aktif: {{ $p->scheduled_count }}</div>
              </div>
            </td>
            <td>
              <div class="cell-sub">{{ $p->alamat }}</div>
              @if ($p->catatan_admin)
                <div class="cell-note">{{ $p->catatan_admin }}</div>
              @endif
            </td>
            <td class="cell-actions">
              <div class="cell-actions__group">
                <a href="{{ route('admin.jadwal.index', ['pasien' => $p->id]) }}" class="btn btn--sm btn--primary">+ Jadwal</a>
                <a href="{{ route('admin.reminder.index', ['pasien' => $p->id]) }}" class="btn btn--sm btn--outline">Email</a>
                <a href="{{ route('admin.pasien.index', ['edit' => $p->id]) }}" class="btn btn--sm btn--outline">Ubah</a>
                <form method="POST" action="{{ route('admin.pasien.toggle', $p) }}">
                  @csrf
                  @method('PATCH')
                  <button type="submit" class="btn btn--sm {{ $isActive ? 'btn--danger-outline' : 'btn--success-soft' }}">{{ $isActive ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="table-empty">Tidak ada data pasien yang cocok.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
@endsection
