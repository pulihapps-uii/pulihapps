<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use App\Models\PatientAccount;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $adminId = $request->session()->get('admin_id');

        if (! $adminId) {
            return redirect()->route('admin.login');
        }

        $admin = Admin::find($adminId);

        if (! $admin) {
            $request->session()->forget('admin_id');

            return redirect()->route('admin.login');
        }

        $request->attributes->set('admin', $admin);
        View::share('currentAdmin', $admin);
        View::share('sidebarCounts', [
            'active_patients' => PatientAccount::where('status', 'active')->count(),
            'upcoming_schedules' => ControlSchedule::where('status', 'scheduled')->count(),
            'reschedule_needed' => ControlSchedule::where('status', 'scheduled')
                ->where('konfirmasi_pasien', 'tidak_hadir')
                ->count(),
            'failed_reminders' => EmailReminder::where('status_kirim', 'failed')->count(),
            'total_reminders' => EmailReminder::count(),
        ]);

        return $next($request);
    }
}
