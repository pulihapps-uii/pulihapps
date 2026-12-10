<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Http\Request;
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
}
