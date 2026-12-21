<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\SecuritySetupController;
use App\Http\Controllers\Cuti\HolidayController;
use App\Http\Controllers\Cuti\HrdApprovalCutiController;
use App\Http\Controllers\Cuti\HrdKaryawanController;
use App\Http\Controllers\Cuti\HrdLaporanController;
use App\Http\Controllers\Cuti\HrdStationController;
use App\Http\Controllers\Cuti\PengajuanCutiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Procurement\HrdApprovalProcurementController;
use App\Http\Controllers\Procurement\PengajuanCarController;
use App\Http\Controllers\Procurement\PengajuanMprController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Guest Auth Routes (Akun dibuat langsung via database; login menggunakan NIK & Password)
Route::middleware(['guest', 'prevent-back-history'])->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Authenticated Onboarding & Logout Routes (sebelum selesai set PIN & ganti sandi awal)
Route::middleware(['auth', 'prevent-back-history'])->group(function () {
    Route::get('/security/setup-pin', [SecuritySetupController::class, 'showPinSetup'])->name('security.pin.show');
    Route::post('/security/setup-pin', [SecuritySetupController::class, 'storePinSetup'])->name('security.pin.store');

    Route::get('/security/change-password', [SecuritySetupController::class, 'showPasswordChange'])->name('security.password.show');
    Route::post('/security/change-password', [SecuritySetupController::class, 'storePasswordChange'])->name('security.password.store');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// Authenticated & Security-Verified ERP Routes
Route::middleware(['auth', 'security.ready', 'prevent-back-history'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/users/{user}/avatar', [ProfileController::class, 'avatar'])->name('avatar.show');

    // Notifikasi In-App
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read_all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    // Modul Pengajuan Cuti Karyawan (Langkah 1 - 6)
    Route::prefix('cuti')->name('cuti.')->group(function () {
        Route::get('/', [PengajuanCutiController::class, 'index'])->name('index');
        Route::get('/ajukan', [PengajuanCutiController::class, 'create'])->name('create');
        Route::post('/store', [PengajuanCutiController::class, 'store'])->name('store');
        Route::get('/sub-cuti/{jenisCuti}', [PengajuanCutiController::class, 'subCuti'])->name('sub-cuti');

        Route::get('/{pengajuan}', [PengajuanCutiController::class, 'show'])->name('show');
        Route::get('/{pengajuan}/edit', [PengajuanCutiController::class, 'edit'])->name('edit');
        Route::put('/{pengajuan}', [PengajuanCutiController::class, 'update'])->name('update');
        Route::get('/{pengajuan}/cetak', [PengajuanCutiController::class, 'cetak'])->name('cetak');
        Route::get('/{pengajuan}/pdf', [PengajuanCutiController::class, 'pdf'])->name('pdf');
        Route::post('/{pengajuan}/upload-scan', [PengajuanCutiController::class, 'uploadScanAndSubmit'])->name('upload-scan');
        Route::get('/{pengajuan}/scan', [PengajuanCutiController::class, 'downloadScan'])->name('download-scan');
        Route::delete('/{pengajuan}', [PengajuanCutiController::class, 'destroy'])->name('destroy');
    });

    // Modul Pengajuan CAR (Cash Advance Request)
    Route::prefix('car')->name('car.')->group(function () {
        Route::get('/', [PengajuanCarController::class, 'index'])->name('index');
        Route::get('/ajukan', [PengajuanCarController::class, 'create'])->name('create');
        Route::post('/store', [PengajuanCarController::class, 'store'])->name('store');

        Route::get('/{car}', [PengajuanCarController::class, 'show'])->name('show');
        Route::get('/{car}/edit', [PengajuanCarController::class, 'edit'])->name('edit');
        Route::put('/{car}', [PengajuanCarController::class, 'update'])->name('update');
        Route::get('/{car}/cetak', [PengajuanCarController::class, 'cetak'])->name('cetak');
        Route::get('/{car}/pdf', [PengajuanCarController::class, 'pdf'])->name('pdf');
        Route::post('/{car}/upload-scan', [PengajuanCarController::class, 'uploadScanAndSubmit'])->name('upload-scan');
        Route::get('/{car}/scan', [PengajuanCarController::class, 'downloadScan'])->name('download-scan');
        Route::get('/{car}/item/{detail}/lampiran', [PengajuanCarController::class, 'downloadItemAttachment'])->name('download-item-doc');
        Route::delete('/{car}', [PengajuanCarController::class, 'destroy'])->name('destroy');
    });

    // Modul Pengajuan MPR (Material/Service Procurement Request)
    Route::prefix('mpr')->name('mpr.')->group(function () {
        Route::get('/', [PengajuanMprController::class, 'index'])->name('index');
        Route::get('/ajukan', [PengajuanMprController::class, 'create'])->name('create');
        Route::post('/store', [PengajuanMprController::class, 'store'])->name('store');

        Route::get('/{mpr}', [PengajuanMprController::class, 'show'])->name('show');
        Route::get('/{mpr}/edit', [PengajuanMprController::class, 'edit'])->name('edit');
        Route::put('/{mpr}', [PengajuanMprController::class, 'update'])->name('update');
        Route::get('/{mpr}/cetak', [PengajuanMprController::class, 'cetak'])->name('cetak');
        Route::get('/{mpr}/pdf', [PengajuanMprController::class, 'pdf'])->name('pdf');
        Route::post('/{mpr}/upload-scan', [PengajuanMprController::class, 'uploadScanAndSubmit'])->name('upload-scan');
        Route::get('/{mpr}/scan', [PengajuanMprController::class, 'downloadScan'])->name('download-scan');
        Route::get('/{mpr}/lampiran', [PengajuanMprController::class, 'downloadAttachment'])->name('download-doc');
        Route::delete('/{mpr}', [PengajuanMprController::class, 'destroy'])->name('destroy');
    });

    // Modul Verifikasi & Manajemen HRD (Role HRD)
    Route::middleware('role:hrd')->prefix('hrd')->name('hrd.')->group(function () {
        Route::get('/cuti', [HrdApprovalCutiController::class, 'index'])->name('cuti.index');
        Route::get('/cuti/{pengajuan}', [HrdApprovalCutiController::class, 'show'])->name('cuti.show');

        Route::get('/car', [HrdApprovalProcurementController::class, 'indexCar'])->name('car.index');
        Route::get('/car/{car}', [HrdApprovalProcurementController::class, 'showCar'])->name('car.show');

        Route::get('/mpr', [HrdApprovalProcurementController::class, 'indexMpr'])->name('mpr.index');
        Route::get('/mpr/{mpr}', [HrdApprovalProcurementController::class, 'showMpr'])->name('mpr.show');

        Route::get('/karyawan', [HrdKaryawanController::class, 'index'])->name('karyawan.index');
        Route::get('/stations', [HrdStationController::class, 'index'])->name('stations.index');
        Route::get('/holidays', [HolidayController::class, 'index'])->name('holidays.index');
        Route::get('/laporan', [HrdLaporanController::class, 'index'])->name('laporan.index');

        // Semua aksi keputusan & perubahan data HRD serta export data wajib verifikasi PIN 6 digit
        Route::middleware('pin.confirm')->group(function () {
            Route::post('/cuti/{pengajuan}/approve', [HrdApprovalCutiController::class, 'approveHrd'])->name('cuti.approve');
            Route::post('/cuti/{pengajuan}/reject', [HrdApprovalCutiController::class, 'rejectHrd'])->name('cuti.reject');

            Route::post('/car/{car}/approve', [HrdApprovalProcurementController::class, 'approveCar'])->name('car.approve');
            Route::post('/car/{car}/reject', [HrdApprovalProcurementController::class, 'rejectCar'])->name('car.reject');

            Route::post('/mpr/{mpr}/approve', [HrdApprovalProcurementController::class, 'approveMpr'])->name('mpr.approve');
            Route::post('/mpr/{mpr}/reject', [HrdApprovalProcurementController::class, 'rejectMpr'])->name('mpr.reject');

            Route::put('/karyawan/settings', [HrdKaryawanController::class, 'updateSettings'])->name('karyawan.settings');
            Route::put('/karyawan/{karyawan}', [HrdKaryawanController::class, 'update'])->name('karyawan.update');
            Route::post('/karyawan/{karyawan}/reset-pin', [HrdKaryawanController::class, 'resetPin'])->name('karyawan.reset-pin');
            Route::post('/karyawan/{karyawan}/reset-password', [HrdKaryawanController::class, 'resetPassword'])->name('karyawan.reset-password');
            Route::post('/karyawan/{karyawan}/reset-password-pin', [HrdKaryawanController::class, 'resetPasswordAndPin'])->name('karyawan.reset-password-pin');

            Route::post('/stations', [HrdStationController::class, 'store'])->name('stations.store');
            Route::put('/stations/{station}', [HrdStationController::class, 'update'])->name('stations.update');
            Route::delete('/stations/{station}', [HrdStationController::class, 'destroy'])->name('stations.destroy');

            Route::post('/holidays', [HolidayController::class, 'store'])->name('holidays.store');
            Route::post('/holidays/sync', [HolidayController::class, 'sync'])->name('holidays.sync');
            Route::put('/holidays/{holiday}', [HolidayController::class, 'update'])->name('holidays.update');
            Route::delete('/holidays/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');

            Route::post('/laporan/export', [HrdLaporanController::class, 'exportCsv'])->name('laporan.export');
        });
    });
});
