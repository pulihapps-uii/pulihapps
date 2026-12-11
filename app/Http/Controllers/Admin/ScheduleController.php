<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\ControlSchedule;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'ALL');
        $search = trim((string) $request->query('q', ''));
        $preselectPatientId = $request->query('pasien');
        $editingSchedule = $request->query('edit') ? ControlSchedule::find($request->query('edit')) : null;
        $reschedulingSchedule = $request->query('reschedule')
            ? ControlSchedule::with('patient')->find($request->query('reschedule'))
            : null;

        $query = ControlSchedule::with('patient');

        if ($tab === 'reschedule') {
            $query->where('status', 'scheduled')
                ->where('konfirmasi_pasien', 'tidak_hadir');
        } elseif (in_array($tab, ['scheduled', 'completed', 'cancelled'], true)) {
            $query->where('status', $tab);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('poli_layanan', 'like', "%{$search}%")
                    ->orWhere('catatan', 'like', "%{$search}%")
                    ->orWhere('alasan_tidak_hadir', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($p) => $p->where('nama_lengkap', 'like', "%{$search}%"));
            });
        }

        $schedules = $query
            ->orderByRaw("CASE WHEN status = 'scheduled' AND konfirmasi_pasien = 'tidak_hadir' THEN 0 WHEN status = 'scheduled' THEN 1 ELSE 2 END ASC")
            ->orderByDesc('tanggal_kontrol')
            ->get();

        return view('admin.jadwal', [
            'schedules' => $schedules,
            'patients' => Patient::orderBy('nama_lengkap')->get(),
            'tab' => $tab,
            'search' => $search,
            'preselectPatientId' => $preselectPatientId,
            'editingSchedule' => $editingSchedule,
            'reschedulingSchedule' => $reschedulingSchedule,
            'tabCounts' => [
                'ALL' => ControlSchedule::count(),
                'reschedule' => ControlSchedule::where('status', 'scheduled')->where('konfirmasi_pasien', 'tidak_hadir')->count(),
                'scheduled' => ControlSchedule::where('status', 'scheduled')->count(),
                'completed' => ControlSchedule::where('status', 'completed')->count(),
                'cancelled' => ControlSchedule::where('status', 'cancelled')->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('admin');

        $validated = $request->validate([
            'id_pasien' => ['required', 'exists:patients,id'],
            'tanggal_kontrol' => ['required', 'date'],
            'waktu_kontrol' => ['required', 'date_format:H:i'],
            'poli_layanan' => ['required', 'string', 'max:120'],
            'status' => ['required', 'in:scheduled,completed,cancelled'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        ControlSchedule::create([
            'id_pasien' => $validated['id_pasien'],
            'id_admin' => $admin->id,
            'tanggal_kontrol' => $validated['tanggal_kontrol'],
            'waktu_kontrol' => $validated['waktu_kontrol'].':00',
            'poli_layanan' => $validated['poli_layanan'],
            'status' => $validated['status'],
            'catatan' => trim((string) ($validated['catatan'] ?? '')) ?: 'Mohon hadir 15 menit lebih awal serta membawa KTP dan buku kontrol berobat.',
        ]);

        return redirect()
            ->route('admin.jadwal.index')
            ->with('toast_success', 'Jadwal kontrol berhasil disimpan ke database MySQL dan langsung tampil di halaman pasien.');
    }

    public function update(Request $request, ControlSchedule $schedule): RedirectResponse
    {
        $validated = $request->validate([
            'id_pasien' => ['required', 'exists:patients,id'],
            'tanggal_kontrol' => ['required', 'date'],
            'waktu_kontrol' => ['required', 'date_format:H:i'],
            'poli_layanan' => ['required', 'string', 'max:120'],
            'status' => ['required', 'in:scheduled,completed,cancelled'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $schedule->update([
            'id_pasien' => $validated['id_pasien'],
            'tanggal_kontrol' => $validated['tanggal_kontrol'],
            'waktu_kontrol' => $validated['waktu_kontrol'].':00',
            'poli_layanan' => $validated['poli_layanan'],
            'status' => $validated['status'],
            'catatan' => trim((string) ($validated['catatan'] ?? '')),
        ]);

        return redirect()
            ->route('admin.jadwal.index')
            ->with('toast_success', 'Data jadwal/riwayat kontrol berhasil diperbarui.');
    }

    public function markCompleted(ControlSchedule $schedule): RedirectResponse
    {
        $schedule->update([
            'status' => 'completed',
            'catatan' => str_starts_with((string) $schedule->catatan, 'Mohon hadir')
                ? 'Kontrol telah selesai dilaksanakan sesuai jadwal.'
                : $schedule->catatan,
        ]);

        return back()->with('toast_success', 'Jadwal ditandai Selesai dan otomatis pindah ke Riwayat Kontrol pasien.');
    }

    /**
     * Admin menjadwalkan ulang kontrol pasien yang berhalangan hadir.
     */
    public function reschedule(Request $request, ControlSchedule $schedule): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('admin');

        $validated = $request->validate([
            'tanggal_kontrol' => ['required', 'date'],
            'waktu_kontrol' => ['required', 'date_format:H:i'],
            'poli_layanan' => ['required', 'string', 'max:120'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $schedule->update([
            'id_admin' => $admin->id,
            'tanggal_kontrol' => $validated['tanggal_kontrol'],
            'waktu_kontrol' => $validated['waktu_kontrol'].':00',
            'poli_layanan' => $validated['poli_layanan'],
            'status' => 'scheduled',
            'konfirmasi_pasien' => 'belum_konfirmasi',
            'alasan_tidak_hadir' => null,
            'dikonfirmasi_pada' => null,
            'catatan' => trim((string) ($validated['catatan'] ?? '')) ?: 'Jadwal kontrol telah disesuaikan ulang oleh petugas administrasi.',
        ]);

        return redirect()
            ->route('admin.jadwal.index')
            ->with('toast_success', 'Jadwal kontrol berhasil dijadwalkan ulang! Silakan kirim pemberitahuan jadwal baru ke email pasien.')
            ->with('rescheduled_schedule_id', $schedule->id);
    }
}
