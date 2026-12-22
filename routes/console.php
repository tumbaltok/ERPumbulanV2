<?php

use App\Models\Role;
use App\Models\User;
use App\Services\CutiService;
use App\Services\HolidayService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('user:make-hrd {nik}', function (string $nik) {
    $normalized = trim($nik);
    $user = User::where('nik', $normalized)->first();

    if (! $user) {
        $this->error("Pengguna dengan NIK {$normalized} tidak ditemukan.");

        return 1;
    }

    $hrdRole = Role::where('slug', Role::SLUG_HRD)->first();
    if (! $hrdRole) {
        $this->error('Role Staff HRD belum tersedia. Jalankan php artisan migrate terlebih dahulu.');

        return 1;
    }

    $user->update(['role_id' => $hrdRole->id, 'is_active' => true]);
    $this->info("Akun {$user->name} (NIK: {$user->nik}) berhasil ditetapkan sebagai Staff HRD.");

    return 0;
})->purpose('Tetapkan role Staff HRD pada pengguna terdaftar berdasarkan NIK');

Artisan::command('user:make-admin {nik}', function (string $nik) {
    $normalized = trim($nik);
    $user = User::where('nik', $normalized)->first();

    if (! $user) {
        $this->error("Pengguna dengan NIK {$normalized} tidak ditemukan.");

        return 1;
    }

    $adminRole = Role::where('slug', Role::SLUG_ADMIN)->first();
    if (! $adminRole) {
        $this->error('Role Administrator (Role 4) belum tersedia. Jalankan php artisan migrate terlebih dahulu.');

        return 1;
    }

    $user->update(['role_id' => $adminRole->id, 'is_active' => true]);
    $this->info("Akun {$user->name} (NIK: {$user->nik}) berhasil ditetapkan sebagai Administrator (Role 4).");

    return 0;
})->purpose('Tetapkan role Full Administrator (Role 4) pada pengguna terdaftar berdasarkan NIK');

Artisan::command('cuti:reset-tahunan {--year=}', function (CutiService $cutiService) {
    $yearOption = $this->option('year');
    $year = $yearOption ? (int) $yearOption : (int) now()->year;
    $maxMonth = $cutiService->getCarryOverMaxMonth();
    $maxMonthName = $cutiService->getMonthNameIndonesian($maxMonth);
    $count = $cutiService->resetAnnualQuotaAllUsers($year);

    $this->info("Sinkronisasi kuota cuti tahun {$year} selesai ({$count} akun diperbarui; kuota berjalan 12 hari, sisa tahun lalu berlaku s/d {$maxMonthName}).");

    return 0;
})->purpose('Proses rollover kuota cuti tahunan 12 hari & hanguskan sisa cuti tahun lalu setelah batas bulan');

Schedule::command('cuti:reset-tahunan')->monthlyOn(1, '00:05');

Artisan::command('holidays:sync {--year=}', function (HolidayService $holidayService) {
    $yearOption = $this->option('year');
    $years = $yearOption
        ? [(int) $yearOption]
        : [(int) now()->year, (int) now()->year + 1];

    foreach ($years as $yr) {
        $result = $holidayService->syncYear($yr, allowRemote: true);
        $mode = $result['remote_used'] ? 'API + Baseline' : 'Baseline Lokal';
        $this->info("Sinkronisasi hari libur tahun {$result['year']} selesai ({$result['synced_count']} entri via {$mode}).");
    }

    return 0;
})->purpose('Sinkronkan draf kalender hari libur nasional tahun berjalan & tahun berikutnya');

Schedule::command('holidays:sync')->monthlyOn(1, '00:15');
