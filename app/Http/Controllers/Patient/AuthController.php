<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        $activePatient = null;
        if ($pid = $request->session()->get('patient_id')) {
            $candidate = Patient::with('account')->find($pid);
            if ($candidate && $candidate->account?->isActive()) {
                $activePatient = $candidate;
            }
        }

        return view('pasien.login', [
            'activePatient' => $activePatient,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'tgl_hari' => ['required', 'integer', 'between:1,31'],
            'tgl_bulan' => ['required', 'integer', 'between:1,12'],
            'tgl_tahun' => ['required', 'integer', 'between:1900,'.date('Y')],
        ], [
            'nama_lengkap.required' => 'Mohon isi Nama Lengkap Anda sesuai KTP.',
            'tgl_hari.required' => 'Mohon pilih tanggal lahir Anda.',
            'tgl_bulan.required' => 'Mohon pilih bulan lahir Anda.',
            'tgl_tahun.required' => 'Mohon isi 4 angka tahun lahir Anda (contoh: 1958).',
            'tgl_tahun.between' => 'Tahun lahir harus terdiri dari 4 angka yang benar.',
        ]);

        $day = (int) $validated['tgl_hari'];
        $month = (int) $validated['tgl_bulan'];
        $year = (int) $validated['tgl_tahun'];

        if (! checkdate($month, $day, $year)) {
            return back()
                ->withInput()
                ->withErrors(['tgl_dob' => 'Tanggal lahir tersebut tidak ada pada kalender. Mohon periksa kembali tanggal dan bulannya.']);
        }

        $isoDob = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $normalizedInput = Patient::normalizeName($validated['nama_lengkap']);

        $candidates = Patient::with('account')
            ->whereDate('tanggal_lahir', $isoDob)
            ->get();

        $matched = $candidates->first(
            fn (Patient $p) => Patient::normalizeName($p->nama_lengkap) === $normalizedInput
        );

        if (! $matched) {
            return back()
                ->withInput()
                ->withErrors([
                    'auth' => 'Data pasien tidak ditemukan. Pastikan ejaan Nama Lengkap dan Tanggal Lahir sama persis dengan data pendaftaran di Puskesmas.',
                ]);
        }

        if (! $matched->account || ! $matched->account->isActive()) {
            return back()
                ->withInput()
                ->withErrors([
                    'auth' => 'Akun pasien atas nama tersebut sedang tidak aktif. Silakan hubungi petugas loket administrasi '.config('pulih.facility.name').'.',
                ]);
        }

        $matched->account->update(['terakhir_login_pada' => now()]);

        $request->session()->regenerate();
        $request->session()->put('patient_id', $matched->id);

        return redirect()->route('pasien.beranda');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('patient_id');

        return redirect()->route('pasien.login');
    }
}
