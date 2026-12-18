<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Semua data akun pengguna dibuat langsung melalui database oleh Administrator.
     * Tidak ada data akun seeder bawaan; data master sistem (roles, lokasi kerja,
     * jenis/sub cuti, dan hari libur nasional) ditangani oleh migrasi backend.
     */
    public function run(): void
    {
        // Sengaja dikosongkan: pembuatan akun dilakukan manual di database.
    }
}
