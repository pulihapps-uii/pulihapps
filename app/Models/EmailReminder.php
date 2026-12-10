<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailReminder extends Model
{
    protected $table = 'email_reminders';

    public $timestamps = false;

    protected $fillable = [
        'id_admin',
        'id_pasien',
        'id_jadwal',
        'subjek',
        'isi_pesan',
        'email_tujuan',
        'status_kirim',
        'dikirim_pada',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'dikirim_pada' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'id_pasien');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(ControlSchedule::class, 'id_jadwal');
    }

    public function kodeReferensi(): string
    {
        $year = ($this->created_at ?? now())->format('Y');

        return sprintf('PLH-%s-%04d', $year, $this->id);
    }
}
