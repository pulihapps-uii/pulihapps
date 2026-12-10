<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'ALL');
        $editingPatient = null;

        if ($editId = $request->query('edit')) {
            $editingPatient = Patient::find($editId);
        }

        $query = Patient::with('account')
            ->withCount([
                'controlSchedules as scheduled_count' => fn ($q) => $q->where('status', 'scheduled'),
            ])
            ->orderByDesc('created_at');

        if (in_array($status, ['active', 'inactive'], true)) {
            $query->whereHas('account', fn ($q) => $q->where('status', $status));
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }

        return view('admin.pasien', [
            'patients' => $query->get(),
            'totalPatients' => Patient::count(),
            'search' => $search,
            'statusFilter' => $status,
            'editingPatient' => $editingPatient,
            'openForm' => $request->query('aksi') === 'baru' || $editingPatient !== null || $request->session()->has('errors'),
        ]);
    }

    /**
     * FR-02 & FR-03: Simpan registrasi awal pasien -> akun otomatis `active`.
     */
    public function store(Request $request): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('admin');

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'nik' => ['required', 'digits:16', 'unique:patients,nik'],
            'email' => ['required', 'email:rfc', 'max:191', 'unique:patients,email'],
            'no_hp' => ['required', 'string', 'max:25'],
            'alamat' => ['required', 'string', 'max:500'],
            'catatan_admin' => ['nullable', 'string', 'max:1000'],
        ], [
            'nik.digits' => 'NIK wajib terdiri dari tepat 16 digit angka.',
            'nik.unique' => 'NIK tersebut sudah terdaftar pada pasien lain.',
            'email.unique' => 'Alamat email tersebut sudah digunakan oleh pasien lain.',
        ]);

        $patient = Patient::create([
            'id_admin' => $admin->id,
            'nik' => $validated['nik'],
            'nama_lengkap' => trim($validated['nama_lengkap']),
            'tanggal_lahir' => $validated['tanggal_lahir'],
            'email' => mb_strtolower(trim($validated['email'])),
            'no_hp' => trim($validated['no_hp']),
            'alamat' => trim($validated['alamat']),
            'catatan_admin' => isset($validated['catatan_admin']) ? trim($validated['catatan_admin']) : null,
        ]);

        return redirect()
            ->route('admin.pasien.index')
            ->with('toast_success', "Pasien {$patient->nama_lengkap} berhasil diregistrasi dan akun pasien langsung AKTIF secara otomatis.")
            ->with('auto_created_patient_id', $patient->id);
    }

    public function update(Request $request, Patient $patient): RedirectResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'nik' => ['required', 'digits:16', Rule::unique('patients', 'nik')->ignore($patient->id)],
            'email' => ['required', 'email:rfc', 'max:191', Rule::unique('patients', 'email')->ignore($patient->id)],
            'no_hp' => ['required', 'string', 'max:25'],
            'alamat' => ['required', 'string', 'max:500'],
            'catatan_admin' => ['nullable', 'string', 'max:1000'],
        ]);

        $patient->update([
            'nik' => $validated['nik'],
            'nama_lengkap' => trim($validated['nama_lengkap']),
            'tanggal_lahir' => $validated['tanggal_lahir'],
            'email' => mb_strtolower(trim($validated['email'])),
            'no_hp' => trim($validated['no_hp']),
            'alamat' => trim($validated['alamat']),
            'catatan_admin' => isset($validated['catatan_admin']) ? trim($validated['catatan_admin']) : null,
        ]);

        return redirect()
            ->route('admin.pasien.index')
            ->with('toast_success', "Data administrasi pasien {$patient->nama_lengkap} berhasil diperbarui.");
    }

    public function toggleAccount(Patient $patient): RedirectResponse
    {
        $account = $patient->account()->firstOrCreate(
            ['id_pasien' => $patient->id],
            ['status' => 'active', 'dibuat_otomatis_pada' => now()]
        );

        $nextStatus = $account->status === 'active' ? 'inactive' : 'active';
        $account->update(['status' => $nextStatus]);

        $label = $nextStatus === 'active' ? 'Aktif' : 'Nonaktif';

        return back()->with('toast_success', "Status akun {$patient->nama_lengkap} diubah menjadi {$label}.");
    }
}
