<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Admin extends Model
{
    protected $table = 'admins';

    protected $fillable = [
        'google_id',
        'nama',
        'email',
        'avatar',
    ];

    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class, 'id_admin');
    }

    public function controlSchedules(): HasMany
    {
        return $this->hasMany(ControlSchedule::class, 'id_admin');
    }

    public function emailReminders(): HasMany
    {
        return $this->hasMany(EmailReminder::class, 'id_admin');
    }

    public function initials(): string
    {
        $base = trim(explode(',', $this->nama)[0] ?? $this->nama);
        $parts = preg_split('/\s+/', $base) ?: [];

        if (count($parts) >= 2) {
            return strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[1], 0, 1));
        }

        return strtoupper(mb_substr($base, 0, 2)) ?: 'AD';
    }
}
