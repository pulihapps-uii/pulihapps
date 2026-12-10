<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_pasien')
                ->unique()
                ->constrained('patients')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->dateTime('dibuat_otomatis_pada')->useCurrent();
            $table->dateTime('terakhir_login_pada')->nullable();

            $table->index('status', 'idx_patient_accounts_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_accounts');
    }
};
