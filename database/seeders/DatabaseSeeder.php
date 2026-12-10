<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use App\Models\Patient;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $rina = Admin::updateOrCreate(
            ['email' => 'rina.kartika@puskesmassukamaju.go.id'],
            [
                'google_id' => 'google-oauth2|10928374651029384756',
                'nama' => 'Rina Kartika, A.Md.RMIK',
                'avatar' => 'RK',
            ]
        );

        $budi = Admin::updateOrCreate(
            ['email' => 'budi.hartono@dinkes-sukamaju.go.id'],
            [
                'google_id' => 'google-oauth2|10485739201847563920',
                'nama' => 'Budi Hartono, S.KM',
                'avatar' => 'BH',
            ]
        );

        $siti = Patient::updateOrCreate(
            ['nik' => '3276015405580004'],
            [
                'id_admin' => $rina->id,
                'nama_lengkap' => 'Siti Aminah',
                'tanggal_lahir' => '1958-05-14',
                'email' => 'siti.aminah@gmail.com',
                'no_hp' => '081288901122',
                'alamat' => 'Jl. Melati Raya No. 14, RT 03/RW 05, Sukamaju',
                'catatan_admin' => 'Pasien kontrol rutin bulanan PTM. Didampingi putri saat kunjungan.',
            ]
        );
        $siti->account()->update(['status' => 'active', 'terakhir_login_pada' => '2026-12-10 08:30:00']);

        $bambang = Patient::updateOrCreate(
            ['nik' => '3276012008540002'],
            [
                'id_admin' => $rina->id,
                'nama_lengkap' => 'Bambang Suryono',
                'tanggal_lahir' => '1954-08-20',
                'email' => 'bambang.suryono54@gmail.com',
                'no_hp' => '081399204455',
                'alamat' => 'Jl. Cempaka Putih No. 8, RT 01/RW 02, Sukamaju',
                'catatan_admin' => 'Pasien baru registrasi kontrol awal Desember 2026.',
            ]
        );

        $ratna = Patient::updateOrCreate(
            ['nik' => '3276014311600009'],
            [
                'id_admin' => $rina->id,
                'nama_lengkap' => 'Ratna Kusuma',
                'tanggal_lahir' => '1960-11-03',
                'email' => 'ratna.kusuma60@yahoo.com',
                'no_hp' => '085677112233',
                'alamat' => 'Jl. Kenanga Blok B2 No. 5, Sukamaju',
                'catatan_admin' => 'Menunggu penjadwalan kontrol berikutnya oleh petugas.',
            ]
        );
        $ratna->account()->update(['status' => 'active', 'terakhir_login_pada' => '2026-11-16 10:00:00']);

        $hendra = Patient::updateOrCreate(
            ['nik' => '3276011202520007'],
            [
                'id_admin' => $budi->id,
                'nama_lengkap' => 'Hendra Wijaya',
                'tanggal_lahir' => '1952-02-12',
                'email' => 'hendra.wijaya52@gmail.com',
                'no_hp' => '081122334455',
                'alamat' => 'Jl. Anggrek No. 21, Sukamaju',
                'catatan_admin' => 'Pindah domisili faskes luar kota (akun dinonaktifkan).',
            ]
        );
        $hendra->account()->update(['status' => 'inactive', 'terakhir_login_pada' => '2026-09-05 09:10:00']);

        $sitiNext = ControlSchedule::firstOrCreate(
            ['id_pasien' => $siti->id, 'tanggal_kontrol' => '2026-12-21', 'waktu_kontrol' => '08:00:00'],
            [
                'id_admin' => $rina->id,
                'poli_layanan' => 'Poli Penyakit Dalam (PTM)',
                'catatan' => 'Mohon hadir 15 menit lebih awal serta membawa KTP dan kartu atau buku kontrol berobat.',
                'status' => 'scheduled',
            ]
        );

        ControlSchedule::firstOrCreate(
            ['id_pasien' => $siti->id, 'tanggal_kontrol' => '2027-01-18', 'waktu_kontrol' => '08:30:00'],
            [
                'id_admin' => $rina->id,
                'poli_layanan' => 'Poli Lansia & PTM',
                'catatan' => 'Kontrol rutin lanjutan awal tahun. Bawa kartu berobat seperti biasa.',
                'status' => 'scheduled',
            ]
        );

        $bambangNext = ControlSchedule::firstOrCreate(
            ['id_pasien' => $bambang->id, 'tanggal_kontrol' => '2026-12-17', 'waktu_kontrol' => '09:00:00'],
            [
                'id_admin' => $rina->id,
                'poli_layanan' => 'Poli Penyakit Dalam (PTM)',
                'catatan' => 'Kunjungan kontrol lanjutan pertama setelah registrasi awal. Mohon membawa KTP.',
                'status' => 'scheduled',
            ]
        );

        $sitiNov = ControlSchedule::firstOrCreate(
            ['id_pasien' => $siti->id, 'tanggal_kontrol' => '2026-11-23', 'waktu_kontrol' => '08:15:00'],
            [
                'id_admin' => $rina->id,
                'poli_layanan' => 'Poli Penyakit Dalam (PTM)',
                'catatan' => 'Kontrol rutin bulanan selesai dilaksanakan. Jadwal kontrol Desember telah dicatat petugas.',
                'status' => 'completed',
            ]
        );

        $ratnaNov = ControlSchedule::firstOrCreate(
            ['id_pasien' => $ratna->id, 'tanggal_kontrol' => '2026-11-16', 'waktu_kontrol' => '08:30:00'],
            [
                'id_admin' => $rina->id,
                'poli_layanan' => 'Poli Lansia & PTM',
                'catatan' => 'Kontrol berkala bulan November telah selesai dilaksanakan.',
                'status' => 'completed',
            ]
        );

        ControlSchedule::firstOrCreate(
            ['id_pasien' => $siti->id, 'tanggal_kontrol' => '2026-10-26', 'waktu_kontrol' => '08:00:00'],
            [
                'id_admin' => $rina->id,
                'poli_layanan' => 'Poli Penyakit Dalam (PTM)',
                'catatan' => 'Kontrol rutin bulanan dan pembaruan jadwal kunjungan berikutnya.',
                'status' => 'completed',
            ]
        );

        ControlSchedule::firstOrCreate(
            ['id_pasien' => $ratna->id, 'tanggal_kontrol' => '2026-10-12', 'waktu_kontrol' => '09:15:00'],
            [
                'id_admin' => $rina->id,
                'poli_layanan' => 'Poli Umum — Registrasi Kontrol Awal',
                'catatan' => 'Registrasi awal pasien PTM oleh petugas administrasi.',
                'status' => 'completed',
            ]
        );

        ControlSchedule::firstOrCreate(
            ['id_pasien' => $siti->id, 'tanggal_kontrol' => '2026-09-28', 'waktu_kontrol' => '09:00:00'],
            [
                'id_admin' => $rina->id,
                'poli_layanan' => 'Poli Umum — Registrasi Kontrol Awal',
                'catatan' => 'Pencatatan data registrasi awal pasien oleh petugas administrasi dan pembuatan akun pasien otomatis.',
                'status' => 'completed',
            ]
        );

        ControlSchedule::firstOrCreate(
            ['id_pasien' => $bambang->id, 'tanggal_kontrol' => '2026-12-14', 'waktu_kontrol' => '10:00:00'],
            [
                'id_admin' => $rina->id,
                'poli_layanan' => 'Poli Umum',
                'catatan' => 'Jadwal semula disesuaikan ke tanggal 17 Desember 2026 atas permintaan penyesuaian jam layanan.',
                'status' => 'cancelled',
            ]
        );

        EmailReminder::firstOrCreate(
            ['id_pasien' => $siti->id, 'id_jadwal' => $sitiNext->id, 'subjek' => 'Pengingat Jadwal Kontrol Rutin — Senin, 21 Desember 2026'],
            [
                'id_admin' => $rina->id,
                'isi_pesan' => "Yth. Ibu Siti Aminah,\n\nKami mengingatkan jadwal kontrol rutin Anda di UPTD Puskesmas Sukamaju pada Senin, 21 Desember 2026 pukul 08.00 WIB di Poli Penyakit Dalam (PTM).\n\nMohon hadir 15 menit lebih awal dengan membawa KTP serta buku kontrol berobat.\n\nSalam sehat,\nAdministrasi UPTD Puskesmas Sukamaju",
                'email_tujuan' => $siti->email,
                'status_kirim' => 'sent',
                'dikirim_pada' => '2026-12-10 08:45:00',
                'created_at' => '2026-12-10 08:45:00',
            ]
        );

        EmailReminder::firstOrCreate(
            ['id_pasien' => $bambang->id, 'id_jadwal' => $bambangNext->id, 'subjek' => 'Pengingat Jadwal Kontrol — Kamis, 17 Desember 2026'],
            [
                'id_admin' => $rina->id,
                'isi_pesan' => "Yth. Bapak Bambang Suryono,\n\nTerima kasih telah melakukan registrasi awal di UPTD Puskesmas Sukamaju. Kami mengingatkan jadwal kontrol lanjutan Anda pada Kamis, 17 Desember 2026 pukul 09.00 WIB di Poli Penyakit Dalam (PTM).\n\nMohon membawa KTP dan kartu berobat saat berkunjung.\n\nSalam sehat,\nAdministrasi UPTD Puskesmas Sukamaju",
                'email_tujuan' => $bambang->email,
                'status_kirim' => 'failed',
                'dikirim_pada' => '2026-12-10 09:10:00',
                'created_at' => '2026-12-10 09:10:00',
            ]
        );

        EmailReminder::firstOrCreate(
            ['id_pasien' => $siti->id, 'id_jadwal' => $sitiNov->id, 'subjek' => 'Pengingat Jadwal Kontrol — Senin, 23 November 2026'],
            [
                'id_admin' => $rina->id,
                'isi_pesan' => "Yth. Ibu Siti Aminah,\n\nKami mengingatkan jadwal kontrol Anda di Poli Penyakit Dalam (PTM) UPTD Puskesmas Sukamaju pada Senin, 23 November 2026 pukul 08.15 WIB.\n\nSalam sehat,\nAdministrasi UPTD Puskesmas Sukamaju",
                'email_tujuan' => $siti->email,
                'status_kirim' => 'sent',
                'dikirim_pada' => '2026-11-20 09:00:00',
                'created_at' => '2026-11-20 09:00:00',
            ]
        );

        EmailReminder::firstOrCreate(
            ['id_pasien' => $ratna->id, 'id_jadwal' => $ratnaNov->id, 'subjek' => 'Pengingat Jadwal Kontrol — Senin, 16 November 2026'],
            [
                'id_admin' => $budi->id,
                'isi_pesan' => "Yth. Ibu Ratna Kusuma,\n\nKami mengingatkan jadwal kontrol berkala Anda di Poli Lansia & PTM UPTD Puskesmas Sukamaju pada Senin, 16 November 2026 pukul 08.30 WIB.\n\nSalam sehat,\nAdministrasi UPTD Puskesmas Sukamaju",
                'email_tujuan' => $ratna->email,
                'status_kirim' => 'sent',
                'dikirim_pada' => '2026-11-13 10:15:00',
                'created_at' => '2026-11-13 10:15:00',
            ]
        );
    }
}
