<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use App\Models\Patient;
use App\Models\PatientAccount;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalPatients = Patient::count();
        $activeAccounts = PatientAccount::where('status', 'active')->count();
        $upcomingCount = ControlSchedule::where('status', 'scheduled')->count();
        $completedCount = ControlSchedule::where('status', 'completed')->count();

        $totalReminders = EmailReminder::count();
        $sentReminders = EmailReminder::where('status_kirim', 'sent')->count();
        $failedReminders = EmailReminder::where('status_kirim', 'failed')->count();
        $sentRate = $totalReminders > 0 ? (int) round(($sentReminders / $totalReminders) * 100) : 100;

        $upcomingSchedules = ControlSchedule::with('patient')
            ->where('status', 'scheduled')
            ->orderBy('tanggal_kontrol')
            ->orderBy('waktu_kontrol')
            ->limit(6)
            ->get();

        $rescheduleRequests = ControlSchedule::with('patient')
            ->where('status', 'scheduled')
            ->where('konfirmasi_pasien', 'tidak_hadir')
            ->orderByDesc('dikonfirmasi_pada')
            ->get();

        $recentReminders = EmailReminder::with(['patient', 'admin'])
            ->orderByDesc('dikirim_pada')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('admin.dashboard', [
            'stats' => [
                'total_patients' => $totalPatients,
                'active_accounts' => $activeAccounts,
                'upcoming_count' => $upcomingCount,
                'completed_count' => $completedCount,
                'total_reminders' => $totalReminders,
                'sent_reminders' => $sentReminders,
                'failed_reminders' => $failedReminders,
                'sent_rate' => $sentRate,
            ],
            'upcomingSchedules' => $upcomingSchedules,
            'rescheduleRequests' => $rescheduleRequests,
            'recentReminders' => $recentReminders,
            'emailjsConfig' => ReminderController::emailjsConfig(),
        ]);
    }
}
