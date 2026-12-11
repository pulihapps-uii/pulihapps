<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('control_schedules', function (Blueprint $table) {
            if (! Schema::hasColumn('control_schedules', 'konfirmasi_pasien')) {
                $table->enum('konfirmasi_pasien', ['belum_konfirmasi', 'hadir', 'tidak_hadir'])
                    ->default('belum_konfirmasi')
                    ->after('status');
            }
            if (! Schema::hasColumn('control_schedules', 'alasan_tidak_hadir')) {
                $table->string('alasan_tidak_hadir', 255)
                    ->nullable()
                    ->after('konfirmasi_pasien');
            }
            if (! Schema::hasColumn('control_schedules', 'dikonfirmasi_pada')) {
                $table->dateTime('dikonfirmasi_pada')
                    ->nullable()
                    ->after('alasan_tidak_hadir');
            }
        });
    }

    public function down(): void
    {
        Schema::table('control_schedules', function (Blueprint $table) {
            $table->dropColumn(['konfirmasi_pasien', 'alasan_tidak_hadir', 'dikonfirmasi_pada']);
        });
    }
};
