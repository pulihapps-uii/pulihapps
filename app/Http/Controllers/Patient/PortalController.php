<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\ControlSchedule;
use App\Models\Patient;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PortalController extends Controller
{
    private function greetingLabel(): string
    {
        $hour = now()->hour;
        if ($hour >= 4 && $hour < 11) {
            return 'Selamat pagi';
        }
        if ($hour >= 11 && $hour < 15) {
            return 'Selamat siang';
        }
        if ($hour >= 15 && $hour < 18) {
            return 'Selamat sore';
        }

        return 'Selamat malam';
    }

    public function beranda(Request $request): View
    {
        /** @var Patient $patient */
        $patient = $request->attributes->get('patient');

        $upcoming = $patient->controlSchedules()
            ->where('status', 'scheduled')
            ->orderBy('tanggal_kontrol')
            ->orderBy('waktu_kontrol')
            ->get();

        $completedCount = $patient->controlSchedules()
            ->where('status', 'completed')
            ->count();

        $recentCompleted = $patient->controlSchedules()
            ->where('status', 'completed')
            ->orderByDesc('tanggal_kontrol')
            ->orderByDesc('waktu_kontrol')
            ->limit(3)
            ->get();

        return view('pasien.beranda', [
            'patient' => $patient,
            'greeting' => $this->greetingLabel(),
            'todayFormatted' => Carbon::now()->locale('id')->translatedFormat('l, j F Y'),
            'nearestSchedule' => $upcoming->first(),
            'otherUpcoming' => $upcoming->slice(1),
            'upcomingCount' => $upcoming->count(),
            'recentCompleted' => $recentCompleted,
            'completedCount' => $completedCount,
        ]);
    }

    public function jadwal(Request $request): View
    {
        /** @var Patient $patient */
        $patient = $request->attributes->get('patient');
        $filter = $request->query('filter', 'scheduled');

        $upcoming = $patient->controlSchedules()
            ->where('status', 'scheduled')
            ->orderBy('tanggal_kontrol')
            ->orderBy('waktu_kontrol')
            ->get();

        $cancelled = $patient->controlSchedules()
            ->where('status', 'cancelled')
            ->orderByDesc('tanggal_kontrol')
            ->get();

        return view('pasien.jadwal', [
            'patient' => $patient,
            'filter' => $filter,
            'nearestSchedule' => $upcoming->first(),
            'otherUpcoming' => $upcoming->slice(1),
            'cancelled' => $cancelled,
            'upcomingCount' => $upcoming->count(),
            'cancelledCount' => $cancelled->count(),
        ]);
    }

    public function riwayat(Request $request): View
    {
        /** @var Patient $patient */
        $patient = $request->attributes->get('patient');
        $selectedPoli = (string) $request->query('poli', 'ALL');

        $allCompleted = $patient->controlSchedules()
            ->where('status', 'completed')
            ->orderByDesc('tanggal_kontrol')
            ->orderByDesc('waktu_kontrol')
            ->get();

        $poliCounts = $allCompleted->countBy('poli_layanan');

        $filtered = $selectedPoli === 'ALL'
            ? $allCompleted
            : $allCompleted->where('poli_layanan', $selectedPoli)->values();

        return view('pasien.riwayat', [
            'patient' => $patient,
            'completedList' => $filtered,
            'totalCompleted' => $allCompleted->count(),
            'poliCounts' => $poliCounts,
            'selectedPoli' => $selectedPoli,
        ]);
    }

    public function downloadJadwalPdf(Request $request): Response
    {
        /** @var Patient $patient */
        $patient = $request->attributes->get('patient');

        $upcoming = $patient->controlSchedules()
            ->where('status', 'scheduled')
            ->orderBy('tanggal_kontrol')
            ->orderBy('waktu_kontrol')
            ->get();

        $safeName = Str::of($patient->nama_lengkap)->ascii()->replaceMatches('/[^A-Za-z0-9]+/', '_')->trim('_');
        $dateStamp = now('Asia/Jakarta')->format('Y-m-d');
        $filename = "Jadwal_Kontrol_{$safeName}_{$dateStamp}.pdf";

        $pdf = Pdf::loadView('pdf.jadwal-kontrol', [
            'patient' => $patient,
            'nearestSchedule' => $upcoming->first(),
            'upcoming' => $upcoming,
            'facility' => config('pulih.facility'),
            'printedAt' => now('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i').' WIB',
        ])->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }

    public function downloadRiwayatPdf(Request $request): Response
    {
        /** @var Patient $patient */
        $patient = $request->attributes->get('patient');

        $completedList = $patient->controlSchedules()
            ->where('status', 'completed')
            ->orderByDesc('tanggal_kontrol')
            ->orderByDesc('waktu_kontrol')
            ->get();

        $safeName = Str::of($patient->nama_lengkap)->ascii()->replaceMatches('/[^A-Za-z0-9]+/', '_')->trim('_');
        $dateStamp = now('Asia/Jakarta')->format('Y-m-d');
        $filename = "Riwayat_Kontrol_{$safeName}_{$dateStamp}.pdf";

        $pdf = Pdf::loadView('pdf.riwayat-kontrol', [
            'patient' => $patient,
            'completedList' => $completedList,
            'facility' => config('pulih.facility'),
            'printedAt' => now('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i').' WIB',
        ])->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }

    /**
     * Pasien mengonfirmasi bisa hadir atau berhalangan hadir pada jadwal kontrol miliknya.
     */
    public function confirmAttendance(Request $request, ControlSchedule $schedule): RedirectResponse
    {
        /** @var Patient $patient */
        $patient = $request->attributes->get('patient');

        abort_if($schedule->id_pasien !== $patient->id, 403);
        abort_if($schedule->status !== 'scheduled', 400);

        $validated = $request->validate([
            'konfirmasi_pasien' => ['required', 'in:hadir,tidak_hadir'],
            'alasan_pilihan' => ['nullable', 'string', 'max:120'],
            'alasan_tidak_hadir' => ['nullable', 'string', 'max:255'],
        ]);

        $choice = $validated['konfirmasi_pasien'];
        $reason = null;

        if ($choice === 'tidak_hadir') {
            $custom = trim((string) ($validated['alasan_tidak_hadir'] ?? ''));
            $picked = trim((string) ($validated['alasan_pilihan'] ?? ''));
            $reason = $custom !== '' ? $custom : ($picked !== '' ? $picked : null);
        }

        $schedule->update([
            'konfirmasi_pasien' => $choice,
            'alasan_tidak_hadir' => $reason,
            'dikonfirmasi_pada' => now(),
        ]);

        $message = $choice === 'hadir'
            ? 'Terima kasih! Konfirmasi Anda BISA HADIR untuk jadwal '.$schedule->tanggalLengkap(true).' sudah kami catat.'
            : 'Pemberitahuan BERHALANGAN HADIR sudah terkirim ke petugas administrasi. Petugas akan menjadwalkan ulang kunjungan Anda dan mengirim informasi jadwal baru ke email Anda.';

        return back()->with('patient_notice', $message);
    }
}
