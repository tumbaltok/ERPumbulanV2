<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeder hanya digunakan untuk menyuntikkan akun user demo di environment non-production.
     * Seluruh data master sistem (roles, stations, jenis/sub cuti, libur nasional) sudah
     * otomatis tersedia langsung melalui migrasi backend.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $this->call([
            MasterDataSeeder::class,
        ]);
    }
}
