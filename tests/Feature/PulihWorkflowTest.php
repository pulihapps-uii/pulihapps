<?php

namespace Tests\Feature;

use App\Mail\ControlReminderMail;
use App\Models\Admin;
use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PulihWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_pages_have_no_admin_links_or_buttons(): void
    {
        $response = $this->get('/login');
        $response->assertOk();
        $response->assertSee('Masuk Pasien');
        $response->assertDontSee('/admin');
        $response->assertDontSee('Login Admin');
    }

    public function test_admin_google_oauth_policy_rejects_public_gmail_and_accepts_faskes_email(): void
    {
        // Akun Google selain pulihapps@gmail.com wajib ditolak
        $reject = $this->post('/admin/auth/google/local-simulate', [
            'email' => 'petugas.pribadi@gmail.com',
            'nama' => 'Petugas Pribadi',
        ]);
        $reject->assertRedirect('/admin/login');
        $reject->assertSessionHas('oauth_error_title');
        $this->assertNull(session('admin_id'));

        // Akun resmi pulihapps@gmail.com diterima
        $accept = $this->post('/admin/auth/google/local-simulate', [
            'email' => 'pulihapps@gmail.com',
            'nama' => 'Admin PULIH',
        ]);
        $accept->assertRedirect('/admin/dashboard');
        $this->assertDatabaseHas('admins', [
            'email' => 'pulihapps@gmail.com',
        ]);
    }

    public function test_full_end_to_end_admin_registration_schedule_email_and_patient_portal(): void
    {
        Mail::fake();
        config(['mail.default' => 'log']);

        $admin = Admin::create([
            'google_id' => 'google-oauth2|test-01',
            'nama' => 'Rina Kartika',
            'email' => 'rina.kartika@puskesmassukamaju.go.id',
        ]);

        // 1. Admin registrasi awal pasien -> akun otomatis active (FR-02 & FR-03)
        $reg = $this->withSession(['admin_id' => $admin->id])
            ->post('/admin/pasien', [
                'nama_lengkap' => 'Ahmad Dahlan',
                'tanggal_lahir' => '1955-03-10',
                'nik' => '3276011003550088',
                'email' => 'ahmad.dahlan55@gmail.com',
                'no_hp' => '081277889900',
                'alamat' => 'Jl. Merpati No. 10, Sukamaju',
                'catatan_admin' => 'Registrasi awal PTM',
            ]);
        $reg->assertRedirect('/admin/pasien');

        $patient = Patient::where('nik', '3276011003550088')->firstOrFail();
        $this->assertDatabaseHas('patient_accounts', [
            'id_pasien' => $patient->id,
            'status' => 'active',
        ]);

        // 2. Admin tambah jadwal kontrol mendatang (FR-04)
        $this->withSession(['admin_id' => $admin->id])
            ->post('/admin/jadwal', [
                'id_pasien' => $patient->id,
                'tanggal_kontrol' => '2026-12-28',
                'waktu_kontrol' => '08:30',
                'poli_layanan' => 'Poli Penyakit Dalam (PTM)',
                'status' => 'scheduled',
                'catatan' => 'Bawa KTP dan kartu berobat.',
            ])
            ->assertRedirect('/admin/jadwal');

        $schedule = ControlSchedule::where('id_pasien', $patient->id)->firstOrFail();

        // 3. Admin kirim email reminder bergaya invoice (FR-05 & US-04)
        $this->withSession(['admin_id' => $admin->id])
            ->post('/admin/reminder', [
                'id_pasien' => $patient->id,
                'id_jadwal' => $schedule->id,
                'subjek' => 'Pengingat Kontrol — Senin, 28 Desember 2026',
                'isi_pesan' => 'Yth. Bapak Ahmad Dahlan, mohon hadir kontrol tepat waktu.',
            ])
            ->assertRedirect('/admin/reminder');

        Mail::assertSent(ControlReminderMail::class, function (ControlReminderMail $mail) use ($patient) {
            return $mail->hasTo($patient->email)
                && str_contains($mail->reminder->subjek, '28 Desember 2026');
        });

        $reminder = EmailReminder::where('id_pasien', $patient->id)->firstOrFail();
        $this->assertSame('sent', $reminder->status_kirim);

        // 4. Pratinjau slip email bergaya invoice dapat dirender rapi (US-07)
        $preview = $this->withSession(['admin_id' => $admin->id])
            ->get('/admin/reminder/'.$reminder->id.'/preview');
        $preview->assertOk();
        $preview->assertSee('Rincian Jadwal Kontrol Terdaftar');
        $preview->assertSee('Ahmad Dahlan');
        $preview->assertSee('Poli Penyakit Dalam (PTM)');

        // 5. Pasien langsung login hanya dengan Nama Lengkap + Tanggal Lahir (US-05)
        $this->post('/login', [
            'nama_lengkap' => 'Bapak Ahmad Dahlan',
            'tgl_hari' => 10,
            'tgl_bulan' => 3,
            'tgl_tahun' => 1955,
        ])->assertRedirect('/beranda');

        $beranda = $this->get('/beranda');
        $beranda->assertOk();
        $beranda->assertSee('Ahmad Dahlan');
        $beranda->assertSee('Poli Penyakit Dalam (PTM)');
        $beranda->assertDontSee('/admin');

        // 6. Admin tandai jadwal selesai -> muncul di Riwayat Kontrol pasien (US-03 & FR-09)
        $this->withSession(['admin_id' => $admin->id])
            ->patch('/admin/jadwal/'.$schedule->id.'/complete')
            ->assertRedirect();

        $riwayat = $this->withSession(['patient_id' => $patient->id])->get('/riwayat');
        $riwayat->assertOk();
        $riwayat->assertSee('Poli Penyakit Dalam (PTM)');
        $riwayat->assertSee('Selesai');
    }

    public function test_inactive_patient_cannot_login_per_br03(): void
    {
        $admin = Admin::create([
            'google_id' => 'google-oauth2|test-02',
            'nama' => 'Budi Hartono',
            'email' => 'budi.hartono@dinkes-sukamaju.go.id',
        ]);

        $patient = Patient::create([
            'id_admin' => $admin->id,
            'nik' => '3276011202520007',
            'nama_lengkap' => 'Hendra Wijaya',
            'tanggal_lahir' => '1952-02-12',
            'email' => 'hendra.wijaya52@gmail.com',
            'no_hp' => '081122334455',
            'alamat' => 'Jl. Anggrek No. 21',
        ]);

        $patient->account()->update(['status' => 'inactive']);

        $res = $this->post('/login', [
            'nama_lengkap' => 'Hendra Wijaya',
            'tgl_hari' => 12,
            'tgl_bulan' => 2,
            'tgl_tahun' => 1952,
        ]);
        $res->assertSessionHasErrors('auth');
    }

    public function test_emailjs_json_flow_persists_queued_sent_and_retry(): void
    {
        $admin = Admin::create([
            'google_id' => 'google-oauth2|test-ejs',
            'nama' => 'Admin PULIH',
            'email' => 'pulihapps@gmail.com',
        ]);

        $patient = Patient::create([
            'id_admin' => $admin->id,
            'nik' => '3276015405580099',
            'nama_lengkap' => 'Siti Aminah',
            'tanggal_lahir' => '1958-05-14',
            'email' => 'siti.aminah@gmail.com',
            'no_hp' => '081288901122',
            'alamat' => 'Jl. Melati No. 14',
        ]);

        $schedule = ControlSchedule::create([
            'id_pasien' => $patient->id,
            'id_admin' => $admin->id,
            'tanggal_kontrol' => '2026-12-21',
            'waktu_kontrol' => '08:00:00',
            'poli_layanan' => 'Poli Penyakit Dalam (PTM)',
            'status' => 'scheduled',
        ]);

        // 1. Browser POST JSON -> tersimpan `queued` & mengembalikan template_params EmailJS
        $create = $this->withSession(['admin_id' => $admin->id])
            ->postJson('/admin/reminder', [
                'id_pasien' => $patient->id,
                'id_jadwal' => $schedule->id,
                'subjek' => 'Pengingat EmailJS',
                'isi_pesan' => 'Yth. Ibu Siti Aminah, pengingat kontrol rutin.',
            ]);

        $create->assertCreated();
        $create->assertJsonPath('template_params.to_email', 'siti.aminah@gmail.com');
        $create->assertJsonPath('template_params.schedule_poli', 'Poli Penyakit Dalam (PTM)');

        $reminderId = $create->json('id');
        $this->assertDatabaseHas('email_reminders', [
            'id' => $reminderId,
            'status_kirim' => 'queued',
        ]);

        // 2. Browser melapor status `sent` setelah emailjs.send() sukses
        $this->withSession(['admin_id' => $admin->id])
            ->patchJson("/admin/reminder/{$reminderId}/status", [
                'status_kirim' => 'sent',
            ])
            ->assertOk()
            ->assertJsonPath('status_kirim', 'sent');

        $this->assertDatabaseHas('email_reminders', [
            'id' => $reminderId,
            'status_kirim' => 'sent',
        ]);

        // 3. Endpoint retry JSON mengembalikan payload EmailJS siap kirim ulang
        $this->withSession(['admin_id' => $admin->id])
            ->postJson("/admin/reminder/{$reminderId}/retry")
            ->assertOk()
            ->assertJsonPath('template_params.to_email', 'siti.aminah@gmail.com');

        // 4. Unduh PDF Jadwal Kontrol & Riwayat Kontrol langsung menghasilkan file PDF bernama pasien
        $pdfJadwal = $this->withSession(['patient_id' => $patient->id])->get('/jadwal/pdf');
        $pdfJadwal->assertOk();
        $pdfJadwal->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('Jadwal_Kontrol_Siti_Aminah_', (string) $pdfJadwal->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', $pdfJadwal->getContent());

        $pdfRiwayat = $this->withSession(['patient_id' => $patient->id])->get('/riwayat/pdf');
        $pdfRiwayat->assertOk();
        $pdfRiwayat->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('Riwayat_Kontrol_Siti_Aminah_', (string) $pdfRiwayat->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', $pdfRiwayat->getContent());
    }

    public function test_patient_can_confirm_cannot_attend_and_admin_can_reschedule(): void
    {
        $admin = Admin::create([
            'google_id' => 'google-oauth2|test-resched',
            'nama' => 'Admin PULIH',
            'email' => 'pulihapps@gmail.com',
        ]);

        $patient = Patient::create([
            'id_admin' => $admin->id,
            'nik' => '3276015405580077',
            'nama_lengkap' => 'Siti Aminah',
            'tanggal_lahir' => '1958-05-14',
            'email' => 'siti.resched@gmail.com',
            'no_hp' => '081288901122',
            'alamat' => 'Jl. Melati No. 14',
        ]);

        $schedule = ControlSchedule::create([
            'id_pasien' => $patient->id,
            'id_admin' => $admin->id,
            'tanggal_kontrol' => '2026-12-21',
            'waktu_kontrol' => '08:00:00',
            'poli_layanan' => 'Poli Penyakit Dalam (PTM)',
            'status' => 'scheduled',
        ]);

        // 1. Pasien mengonfirmasi berhalangan hadir beserta alasan
        $this->withSession(['patient_id' => $patient->id])
            ->patch("/jadwal/{$schedule->id}/konfirmasi", [
                'konfirmasi_pasien' => 'tidak_hadir',
                'alasan_tidak_hadir' => 'Sedang kurang enak badan',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('control_schedules', [
            'id' => $schedule->id,
            'konfirmasi_pasien' => 'tidak_hadir',
            'alasan_tidak_hadir' => 'Sedang kurang enak badan',
        ]);

        // 2. Peringatan muncul di Dashboard & halaman Jadwal Admin
        $dash = $this->withSession(['admin_id' => $admin->id])->get('/admin/dashboard');
        $dash->assertOk();
        $dash->assertSee('Berhalangan Hadir');
        $dash->assertSee('Sedang kurang enak badan');

        // 3. Admin menjadwalkan ulang ke tanggal baru
        $this->withSession(['admin_id' => $admin->id])
            ->patch("/admin/jadwal/{$schedule->id}/reschedule", [
                'tanggal_kontrol' => '2026-12-28',
                'waktu_kontrol' => '09:00',
                'poli_layanan' => 'Poli Penyakit Dalam (PTM)',
                'catatan' => 'Jadwal disesuaikan ke 28 Desember 2026.',
            ])
            ->assertRedirect('/admin/jadwal')
            ->assertSessionHas('rescheduled_schedule_id', $schedule->id);

        $schedule->refresh();
        $this->assertSame('2026-12-28', $schedule->tanggal_kontrol->format('Y-m-d'));
        $this->assertSame('belum_konfirmasi', $schedule->konfirmasi_pasien);
        $this->assertNull($schedule->alasan_tidak_hadir);
    }
}
