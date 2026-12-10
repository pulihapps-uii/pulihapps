<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_admin')
                ->constrained('admins')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('id_pasien')
                ->constrained('patients')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('id_jadwal')
                ->nullable()
                ->constrained('control_schedules')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('subjek', 200);
            $table->text('isi_pesan');
            $table->string('email_tujuan', 191);
            $table->enum('status_kirim', ['queued', 'sent', 'failed'])->default('queued');
            $table->dateTime('dikirim_pada')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->index(['status_kirim', 'dikirim_pada'], 'idx_reminders_status_waktu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_reminders');
    }
};
