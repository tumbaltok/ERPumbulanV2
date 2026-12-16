<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use App\Services\ScheduleService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MasterDataSeeder extends Seeder
{
    /**
     * Hanya menyuntikkan akun user demo untuk pengembangan/pengujian (dilewati di production).
     * Master roles, stations, jenis cuti, sub cuti, dan hari libur nasional sudah ditangani
     * langsung pada migrasi backend (`2026_01_03_000002_seed_master_system_data`).
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $roleKaryawan = Role::where('slug', Role::SLUG_KARYAWAN)->firstOrFail();
        $roleHrd = Role::where('slug', Role::SLUG_HRD)->firstOrFail();

        $stUmbulan = Station::where('kode_stasiun', 'UMBULAN')->firstOrFail();
        $stSurabaya = Station::where('kode_stasiun', 'MO_SBY')->firstOrFail();

        $scheduleService = app(ScheduleService::class);
        $normalWorkDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];

        User::updateOrCreate(
            ['email' => 'manager@umbulan.local'],
            [
                'nip' => 'MGR-2021001',
                'name' => 'Hendra Wijaya',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'job_title' => 'GENERAL MANAGER',
                'gender' => 'Laki-laki',
                'role_id' => $roleKaryawan->id,
                'station_id' => $stSurabaya->id,
                'tmt_bekerja' => '2021-01-10',
                'schedule_type' => User::SCHEDULE_NORMAL,
                'normal_work_days' => $normalWorkDays,
                'normal_check_in' => '07:00:00',
                'normal_check_out' => '16:00:00',
                'sisa_cuti_tahun_lalu' => 0,
                'kuota_cuti_tahun_berjalan' => 12,
                'sisa_cuti_tahun_berjalan' => 12,
                'cuti_quota_year' => (int) now()->year,
            ]
        );

        User::updateOrCreate(
            ['email' => 'budi@umbulan.local'],
            [
                'nip' => 'SPV-2022001',
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'job_title' => 'SPV OPERATOR (Umbulan)',
                'gender' => 'Laki-laki',
                'role_id' => $roleKaryawan->id,
                'station_id' => $stUmbulan->id,
                'tmt_bekerja' => '2022-03-01',
                'schedule_type' => User::SCHEDULE_ROSTER,
                'roster_start_date' => $scheduleService->resolveRosterAnchorDate('pagi'),
                'sisa_cuti_tahun_lalu' => 0,
                'kuota_cuti_tahun_berjalan' => 12,
                'sisa_cuti_tahun_berjalan' => 12,
                'cuti_quota_year' => (int) now()->year,
            ]
        );

        User::updateOrCreate(
            ['email' => 'yoga@umbulan.local'],
            [
                'nip' => 'EMP-2024001',
                'name' => 'Yoga',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'job_title' => 'OPERATOR (Umbulan)',
                'gender' => 'Laki-laki',
                'role_id' => $roleKaryawan->id,
                'station_id' => $stUmbulan->id,
                'tmt_bekerja' => '2024-02-01',
                'schedule_type' => User::SCHEDULE_NORMAL,
                'normal_work_days' => $normalWorkDays,
                'normal_check_in' => '07:00:00',
                'normal_check_out' => '16:00:00',
                'sisa_cuti_tahun_lalu' => 0,
                'kuota_cuti_tahun_berjalan' => 12,
                'sisa_cuti_tahun_berjalan' => 12,
                'cuti_quota_year' => (int) now()->year,
            ]
        );

        User::updateOrCreate(
            ['email' => 'hrd@umbulan.local'],
            [
                'nip' => 'HRD-2023001',
                'name' => 'Siti Rahmawati',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'job_title' => 'HRD',
                'gender' => 'Perempuan',
                'role_id' => $roleHrd->id,
                'station_id' => $stSurabaya->id,
                'tmt_bekerja' => '2023-05-15',
                'schedule_type' => User::SCHEDULE_NORMAL,
                'normal_work_days' => $normalWorkDays,
                'normal_check_in' => '07:00:00',
                'normal_check_out' => '16:00:00',
                'sisa_cuti_tahun_lalu' => 0,
                'kuota_cuti_tahun_berjalan' => 12,
                'sisa_cuti_tahun_berjalan' => 12,
                'cuti_quota_year' => (int) now()->year,
            ]
        );
    }
}
