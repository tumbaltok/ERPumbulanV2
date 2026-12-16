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

Artisan::command('user:make-hrd {email} {--verify : Tandai email pengguna sekaligus terverifikasi}', function (string $email) {
    $normalized = strtolower(trim($email));
    $user = User::where('email', $normalized)->first();

    if (! $user) {
        $this->error("Pengguna dengan email {$normalized} tidak ditemukan.");

        return 1;
    }

    $hrdRole = Role::where('slug', Role::SLUG_HRD)->first();
    if (! $hrdRole) {
        $this->error('Role Staff HRD belum tersedia. Jalankan php artisan migrate terlebih dahulu.');

        return 1;
    }

    $attributes = ['role_id' => $hrdRole->id, 'is_active' => true];
    if ($this->option('verify') && ! $user->hasVerifiedEmail()) {
        $attributes['email_verified_at'] = now();
    }

    $user->update($attributes);
    $verifiedNote = $user->hasVerifiedEmail() ? ' (email terverifikasi)' : ' (belum verifikasi email)';
    $this->info("Akun {$user->name} ({$user->email}) berhasil ditetapkan sebagai Staff HRD{$verifiedNote}.");

    return 0;
})->purpose('Tetapkan role Staff HRD pada pengguna terdaftar berdasarkan email');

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
