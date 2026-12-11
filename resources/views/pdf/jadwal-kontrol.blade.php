<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Jadwal Kontrol — {{ $patient->nama_lengkap }}</title>
  <style>
    @page { margin: 26px 32px; }
    body {
      font-family: "DejaVu Sans", sans-serif;
      font-size: 11px;
      line-height: 1.5;
      color: #0B2538;
      margin: 0;
    }
    .header {
      background-color: #025482;
      color: #FFFFFF;
      padding: 18px 20px;
      border-radius: 8px;
      margin-bottom: 16px;
    }
    .header-table { width: 100%; border-collapse: collapse; }
    .brand-title { font-size: 18px; font-weight: bold; letter-spacing: 1px; margin: 0; }
    .brand-sub { font-size: 11px; color: #D5ECF9; margin: 2px 0 0 0; }
    .doc-label { font-size: 10px; text-transform: uppercase; letter-spacing: 0.6px; color: #B8DEF4; text-align: right; }
    .doc-title { font-size: 13px; font-weight: bold; color: #FFFFFF; text-align: right; margin-top: 2px; }

    .patient-box {
      width: 100%;
      border-collapse: collapse;
      border: 1px solid #B9DDF2;
      background-color: #F4FAFF;
      margin-bottom: 16px;
    }
    .patient-box td {
      padding: 8px 12px;
      border-bottom: 1px solid #DCEEF9;
      vertical-align: top;
    }
    .patient-box tr:last-child td { border-bottom: none; }
    .label { color: #38566B; font-size: 10px; width: 22%; }
    .value { font-weight: bold; color: #0B2538; width: 28%; }

    .nearest-card {
      border: 1.5px solid #0077B6;
      border-radius: 8px;
      margin-bottom: 16px;
      overflow: hidden;
    }
    .nearest-head {
      background-color: #0077B6;
      color: #FFFFFF;
      padding: 9px 14px;
      font-size: 12px;
      font-weight: bold;
    }
    .nearest-body {
      padding: 12px 14px;
      background-color: #FFFFFF;
    }
    .nearest-grid { width: 100%; border-collapse: collapse; }
    .nearest-grid td { padding: 4px 6px; vertical-align: top; }
    .nearest-date { font-size: 14px; font-weight: bold; color: #025482; }
    .nearest-note {
      margin-top: 10px;
      padding: 9px 12px;
      background-color: #FFF4D6;
      border: 1px solid #ECCB78;
      color: #573A00;
      border-radius: 5px;
      font-size: 10.5px;
    }

    h2 {
      font-size: 12.5px;
      color: #025482;
      margin: 14px 0 8px 0;
      padding-bottom: 4px;
      border-bottom: 1.5px solid #DCEEF9;
    }

    .data-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 16px;
    }
    .data-table th {
      background-color: #E6F3FC;
      color: #0B2538;
      text-align: left;
      padding: 8px 9px;
      font-size: 10px;
      border: 1px solid #B9DDF2;
    }
    .data-table td {
      padding: 8px 9px;
      border: 1px solid #DCEEF9;
      vertical-align: top;
      font-size: 10.5px;
    }
    .badge {
      display: inline-block;
      padding: 2px 8px;
      border-radius: 10px;
      font-size: 9.5px;
      font-weight: bold;
    }
    .badge-scheduled { background-color: #DCEEF9; color: #024C75; }
    .badge-cancelled { background-color: #FDE8E8; color: #8A1C1C; }

    .prep-box {
      border: 1px solid #B9DDF2;
      background-color: #F9FCFF;
      padding: 11px 14px;
      border-radius: 6px;
      margin-top: 8px;
    }
    .prep-box h3 { font-size: 11px; margin: 0 0 6px 0; color: #025482; }
    .prep-box ul { margin: 0; padding-left: 16px; }
    .prep-box li { margin-bottom: 3px; font-size: 10.5px; }

    .footer {
      margin-top: 20px;
      padding-top: 10px;
      border-top: 1px solid #C5DDEC;
      font-size: 9.5px;
      color: #4A6A80;
    }
    .footer-table { width: 100%; border-collapse: collapse; }
    .text-right { text-align: right; }
  </style>
</head>
<body>

  <div class="header">
    <table class="header-table">
      <tr>
        <td>
          <p class="brand-title">PULIH</p>
          <p class="brand-sub">{{ $facility['name'] }} · {{ $facility['address'] }}</p>
        </td>
        <td>
          <div class="doc-label">Dokumen Resmi Pasien</div>
          <div class="doc-title">JADWAL KONTROL MENDATANG</div>
        </td>
      </tr>
    </table>
  </div>

  <table class="patient-box">
    <tr>
      <td class="label">Nama Lengkap</td>
      <td class="value">{{ $patient->nama_lengkap }}</td>
      <td class="label">Tanggal Lahir</td>
      <td class="value">{{ $patient->tanggalLahirIndonesia() }}</td>
    </tr>
    <tr>
      <td class="label">Email Pengingat</td>
      <td class="value">{{ $patient->email }}</td>
      <td class="label">Dicetak Pada</td>
      <td class="value">{{ $printedAt }}</td>
    </tr>
  </table>

  @if ($nearestSchedule)
    <div class="nearest-card">
      <div class="nearest-head">Kunjungan Kontrol Terdekat ({{ $nearestSchedule->countdownLabel() }})</div>
      <div class="nearest-body">
        <table class="nearest-grid">
          <tr>
            <td class="label">Hari &amp; Tanggal</td>
            <td class="nearest-date">{{ $nearestSchedule->tanggalLengkap(true) }}</td>
            <td class="label">Waktu Kontrol</td>
            <td class="nearest-date">{{ $nearestSchedule->waktuWib() }}</td>
          </tr>
          <tr>
            <td class="label">Poli / Layanan</td>
            <td class="value">{{ $nearestSchedule->poli_layanan }}</td>
            <td class="label">Status</td>
            <td><span class="badge badge-scheduled">TERJADWAL</span></td>
          </tr>
        </table>
        <div class="nearest-note">
          <strong>Catatan Petugas:</strong> {{ $nearestSchedule->catatan ?: 'Mohon hadir 15 menit lebih awal serta membawa KTP dan kartu/buku kontrol berobat.' }}
        </div>
      </div>
    </div>
  @endif

  <h2>Daftar Lengkap Jadwal Kontrol Mendatang ({{ $upcoming->count() }} Jadwal)</h2>

  @if ($upcoming->isNotEmpty())
    <table class="data-table">
      <thead>
        <tr>
          <th style="width:6%;">No</th>
          <th style="width:24%;">Hari &amp; Tanggal</th>
          <th style="width:13%;">Waktu</th>
          <th style="width:24%;">Poli / Layanan</th>
          <th>Catatan Petugas</th>
          <th style="width:11%;">Status</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($upcoming as $idx => $item)
          <tr>
            <td>{{ $idx + 1 }}</td>
            <td><strong>{{ $item->tanggalLengkap(true) }}</strong></td>
            <td>{{ $item->waktuWib() }}</td>
            <td>{{ $item->poli_layanan }}</td>
            <td>{{ $item->catatan ?: '-' }}</td>
            <td><span class="badge badge-scheduled">Terjadwal</span></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @else
    <p style="color:#38566B;margin-bottom:14px;">Saat ini belum ada jadwal kontrol mendatang yang terdaftar untuk {{ $patient->nama_lengkap }}.</p>
  @endif

  <div class="prep-box">
    <h3>Hal yang Perlu Disiapkan Saat Datang Kontrol</h3>
    <ul>
      <li>Hadir sekitar 15 menit sebelum waktu kontrol yang tertera.</li>
      <li>Membawa KTP asli serta kartu atau buku kontrol berobat Puskesmas.</li>
      <li>Membawa kemasan obat rutin yang sedang dikonsumsi bila ada.</li>
      <li>Hubungi loket administrasi {{ $facility['name'] }} di {{ $facility['phone'] }} ({{ $facility['hours'] }}) bila berhalangan hadir.</li>
    </ul>
  </div>

  <div class="footer">
    <table class="footer-table">
      <tr>
        <td>PULIH v2.0 · {{ $facility['name'] }} · Telp. {{ $facility['phone'] }}</td>
        <td class="text-right">Dokumen cetak resmi — bukan rekam medis klinis</td>
      </tr>
    </table>
  </div>

</body>
</html>
