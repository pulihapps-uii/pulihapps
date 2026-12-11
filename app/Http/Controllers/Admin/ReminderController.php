<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ControlReminderMail;
use App\Models\Admin;
use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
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

        $emailjsConfig = self::emailjsConfig();

        return view('admin.reminder', [
            'patients' => $patients,
            'patientsPayload' => $patientsPayload,
            'reminders' => $remindersQuery->get(),
            'statusFilter' => $statusFilter,
            'preselectPatientId' => $preselectPatientId,
            'preselectScheduleId' => $preselectScheduleId,
            'emailjsConfig' => $emailjsConfig,
        ]);
    }

    /**
     * FR-05 & BR-07: Simpan catatan reminder ke MySQL.
     * Bila dipanggil via fetch JSON (EmailJS di browser), kembalikan payload template_params
     * agar browser langsung mengirim lewat EmailJS lalu melapor statusnya ke `updateStatus`.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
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

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $reminder->id,
                'email_tujuan' => $reminder->email_tujuan,
                'status_url' => route('admin.reminder.status', $reminder),
                'template_params' => $this->buildTemplateParams($reminder),
            ], 201);
        }

        return $this->deliverViaLaravelMail($reminder, $admin);
    }

    /**
     * FR-06 & US-04: Kirim ulang email reminder yang sebelumnya gagal.
     */
    public function retry(Request $request, EmailReminder $reminder): RedirectResponse|JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('admin');

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $reminder->id,
                'email_tujuan' => $reminder->email_tujuan,
                'status_url' => route('admin.reminder.status', $reminder),
                'template_params' => $this->buildTemplateParams($reminder),
            ]);
        }

        return $this->deliverViaLaravelMail($reminder, $admin);
    }

    /**
     * Memperbarui status pengiriman (`sent` / `failed`) di MySQL setelah EmailJS merespons.
     */
    public function updateStatus(Request $request, EmailReminder $reminder): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('admin');

        $validated = $request->validate([
            'status_kirim' => ['required', 'in:sent,failed'],
            'error_message' => ['nullable', 'string', 'max:500'],
        ]);

        $reminder->update([
            'id_admin' => $admin->id,
            'status_kirim' => $validated['status_kirim'],
            'dikirim_pada' => now(),
        ]);

        if ($validated['status_kirim'] === 'sent') {
            $request->session()->flash(
                'toast_success',
                "Email pengingat berhasil dikirim via EmailJS ke {$reminder->email_tujuan} (Status: Terkirim)."
            );
        } else {
            $detail = trim((string) ($validated['error_message'] ?? ''));
            Log::warning('Pengiriman EmailJS gagal', [
                'reminder_id' => $reminder->id,
                'email' => $reminder->email_tujuan,
                'error' => $detail,
            ]);
            $request->session()->flash(
                'toast_error',
                "Pengiriman EmailJS ke {$reminder->email_tujuan} gagal (Status: Gagal)."
                .($detail !== '' ? " Detail: {$detail}" : '')
            );
        }

        return response()->json([
            'ok' => true,
            'id' => $reminder->id,
            'status_kirim' => $reminder->status_kirim,
        ]);
    }

    /**
     * Pratinjau penuh tampilan email bergaya slip/invoice.
     */
    public function preview(EmailReminder $reminder): View
    {
        return view('emails.control-reminder', [
            'reminder' => $reminder->load(['patient', 'schedule', 'admin']),
            'facility' => config('pulih.facility'),
        ]);
    }

    public static function emailjsConfig(): array
    {
        $publicKey = (string) config('services.emailjs.public_key', '');
        $serviceId = (string) config('services.emailjs.service_id', '');
        $templateId = (string) config('services.emailjs.template_id', '');

        return [
            'public_key' => $publicKey,
            'service_id' => $serviceId,
            'template_id' => $templateId,
            'ready' => $publicKey !== '' && $serviceId !== '' && $templateId !== '',
        ];
    }

    private function buildTemplateParams(EmailReminder $reminder): array
    {
        $reminder->loadMissing(['patient', 'schedule']);
        $facility = config('pulih.facility');
        $schedule = $reminder->schedule;

        // Jika belum dikaitkan jadwal, otomatis ambil jadwal `scheduled` terdekat milik pasien
        if (! $schedule && $reminder->patient) {
            $schedule = $reminder->patient->controlSchedules()
                ->where('status', 'scheduled')
                ->orderBy('tanggal_kontrol')
                ->orderBy('waktu_kontrol')
                ->first();

            if ($schedule) {
                $reminder->update(['id_jadwal' => $schedule->id]);
            }
        }

        $portalUrl = config('pulih.portal_url') ?: (request()->getSchemeAndHttpHost().'/login');

        return [
            'to_email' => $reminder->email_tujuan,
            'to_name' => $reminder->patient->nama_lengkap,
            'subject' => $reminder->subjek,
            'message' => $reminder->isi_pesan,
            'reference_code' => $reminder->kodeReferensi(),
            'sent_date' => now('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H.i').' WIB',
            'schedule_date' => $schedule ? $schedule->tanggalLengkap(true) : 'Belum dijadwalkan',
            'schedule_time' => $schedule ? $schedule->waktuWib() : 'Belum dijadwalkan',
            'schedule_poli' => $schedule ? $schedule->poli_layanan : 'Belum dijadwalkan',
            'facility_name' => $facility['name'],
            'facility_address' => $facility['address'],
            'facility_phone' => $facility['phone'],
            'facility_hours' => $facility['hours'],
            'portal_url' => $portalUrl,
        ];
    }

    private function deliverViaLaravelMail(EmailReminder $reminder, Admin $admin): RedirectResponse
    {
        try {
            if (
                config('mail.default') === 'smtp'
                && (! filled(config('mail.mailers.smtp.username')) || ! filled(config('mail.mailers.smtp.password')))
            ) {
                throw new \RuntimeException('Kredensial EmailJS atau SMTP belum diisi pada file .env.');
            }

            Mail::to($reminder->email_tujuan)->send(new ControlReminderMail($reminder));

            $reminder->update([
                'id_admin' => $admin->id,
                'status_kirim' => 'sent',
                'dikirim_pada' => now(),
            ]);

            return redirect()
                ->route('admin.reminder.index')
                ->with('toast_success', "Email pengingat berhasil dikirim ke {$reminder->email_tujuan} (Status: Terkirim).");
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
                ->with('toast_error', "Pengiriman ke {$reminder->email_tujuan} gagal (Status: Gagal). Detail: {$e->getMessage()}");
        }
    }
}
