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

        $query = ControlSchedule::with('patient');

        if (in_array($tab, ['scheduled', 'completed', 'cancelled'], true)) {
            $query->where('status', $tab);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('poli_layanan', 'like', "%{$search}%")
                    ->orWhere('catatan', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($p) => $p->where('nama_lengkap', 'like', "%{$search}%"));
            });
        }

        $schedules = $query
            ->orderByRaw("CASE WHEN status = 'scheduled' THEN 0 ELSE 1 END ASC")
            ->orderByDesc('tanggal_kontrol')
            ->get();

        return view('admin.jadwal', [
            'schedules' => $schedules,
            'patients' => Patient::orderBy('nama_lengkap')->get(),
            'tab' => $tab,
            'search' => $search,
            'preselectPatientId' => $preselectPatientId,
            'editingSchedule' => $editingSchedule,
            'tabCounts' => [
                'ALL' => ControlSchedule::count(),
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
}
