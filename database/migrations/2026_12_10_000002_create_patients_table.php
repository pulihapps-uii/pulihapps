<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_admin')
                ->constrained('admins')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->char('nik', 16)->unique();
            $table->string('nama_lengkap', 150);
            $table->date('tanggal_lahir');
            $table->string('email', 191)->unique();
            $table->string('no_hp', 25);
            $table->text('alamat');
            $table->text('catatan_admin')->nullable();
            $table->timestamps();

            $table->index(['nama_lengkap', 'tanggal_lahir'], 'idx_patients_login_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
