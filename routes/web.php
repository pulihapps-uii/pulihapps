<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GoogleAuthController;
use App\Http\Controllers\Admin\PatientController;
use App\Http\Controllers\Admin\ReminderController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Patient\AuthController as PatientAuthController;
use App\Http\Controllers\Patient\PortalController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Portal Pasien (Tanpa Tautan / Tombol Admin — Isolasi Penuh)
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return session()->has('patient_id')
        ? redirect()->route('pasien.beranda')
        : redirect()->route('pasien.login');
});

Route::get('/login', [PatientAuthController::class, 'showLogin'])->name('pasien.login');
Route::post('/login', [PatientAuthController::class, 'login'])->name('pasien.login.submit');
Route::post('/keluar', [PatientAuthController::class, 'logout'])->name('pasien.logout');

Route::middleware('patient.auth')->group(function () {
    Route::get('/beranda', [PortalController::class, 'beranda'])->name('pasien.beranda');
    Route::get('/jadwal', [PortalController::class, 'jadwal'])->name('pasien.jadwal');
    Route::patch('/jadwal/{schedule}/konfirmasi', [PortalController::class, 'confirmAttendance'])->name('pasien.jadwal.konfirmasi');
    Route::get('/jadwal/pdf', [PortalController::class, 'downloadJadwalPdf'])->name('pasien.jadwal.pdf');
    Route::get('/riwayat', [PortalController::class, 'riwayat'])->name('pasien.riwayat');
    Route::get('/riwayat/pdf', [PortalController::class, 'downloadRiwayatPdf'])->name('pasien.riwayat.pdf');
});

/*
|--------------------------------------------------------------------------
| Panel Administrasi Faskes (Google OAuth Khusus Email Layanan Kesehatan)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', function () {
        return session()->has('admin_id')
            ? redirect()->route('admin.dashboard')
            : redirect()->route('admin.login');
    });

    Route::get('/login', [GoogleAuthController::class, 'showLogin'])->name('login');
    Route::get('/auth/google', [GoogleAuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
    Route::post('/auth/google/local-simulate', [GoogleAuthController::class, 'localSimulateGoogle'])->name('auth.google.local');
    Route::post('/keluar', [GoogleAuthController::class, 'logout'])->name('logout');

    Route::middleware('admin.auth')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/pasien', [PatientController::class, 'index'])->name('pasien.index');
        Route::post('/pasien', [PatientController::class, 'store'])->name('pasien.store');
        Route::put('/pasien/{patient}', [PatientController::class, 'update'])->name('pasien.update');
        Route::patch('/pasien/{patient}/toggle-account', [PatientController::class, 'toggleAccount'])->name('pasien.toggle');

        Route::get('/jadwal', [ScheduleController::class, 'index'])->name('jadwal.index');
        Route::post('/jadwal', [ScheduleController::class, 'store'])->name('jadwal.store');
        Route::put('/jadwal/{schedule}', [ScheduleController::class, 'update'])->name('jadwal.update');
        Route::patch('/jadwal/{schedule}/reschedule', [ScheduleController::class, 'reschedule'])->name('jadwal.reschedule');
        Route::patch('/jadwal/{schedule}/complete', [ScheduleController::class, 'markCompleted'])->name('jadwal.complete');

        Route::get('/reminder', [ReminderController::class, 'index'])->name('reminder.index');
        Route::post('/reminder', [ReminderController::class, 'store'])->name('reminder.store');
        Route::post('/reminder/{reminder}/retry', [ReminderController::class, 'retry'])->name('reminder.retry');
        Route::patch('/reminder/{reminder}/status', [ReminderController::class, 'updateStatus'])->name('reminder.status');
        Route::get('/reminder/{reminder}/preview', [ReminderController::class, 'preview'])->name('reminder.preview');
    });
});
