<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Cuti\AtasanCutiController;
use App\Http\Controllers\Cuti\HrdApprovalCutiController;
use App\Http\Controllers\Cuti\PengajuanCutiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Guest Auth Routes
Route::middleware(['guest', 'prevent-back-history'])->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');

    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

// Authenticated ERP Routes
Route::middleware(['auth', 'prevent-back-history'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Modul Pengajuan Cuti Karyawan (Langkah 1 - 6)
    Route::prefix('cuti')->name('cuti.')->group(function () {
        Route::get('/', [PengajuanCutiController::class, 'index'])->name('index');
        Route::get('/ajukan', [PengajuanCutiController::class, 'create'])->name('create');
        Route::post('/store', [PengajuanCutiController::class, 'store'])->name('store');
        Route::get('/sub-cuti/{jenisCuti}', [PengajuanCutiController::class, 'subCuti'])->name('sub-cuti');

        Route::get('/{pengajuan}', [PengajuanCutiController::class, 'show'])->name('show');
        Route::get('/{pengajuan}/cetak', [PengajuanCutiController::class, 'cetak'])->name('cetak');
        Route::get('/{pengajuan}/pdf', [PengajuanCutiController::class, 'pdf'])->name('pdf');
        Route::post('/{pengajuan}/upload-scan', [PengajuanCutiController::class, 'uploadScanAndSubmit'])->name('upload-scan');
        Route::get('/{pengajuan}/scan', [PengajuanCutiController::class, 'downloadScan'])->name('download-scan');
        Route::delete('/{pengajuan}', [PengajuanCutiController::class, 'destroy'])->name('destroy');
    });

    // Monitoring Tim Atasan (Atasan & HRD)
    Route::middleware('role:atasan,hrd,admin')->prefix('atasan')->name('atasan.')->group(function () {
        Route::get('/cuti', [AtasanCutiController::class, 'index'])->name('cuti.index');
    });

    // Modul Verifikasi & Persetujuan Staff HRD (Langkah 7)
    Route::middleware('role:hrd,admin')->prefix('hrd')->name('hrd.')->group(function () {
        Route::get('/cuti', [HrdApprovalCutiController::class, 'index'])->name('cuti.index');
        Route::get('/cuti/{pengajuan}', [HrdApprovalCutiController::class, 'show'])->name('cuti.show');
        Route::post('/cuti/{pengajuan}/approve', [HrdApprovalCutiController::class, 'approveHrd'])->name('cuti.approve');
        Route::post('/cuti/{pengajuan}/reject', [HrdApprovalCutiController::class, 'rejectHrd'])->name('cuti.reject');
    });
});
