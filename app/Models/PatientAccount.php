<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientAccount extends Model
{
    protected $table = 'patient_accounts';

    public $timestamps = false;

    protected $fillable = [
        'id_pasien',
        'status',
        'dibuat_otomatis_pada',
        'terakhir_login_pada',
    ];

    protected function casts(): array
    {
        return [
            'dibuat_otomatis_pada' => 'datetime',
            'terakhir_login_pada' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'id_pasien');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
