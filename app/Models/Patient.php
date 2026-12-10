<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Patient extends Model
{
    protected $table = 'patients';

    protected $fillable = [
        'id_admin',
        'nik',
        'nama_lengkap',
        'tanggal_lahir',
        'email',
        'no_hp',
        'alamat',
        'catatan_admin',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
        ];
    }

    /**
     * FR-03 & BR-02: Pembuatan akun pasien otomatis berstatus `active`
     * begitu data registrasi awal pasien disimpan oleh Admin.
     */
    protected static function booted(): void
    {
        static::created(function (Patient $patient): void {
            PatientAccount::firstOrCreate(
                ['id_pasien' => $patient->id],
                [
                    'status' => 'active',
                    'dibuat_otomatis_pada' => $patient->created_at ?? now(),
                ]
            );
        });
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin');
    }

    public function account(): HasOne
    {
        return $this->hasOne(PatientAccount::class, 'id_pasien');
    }

    public function controlSchedules(): HasMany
    {
        return $this->hasMany(ControlSchedule::class, 'id_pasien');
    }

    public function emailReminders(): HasMany
    {
        return $this->hasMany(EmailReminder::class, 'id_pasien');
    }

    public static function normalizeName(string $raw): string
    {
        $clean = mb_strtolower(trim(preg_replace('/\s+/', ' ', $raw) ?? ''));
        $clean = preg_replace('/^(ibu|bapak|pak|bu|ny\.|ny|tn\.|tn)\s+/iu', '', $clean) ?? $clean;

        return trim($clean);
    }

    public function tanggalLahirIndonesia(): string
    {
        if (! $this->tanggal_lahir) {
            return '-';
        }

        return Carbon::parse($this->tanggal_lahir)
            ->locale('id')
            ->translatedFormat('j F Y');
    }
}
