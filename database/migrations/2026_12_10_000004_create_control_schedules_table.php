<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('control_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_pasien')
                ->constrained('patients')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('id_admin')
                ->constrained('admins')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->date('tanggal_kontrol');
            $table->time('waktu_kontrol');
            $table->string('poli_layanan', 120);
            $table->text('catatan')->nullable();
            $table->enum('status', ['scheduled', 'completed', 'cancelled'])->default('scheduled');
            $table->timestamps();

            $table->index(['id_pasien', 'status', 'tanggal_kontrol'], 'idx_schedules_pasien_status_tgl');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('control_schedules');
    }
};
