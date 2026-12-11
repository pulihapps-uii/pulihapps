<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Riwayat Kontrol — {{ $patient->nama_lengkap }}</title>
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
    .badge-done {
      display: inline-block;
      padding: 2px 8px;
      border-radius: 10px;
      font-size: 9.5px;
      font-weight: bold;
      background-color: #DCF4E5;
      color: #135D33;
    }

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
          <div class="doc-title">RIWAYAT KONTROL SEBELUMNYA</div>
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
      <td class="label">Total Kunjungan Selesai</td>
      <td class="value">{{ $completedList->count() }} Kunjungan</td>
      <td class="label">Dicetak Pada</td>
      <td class="value">{{ $printedAt }}</td>
    </tr>
  </table>

  <h2>Daftar Riwayat Kunjungan Kontrol</h2>

  @if ($completedList->isNotEmpty())
    <table class="data-table">
      <thead>
        <tr>
          <th style="width:6%;">No</th>
          <th style="width:24%;">Hari &amp; Tanggal</th>
          <th style="width:13%;">Waktu</th>
          <th style="width:24%;">Poli / Layanan</th>
          <th>Catatan Singkat</th>
          <th style="width:10%;">Status</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($completedList as $idx => $item)
          <tr>
            <td>{{ $idx + 1 }}</td>
            <td><strong>{{ $item->tanggalLengkap(true) }}</strong></td>
            <td>{{ $item->waktuWib() }}</td>
            <td>{{ $item->poli_layanan }}</td>
            <td>{{ $item->catatan ?: '-' }}</td>
            <td><span class="badge-done">Selesai</span></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @else
    <p style="color:#38566B;">Belum ada riwayat kunjungan kontrol yang berstatus selesai untuk {{ $patient->nama_lengkap }}.</p>
  @endif

  <div class="footer">
    <table class="footer-table">
      <tr>
        <td>PULIH v2.0 · {{ $facility['name'] }} · Telp. {{ $facility['phone'] }}</td>
        <td class="text-right">Dokumen ringkasan kunjungan — bukan rekam medis klinis</td>
      </tr>
    </table>
  </div>

</body>
</html>
