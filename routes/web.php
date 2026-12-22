<?php

use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\TrafficRuleController;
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

    // Modul Pengajuan Cuti Karyawan (Role 1, 2, 3.x, 4)
    Route::middleware('ability:submit_cuti')->prefix('cuti')->name('cuti.')->group(function () {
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

    // Modul Pengajuan CAR (Role 2, 3.x, 4 — Role 1 diblokir)
    Route::middleware('ability:submit_car')->prefix('car')->name('car.')->group(function () {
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
        Route::get('/{car}/bukti-transfer', [PengajuanCarController::class, 'downloadBuktiTransfer'])->name('bukti-transfer');
        Route::get('/{car}/item/{detail}/lampiran', [PengajuanCarController::class, 'downloadItemAttachment'])->name('download-item-doc');
        Route::delete('/{car}', [PengajuanCarController::class, 'destroy'])->name('destroy');
    });

    // Modul Pengajuan MPR (Role 2, 3.x, 4 — Role 1 diblokir)
    Route::middleware('ability:submit_mpr')->prefix('mpr')->name('mpr.')->group(function () {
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

    // Modul Verifikasi, Review & Manajemen Operasional (Berdasarkan Role & Traffic Routing)
    Route::prefix('hrd')->name('hrd.')->group(function () {
        // Review & Approval CUTI (Role 3.1 HRD / Role 4 / PIC Traffic)
        Route::middleware('ability:review_cuti')->group(function () {
            Route::get('/cuti', [HrdApprovalCutiController::class, 'index'])->name('cuti.index');
            Route::get('/cuti/{pengajuan}', [HrdApprovalCutiController::class, 'show'])->name('cuti.show');

            Route::middleware('pin.confirm')->group(function () {
                Route::post('/cuti/{pengajuan}/approve', [HrdApprovalCutiController::class, 'approveHrd'])->name('cuti.approve');
                Route::post('/cuti/{pengajuan}/reject', [HrdApprovalCutiController::class, 'rejectHrd'])->name('cuti.reject');
            });
        });

        // Review & Pencairan CAR (Tahap 1 Role 3.1 HRD, Tahap 2 Role 3.2 Finance, Full Role 4)
        Route::middleware('ability:review_car')->group(function () {
            Route::get('/car', [HrdApprovalProcurementController::class, 'indexCar'])->name('car.index');
            Route::get('/car/{car}', [HrdApprovalProcurementController::class, 'showCar'])->name('car.show');

            Route::middleware('pin.confirm')->group(function () {
                Route::post('/car/{car}/approve', [HrdApprovalProcurementController::class, 'approveCar'])->name('car.approve');
                Route::post('/car/{car}/disburse', [HrdApprovalProcurementController::class, 'disburseCar'])->name('car.disburse');
                Route::post('/car/{car}/reject', [HrdApprovalProcurementController::class, 'rejectCar'])->name('car.reject');
            });
        });

        // Review & Update Status PO MPR (Role 3.3 Procurement / Role 4)
        Route::middleware('ability:review_mpr')->group(function () {
            Route::get('/mpr', [HrdApprovalProcurementController::class, 'indexMpr'])->name('mpr.index');
            Route::get('/mpr/{mpr}', [HrdApprovalProcurementController::class, 'showMpr'])->name('mpr.show');

            Route::middleware('pin.confirm')->group(function () {
                Route::post('/mpr/{mpr}/approve', [HrdApprovalProcurementController::class, 'approveMpr'])->name('mpr.approve');
                Route::post('/mpr/{mpr}/status', [HrdApprovalProcurementController::class, 'updateMprStatus'])->name('mpr.status');
                Route::post('/mpr/{mpr}/reject', [HrdApprovalProcurementController::class, 'rejectMpr'])->name('mpr.reject');
            });
        });

        // Jadwal & Kuota Karyawan, Lokasi Kerja, Hari Libur (Role 3.1 HRD & Role 4)
        Route::middleware('ability:manage_schedule')->group(function () {
            Route::get('/karyawan', [HrdKaryawanController::class, 'index'])->name('karyawan.index');
            Route::get('/stations', [HrdStationController::class, 'index'])->name('stations.index');
            Route::get('/holidays', [HolidayController::class, 'index'])->name('holidays.index');

            Route::middleware('pin.confirm')->group(function () {
                Route::put('/karyawan/settings', [HrdKaryawanController::class, 'updateSettings'])->name('karyawan.settings');
                Route::put('/karyawan/{karyawan}', [HrdKaryawanController::class, 'update'])->name('karyawan.update');

                Route::post('/stations', [HrdStationController::class, 'store'])->name('stations.store');
                Route::put('/stations/{station}', [HrdStationController::class, 'update'])->name('stations.update');
                Route::delete('/stations/{station}', [HrdStationController::class, 'destroy'])->name('stations.destroy');

                Route::post('/holidays', [HolidayController::class, 'store'])->name('holidays.store');
                Route::post('/holidays/sync', [HolidayController::class, 'sync'])->name('holidays.sync');
                Route::put('/holidays/{holiday}', [HolidayController::class, 'update'])->name('holidays.update');
                Route::delete('/holidays/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');
            });
        });

        // Laporan & Export CSV (Role 3.1 Cuti+CAR, Role 3.2 CAR, Role 3.3 MPR, Role 4 Semua)
        Route::middleware('ability:view_reports')->group(function () {
            Route::get('/laporan', [HrdLaporanController::class, 'index'])->name('laporan.index');
            Route::post('/laporan/export', [HrdLaporanController::class, 'exportCsv'])
                ->middleware('pin.confirm')
                ->name('laporan.export');
        });
    });

    // Modul Khusus Administrator (Role 4): Settingan Akun Karyawan & Pengaturan Alur Traffic
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware('ability:manage_accounts')->group(function () {
            Route::get('/akun-karyawan', [AdminAccountController::class, 'index'])->name('accounts.index');

            Route::middleware('pin.confirm')->group(function () {
                Route::put('/akun-karyawan/{karyawan}', [AdminAccountController::class, 'update'])->name('accounts.update');
                Route::post('/akun-karyawan/{karyawan}/reset-pin', [AdminAccountController::class, 'resetPin'])->name('accounts.reset-pin');
                Route::post('/akun-karyawan/{karyawan}/reset-password', [AdminAccountController::class, 'resetPassword'])->name('accounts.reset-password');
                Route::post('/akun-karyawan/{karyawan}/reset-password-pin', [AdminAccountController::class, 'resetPasswordAndPin'])->name('accounts.reset-password-pin');
            });
        });

        Route::middleware('ability:manage_traffic')->group(function () {
            Route::get('/traffic', [TrafficRuleController::class, 'index'])->name('traffic.index');
            Route::put('/traffic', [TrafficRuleController::class, 'update'])
                ->middleware('pin.confirm')
                ->name('traffic.update');
        });
    });
});
