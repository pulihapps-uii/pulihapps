PULIH — {{ $facility['name'] }}
Slip Pengingat Kontrol: {{ $reminder->kodeReferensi() }}
================================================================

{{ $reminder->subjek }}

{{ $reminder->isi_pesan }}

@if ($reminder->schedule)
RINCIAN JADWAL KONTROL TERDAFTAR
- Nama Pasien   : {{ $reminder->patient->nama_lengkap }}
- Hari/Tanggal  : {{ $reminder->schedule->tanggalLengkap(true) }}
- Waktu         : {{ $reminder->schedule->waktuWib() }}
- Poli/Layanan  : {{ $reminder->schedule->poli_layanan }}
- Status        : TERJADWAL

@endif
Lihat jadwal & riwayat lengkap di: {{ url('/login') }}
(Masuk cukup menggunakan Nama Lengkap dan Tanggal Lahir Anda.)

---
{{ $facility['name'] }}
{{ $facility['address'] }} | Telp. {{ $facility['phone'] }} ({{ $facility['hours'] }})
