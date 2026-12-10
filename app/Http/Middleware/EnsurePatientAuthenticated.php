<?php

namespace App\Http\Middleware;

use App\Models\Patient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsurePatientAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $patientId = $request->session()->get('patient_id');

        if (! $patientId) {
            return redirect()->route('pasien.login');
        }

        $patient = Patient::with('account')->find($patientId);

        if (! $patient || ! $patient->account || ! $patient->account->isActive()) {
            $request->session()->forget('patient_id');

            return redirect()
                ->route('pasien.login')
                ->withErrors(['auth' => 'Sesi pasien berakhir atau akun tidak aktif. Silakan masuk kembali.']);
        }

        $request->attributes->set('patient', $patient);
        View::share('currentPatient', $patient);

        return $next($request);
    }
}
