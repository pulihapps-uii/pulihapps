<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ControlSchedule extends Model
{
    protected $table = 'control_schedules';

    protected $fillable = [
        'id_pasien',
        'id_admin',
        'tanggal_kontrol',
        'waktu_kontrol',
        'poli_layanan',
        'catatan',
        'status',
        'konfirmasi_pasien',
        'alasan_tidak_hadir',
        'dikonfirmasi_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kontrol' => 'date',
            'dikonfirmasi_pada' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'id_pasien');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin');
    }

    public function emailReminders(): HasMany
    {
        return $this->hasMany(EmailReminder::class, 'id_jadwal');
    }

    public function waktuWib(): string
    {
        $hm = substr((string) $this->waktu_kontrol, 0, 5);

        return str_replace(':', '.', $hm).' WIB';
    }

    public function waktuInput(): string
    {
        return substr((string) $this->waktu_kontrol, 0, 5);
    }

    public function tanggalLengkap(bool $denganHari = true): string
    {
        $dt = Carbon::parse($this->tanggal_kontrol)->locale('id');

        return $denganHari
            ? $dt->translatedFormat('l, j F Y')
            : $dt->translatedFormat('j F Y');
    }

    public function hariNama(): string
    {
        return Carbon::parse($this->tanggal_kontrol)->locale('id')->translatedFormat('l');
    }

    public function tanggalAngka(): string
    {
        return Carbon::parse($this->tanggal_kontrol)->format('d');
    }

    public function bulanTahunLengkap(): string
    {
        return Carbon::parse($this->tanggal_kontrol)->locale('id')->translatedFormat('F Y');
    }

    public function bulanTahunSingkat(): string
    {
        return Carbon::parse($this->tanggal_kontrol)->locale('id')->translatedFormat('M Y');
    }

    public function countdownLabel(): string
    {
        $today = Carbon::today();
        $target = Carbon::parse($this->tanggal_kontrol)->startOfDay();
        $diff = (int) $today->diffInDays($target, false);

        if ($diff === 0) {
            return 'Hari ini';
        }
        if ($diff === 1) {
            return 'Besok';
        }
        if ($diff > 1) {
            return $diff.' hari lagi';
        }

        return 'Menunggu pembaruan petugas';
    }
}
