<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $reminder->subjek }}</title>
</head>
<body style="margin:0;padding:0;background-color:#F0F8FF;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0B2538;-webkit-font-smoothing:antialiased;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#F0F8FF;padding:28px 12px;">
    <tr>
      <td align="center">
        <!-- Kartu Utama Bergaya Invoice / Slip Resmi Faskes -->
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background-color:#FFFFFF;border:1px solid #B9DDF2;border-radius:14px;overflow:hidden;">

          <!-- Header Ocean Blue -->
          <tr>
            <td style="background-color:#025482;padding:22px 28px;color:#FFFFFF;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td valign="middle">
                    <div style="font-size:20px;font-weight:700;letter-spacing:0.04em;color:#FFFFFF;">PULIH</div>
                    <div style="font-size:13px;color:#D5ECF9;margin-top:2px;">{{ $facility['name'] }}</div>
                  </td>
                  <td align="right" valign="middle">
                    <div style="font-size:11px;letter-spacing:0.05em;text-transform:uppercase;color:#B8DEF4;">Slip Pengingat Kontrol</div>
                    <div style="font-size:14px;font-weight:700;color:#FFFFFF;margin-top:2px;">{{ $reminder->kodeReferensi() }}</div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Sub-bar Metadata Pengiriman -->
          <tr>
            <td style="background-color:#E6F3FC;padding:12px 28px;border-bottom:1px solid #C8E3F4;font-size:13px;color:#2E4E65;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td><strong>Penerima:</strong> {{ $reminder->patient->nama_lengkap }}</td>
                  <td align="right"><strong>Tanggal Kirim:</strong> {{ ($reminder->dikirim_pada ?? now())->locale('id')->translatedFormat('j M Y, H.i') }} WIB</td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Isi Pesan Utama -->
          <tr>
            <td style="padding:26px 28px 18px 28px;">
              <h1 style="margin:0 0 14px 0;font-size:20px;line-height:1.35;color:#0B2538;">{{ $reminder->subjek }}</h1>
              <div style="font-size:16px;line-height:1.65;color:#10283A;white-space:pre-line;">{{ $reminder->isi_pesan }}</div>
            </td>
          </tr>

          <!-- Tabel Rincian Jadwal Kontrol (Struktur Bergaya Invoice) -->
          @if ($reminder->schedule)
          <tr>
            <td style="padding:4px 28px 22px 28px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #B9DDF2;border-radius:10px;overflow:hidden;border-collapse:separate;">
                <tr>
                  <td colspan="2" style="background-color:#0077B6;color:#FFFFFF;padding:11px 16px;font-size:14px;font-weight:700;">
                    Rincian Jadwal Kontrol Terdaftar
                  </td>
                </tr>
                <tr>
                  <td style="padding:11px 16px;border-bottom:1px solid #E2F1FA;font-size:14px;color:#38566B;width:42%;">Nama Pasien</td>
                  <td style="padding:11px 16px;border-bottom:1px solid #E2F1FA;font-size:15px;font-weight:700;color:#0B2538;">{{ $reminder->patient->nama_lengkap }}</td>
                </tr>
                <tr>
                  <td style="padding:11px 16px;border-bottom:1px solid #E2F1FA;font-size:14px;color:#38566B;">Hari &amp; Tanggal</td>
                  <td style="padding:11px 16px;border-bottom:1px solid #E2F1FA;font-size:15px;font-weight:700;color:#0B2538;">{{ $reminder->schedule->tanggalLengkap(true) }}</td>
                </tr>
                <tr>
                  <td style="padding:11px 16px;border-bottom:1px solid #E2F1FA;font-size:14px;color:#38566B;">Waktu Kedatangan</td>
                  <td style="padding:11px 16px;border-bottom:1px solid #E2F1FA;font-size:15px;font-weight:700;color:#0077B6;">{{ $reminder->schedule->waktuWib() }}</td>
                </tr>
                <tr>
                  <td style="padding:11px 16px;border-bottom:1px solid #E2F1FA;font-size:14px;color:#38566B;">Poli / Layanan</td>
                  <td style="padding:11px 16px;border-bottom:1px solid #E2F1FA;font-size:15px;font-weight:700;color:#0B2538;">{{ $reminder->schedule->poli_layanan }}</td>
                </tr>
                <tr>
                  <td style="padding:11px 16px;font-size:14px;color:#38566B;">Status Jadwal</td>
                  <td style="padding:11px 16px;font-size:13px;font-weight:700;color:#125B31;">
                    <span style="display:inline-block;background-color:#DCF4E5;color:#125B31;padding:4px 10px;border-radius:999px;">TERJADWAL</span>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          @endif

          <!-- Catatan Persiapan -->
          <tr>
            <td style="padding:0 28px 22px 28px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#FFF4D6;border:1px solid #ECCB78;border-radius:10px;">
                <tr>
                  <td style="padding:14px 16px;font-size:14px;line-height:1.55;color:#573A00;">
                    <strong>Persiapan Kehadiran:</strong> Mohon hadir 15 menit lebih awal dengan membawa KTP serta kartu atau buku kontrol berobat.
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Tombol Akses Portal Pasien -->
          <tr>
            <td align="center" style="padding:0 28px 26px 28px;">
              <a href="{{ url('/login') }}" style="display:inline-block;background-color:#0077B6;color:#FFFFFF;text-decoration:none;font-size:15px;font-weight:700;padding:13px 26px;border-radius:10px;">
                Lihat Jadwal &amp; Riwayat Kontrol di Web PULIH
              </a>
              <div style="font-size:12px;color:#4A6A80;margin-top:8px;">
                Masuk mudah hanya menggunakan Nama Lengkap dan Tanggal Lahir Anda.
              </div>
            </td>
          </tr>

          <!-- Footer Faskes -->
          <tr>
            <td style="background-color:#0B2538;color:#CFE5F4;padding:18px 28px;font-size:12px;line-height:1.6;">
              <div style="font-weight:700;color:#FFFFFF;font-size:13px;">{{ $facility['name'] }}</div>
              <div>{{ $facility['address'] }} · Telp. {{ $facility['phone'] }} ({{ $facility['hours'] }})</div>
              <div style="margin-top:6px;color:#9DC0D9;">
                Email ini dikirim secara resmi melalui sistem PULIH v2.0 dan tidak memuat informasi diagnosis medis sensitif.
              </div>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
