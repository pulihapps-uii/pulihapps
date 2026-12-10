<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ControlReminderMail;
use App\Models\Admin;
use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class ReminderController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = (string) $request->query('status', 'ALL');
        $preselectPatientId = $request->query('pasien');
        $preselectScheduleId = $request->query('jadwal');

        $patients = Patient::with([
            'controlSchedules' => fn ($q) => $q->where('status', 'scheduled')->orderBy('tanggal_kontrol'),
        ])->orderBy('nama_lengkap')->get();

        $remindersQuery = EmailReminder::with(['patient', 'admin', 'schedule'])
            ->orderByDesc('dikirim_pada')
            ->orderByDesc('id');

        if (in_array($statusFilter, ['sent', 'failed', 'queued'], true)) {
            $remindersQuery->where('status_kirim', $statusFilter);
        }

        $patientsPayload = $patients->map(function (Patient $p): array {
            return [
                'id' => $p->id,
                'nama_lengkap' => $p->nama_lengkap,
                'email' => $p->email,
                'schedules' => $p->controlSchedules->map(fn (ControlSchedule $s): array => [
                    'id' => $s->id,
                    'tanggal_lengkap' => $s->tanggalLengkap(true),
                    'waktu_wib' => $s->waktuWib(),
                    'poli_layanan' => $s->poli_layanan,
                ])->values()->all(),
            ];
        })->values()->all();

        $smtpReady = config('mail.default') === 'log'
            || (filled(config('mail.mailers.smtp.username')) && filled(config('mail.mailers.smtp.password')));

        return view('admin.reminder', [
            'patients' => $patients,
            'patientsPayload' => $patientsPayload,
            'reminders' => $remindersQuery->get(),
            'statusFilter' => $statusFilter,
            'preselectPatientId' => $preselectPatientId,
            'preselectScheduleId' => $preselectScheduleId,
            'smtpReady' => $smtpReady,
        ]);
    }

    /**
     * FR-05 & BR-07: Simpan catatan reminder & kirim via Laravel Mail (SMTP Gmail).
     */
    public function store(Request $request): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('admin');

        $validated = $request->validate([
            'id_pasien' => ['required', 'exists:patients,id'],
            'id_jadwal' => ['nullable', 'exists:control_schedules,id'],
            'subjek' => ['required', 'string', 'max:200'],
            'isi_pesan' => ['required', 'string', 'max:3000'],
        ]);

        $patient = Patient::findOrFail($validated['id_pasien']);

        $reminder = EmailReminder::create([
            'id_admin' => $admin->id,
            'id_pasien' => $patient->id,
            'id_jadwal' => $validated['id_jadwal'] ?: null,
            'subjek' => trim($validated['subjek']),
            'isi_pesan' => trim($validated['isi_pesan']),
            'email_tujuan' => $patient->email,
            'status_kirim' => 'queued',
            'created_at' => now(),
        ]);

        return $this->deliverReminder($reminder, $admin);
    }

    /**
     * FR-06 & US-04: Kirim ulang email reminder yang sebelumnya berstatus `failed`.
     */
    public function retry(Request $request, EmailReminder $reminder): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('admin');

        return $this->deliverReminder($reminder, $admin);
    }

    /**
     * Pratinjau penuh tampilan email bergaya invoice yang dikirim ke pasien.
     */
    public function preview(EmailReminder $reminder): View
    {
        return view('emails.control-reminder', [
            'reminder' => $reminder->load(['patient', 'schedule', 'admin']),
            'facility' => config('pulih.facility'),
        ]);
    }

    private function deliverReminder(EmailReminder $reminder, Admin $admin): RedirectResponse
    {
        try {
            if (
                config('mail.default') === 'smtp'
                && (! filled(config('mail.mailers.smtp.username')) || ! filled(config('mail.mailers.smtp.password')))
            ) {
                throw new \RuntimeException('MAIL_USERNAME dan MAIL_PASSWORD (App Password Gmail) belum diisi pada file .env.');
            }

            Mail::to($reminder->email_tujuan)->send(new ControlReminderMail($reminder));

            $reminder->update([
                'id_admin' => $admin->id,
                'status_kirim' => 'sent',
                'dikirim_pada' => now(),
            ]);

            return redirect()
                ->route('admin.reminder.index')
                ->with('toast_success', "Email pengingat bergaya slip resmi berhasil dikirim ke {$reminder->email_tujuan} (Status: Terkirim).");
        } catch (Throwable $e) {
            Log::error('Gagal mengirim email reminder PULIH', [
                'reminder_id' => $reminder->id,
                'email' => $reminder->email_tujuan,
                'error' => $e->getMessage(),
            ]);

            $reminder->update([
                'id_admin' => $admin->id,
                'status_kirim' => 'failed',
                'dikirim_pada' => now(),
            ]);

            return redirect()
                ->route('admin.reminder.index')
                ->with('toast_error', "Pengiriman ke {$reminder->email_tujuan} gagal tercatat (Status: Gagal). Detail: {$e->getMessage()}");
        }
    }
}
