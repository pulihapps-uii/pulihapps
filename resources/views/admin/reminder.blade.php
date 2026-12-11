@extends('layouts.admin')

@section('title', 'Kirim Reminder Email')
@section('topbar_label', 'Modul Pengiriman Email Reminder (EmailJS)')

@section('content')
<script id="emailjs-config" type="application/json">@json($emailjsConfig)</script>
<div class="page-header">
  <div>
    <h1 class="page-header__title">Tulis &amp; Kirim Reminder ke Email Pasien</h1>
    <p class="page-header__desc">Email dikirim langsung ke kotak masuk pasien melalui <strong>EmailJS</strong> dengan format slip resmi bergaya <em>invoice</em>, dan status pengirimannya otomatis tersimpan di MySQL.</p>
  </div>
</div>

@if (! $emailjsConfig['ready'])
  <div class="callout callout--info">
    <div>
      <p class="callout__title">Lengkapi 3 ID EmailJS di File <code>.env</code> Agar Email Terkirim ke Kotak Masuk Pasien</p>
      <p class="callout__desc">Isi <code>EMAILJS_PUBLIC_KEY</code>, <code>EMAILJS_SERVICE_ID</code>, dan <code>EMAILJS_TEMPLATE_ID</code> dari dashboard <a href="https://dashboard.emailjs.com/" target="_blank" rel="noopener"><strong>EmailJS</strong></a> ke file <code>.env</code> (template HTML siap salin tersedia di <code>docs/emailjs-template.html</code>). Bila belum diisi, percobaan kirim tetap tercatat berstatus <strong>Gagal</strong> agar dapat diuji ulang.</p>
    </div>
  </div>
@endif

<script id="reminder-patients-data" type="application/json">@json($patientsPayload)</script>

<div class="composer-split">
  <section class="panel" aria-labelledby="judul-form-reminder">
    <div class="panel__head">
      <div>
        <h2 id="judul-form-reminder" class="panel__title">Formulir Pengingat Email</h2>
        <p class="panel__sub">Aturan BR-06: Isi pesan wajib sopan, ringkas, dan tidak memuat diagnosis detail atau hasil lab sensitif.</p>
      </div>
    </div>
    <div class="panel__body">
      @if ($errors->any())
        <div class="callout callout--error" role="alert" style="margin-bottom:1rem;">
          <div>
            <p class="callout__title">Formulir belum lengkap</p>
            <p class="callout__desc">{{ $errors->first() }}</p>
          </div>
        </div>
      @endif

      <form id="reminder-form" method="POST" action="{{ route('admin.reminder.store') }}">
        @csrf
        <div class="form-grid form-grid--2col">
          <div class="form-field">
            <label for="rem-patient" class="form-label">Pasien Penerima *</label>
            @php $chosenPid = old('id_pasien', $preselectPatientId ?? $patients->first()?->id); @endphp
            <select
              id="rem-patient"
              name="id_pasien"
              class="form-select"
              data-initial-schedule="{{ old('id_jadwal', $preselectScheduleId) }}"
              data-facility="{{ config('pulih.facility.name') }}"
              required
            >
              <option value="">-- Pilih Pasien Penerima --</option>
              @foreach ($patients as $p)
                <option value="{{ $p->id }}" @selected((string) $chosenPid === (string) $p->id)>{{ $p->nama_lengkap }} ({{ $p->email }})</option>
              @endforeach
            </select>
          </div>

          <div class="form-field">
            <label for="rem-email-target" class="form-label">Alamat Email Tujuan</label>
            <input type="email" id="rem-email-target" class="form-input" readonly>
          </div>

          <div class="form-field form-field--full">
            <label for="rem-schedule" class="form-label">Kaitkan dengan Jadwal Kontrol (Muncul sebagai Tabel Slip Invoice)</label>
            <select id="rem-schedule" name="id_jadwal" class="form-select"></select>
            <p id="rem-no-schedule-hint" class="form-hint" style="color:#881B1B;font-weight:700;" hidden>
              Pasien ini belum memiliki jadwal kontrol mendatang. <a id="rem-add-schedule-link" href="{{ route('admin.jadwal.index') }}">Klik di sini untuk tambah jadwal dulu</a> agar Hari, Tanggal, Waktu &amp; Poli otomatis terisi di slip email.
            </p>
          </div>

          <div class="form-field form-field--full">
            <span class="form-label">Template Cepat Pesan Pengingat</span>
            <div class="btn-row">
              <button type="button" class="btn btn--sm btn--outline" data-rem-template="h3">Pengingat Kontrol Rutin (H-3)</button>
              <button type="button" class="btn btn--sm btn--outline" data-rem-template="h1">Pengingat Besok Kontrol (H-1)</button>
              <button type="button" class="btn btn--sm btn--outline" data-rem-template="reschedule">Info Jadwal Terbaru</button>
            </div>
          </div>

          <div class="form-field form-field--full">
            <label for="rem-subject" class="form-label">Subjek Email *</label>
            <input type="text" id="rem-subject" name="subjek" value="{{ old('subjek') }}" class="form-input" placeholder="Pengingat Jadwal Kontrol Rutin..." required>
          </div>

          <div class="form-field form-field--full">
            <label for="rem-message" class="form-label">Isi Pesan Reminder *</label>
            <textarea id="rem-message" name="isi_pesan" class="form-textarea" rows="7" required>{{ old('isi_pesan') }}</textarea>
          </div>
        </div>

        <div class="btn-row" style="margin-top:1.15rem;">
          <button type="submit" class="btn btn--primary">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span>Kirim Reminder ke Email Pasien</span>
          </button>
        </div>
      </form>
    </div>
  </section>

  <!-- Pratinjau Langsung Format Email Slip / Invoice Resmi -->
  <aside class="email-preview" aria-label="Pratinjau tampilan email slip resmi yang diterima pasien">
    <div class="email-preview__bar">
      <span>Pratinjau Email Slip Resmi (Invoice-Style)</span>
      <span>EmailJS · PULIH</span>
    </div>
    <div class="email-preview__meta">
      <div><strong>Dari:</strong> {{ config('mail.from.name') }} &lt;{{ config('mail.from.address') }}&gt;</div>
      <div><strong>Kepada:</strong> <span id="preview-email-to">-</span></div>
      <div><strong>Subjek:</strong> <span id="preview-email-subject">-</span></div>
    </div>
    <div class="email-preview__sheet">
      <div class="email-preview__faskes" style="display:flex;justify-content:space-between;align-items:center;">
        <span>PULIH · {{ strtoupper(config('pulih.facility.name')) }}</span>
        <span class="tabular" style="font-size:0.75rem;color:#38566B;">SLIP PENGINGAT</span>
      </div>
      <div id="preview-email-body" class="email-preview__body"></div>

      <div id="preview-slip-schedule" style="margin-top:1rem;border:1px solid #C5DDEC;border-radius:8px;overflow:hidden;" hidden>
        <div style="background:#0077B6;color:#FFFFFF;padding:0.5rem 0.75rem;font-size:0.8125rem;font-weight:700;">
          Rincian Jadwal Kontrol Terdaftar
        </div>
        <div style="padding:0.65rem 0.75rem;font-size:0.8125rem;display:grid;gap:0.3rem;background:#F9FCFF;">
          <div><strong>Pasien:</strong> <span id="preview-slip-patient">-</span></div>
          <div><strong>Tanggal:</strong> <span id="preview-slip-date" class="tabular">-</span></div>
          <div><strong>Waktu:</strong> <span id="preview-slip-time" class="tabular" style="color:#0077B6;font-weight:700;">-</span></div>
          <div><strong>Poli/Layanan:</strong> <span id="preview-slip-poli">-</span></div>
        </div>
      </div>
    </div>
  </aside>
</div>

<section class="panel" aria-labelledby="judul-log-reminder">
  <div class="panel__head">
    <div>
      <h2 id="judul-log-reminder" class="panel__title">Riwayat &amp; Status Pengiriman Email Reminder</h2>
      <p class="panel__sub">Tercatat lengkap di tabel <code>email_reminders</code> MySQL beserta fitur Kirim Ulang &amp; Pratinjau Slip Email.</p>
    </div>

    <form method="GET" action="{{ route('admin.reminder.index') }}">
      <select name="status" class="form-select" onchange="this.form.submit()" aria-label="Filter status pengiriman">
        <option value="ALL" @selected($statusFilter === 'ALL')>Semua Status Pengiriman</option>
        <option value="sent" @selected($statusFilter === 'sent')>Terkirim (Sent)</option>
        <option value="failed" @selected($statusFilter === 'failed')>Gagal (Failed)</option>
      </select>
    </form>
  </div>

  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th>Waktu Kirim</th>
          <th>Pasien &amp; Email Tujuan</th>
          <th>Subjek &amp; No. Ref</th>
          <th>Petugas Pengirim</th>
          <th class="col-center">Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($reminders as $rm)
          <tr>
            <td class="tabular">{{ ($rm->dikirim_pada ?? $rm->created_at)?->locale('id')->translatedFormat('j M Y · H.i') }} WIB</td>
            <td>
              <div class="cell-primary">{{ $rm->patient->nama_lengkap }}</div>
              <div class="cell-sub">{{ $rm->email_tujuan }}</div>
            </td>
            <td>
              <div class="cell-primary">{{ $rm->subjek }}</div>
              <div class="cell-sub tabular">{{ $rm->kodeReferensi() }}</div>
            </td>
            <td>{{ $rm->admin->nama }}</td>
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
                <a href="{{ route('admin.reminder.preview', $rm) }}" target="_blank" rel="noopener" class="btn btn--sm btn--outline">Lihat Slip Email</a>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="table-empty">Belum ada riwayat pengiriman email pada filter ini.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
@endsection
