<?php

use App\Models\JenisCuti;
use App\Models\Role;
use App\Models\Station;
use App\Models\SubCuti;
use App\Models\User;
use App\Services\HolidayService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Injeksi data master sistem langsung pada level migrasi backend:
     * - 2 Role inti (Karyawan & Staff HRD)
     * - 4 Lokasi Kerja (Station)
     * - 4 Jenis Cuti & 11 Sub Cuti
     * - Kalender Hari Libur Nasional Baseline (2025-2027)
     *
     * Tanpa akun pengguna demo agar aman saat deployment production (`php artisan migrate`).
     */
    public function up(): void
    {
        // 1. Master 2 Roles (User / Karyawan & Staff HRD)
        $roleKaryawan = Role::updateOrCreate(
            ['slug' => Role::SLUG_KARYAWAN],
            [
                'role_name' => 'Karyawan',
                'description' => 'User / Karyawan pemohon pengajuan cuti dan ijin kerja.',
                'can_approve_hrd' => false,
                'is_supervisor' => false,
            ]
        );

        $roleHrd = Role::updateOrCreate(
            ['slug' => Role::SLUG_HRD],
            [
                'role_name' => 'Staff HRD',
                'description' => 'Staff HRD / SDM yang memverifikasi scan form cuti, mengelola karyawan, jadwal, libur, dan laporan.',
                'can_approve_hrd' => true,
                'is_supervisor' => false,
            ]
        );

        // Migrasi aman jika ada database lama yang masih menyimpan role tambahan (atasan / admin)
        $obsoleteRoleIds = Role::whereNotIn('slug', [Role::SLUG_KARYAWAN, Role::SLUG_HRD])->pluck('id', 'slug');
        foreach ($obsoleteRoleIds as $slug => $oldRoleId) {
            $replacementId = $slug === 'admin' ? $roleHrd->id : $roleKaryawan->id;
            User::where('role_id', $oldRoleId)->update(['role_id' => $replacementId]);
        }
        Role::whereNotIn('slug', [Role::SLUG_KARYAWAN, Role::SLUG_HRD])->delete();

        // 2. Master Stations
        Station::updateOrCreate(
            ['kode_stasiun' => 'UMBULAN'],
            ['name' => 'Stasiun Umbulan', 'type' => 'stasiun', 'address' => 'Desa Umbulan, Winongan, Pasuruan']
        );
        Station::updateOrCreate(
            ['kode_stasiun' => 'BOOSTER_M'],
            ['name' => 'Stasiun Booster-M', 'type' => 'stasiun', 'address' => 'Area Transmisi Booster-M']
        );
        Station::updateOrCreate(
            ['kode_stasiun' => 'MO_SBY'],
            ['name' => 'Kantor Surabaya', 'type' => 'kantor', 'address' => 'Kantor Pusat Operasional Surabaya']
        );
        Station::updateOrCreate(
            ['kode_stasiun' => 'MO_JKT'],
            ['name' => 'Kantor Jakarta', 'type' => 'kantor', 'address' => 'Kantor Perwakilan Jakarta']
        );

        // 3. Master Jenis Cuti & Sub Cuti
        $jenisImp = JenisCuti::updateOrCreate(
            ['kode_cuti' => JenisCuti::KODE_IJIN],
            [
                'name_cuti' => 'Ijin Meninggalkan Pekerjaan',
                'kuota_default' => null,
                'memotong_saldo' => false,
                'butuh_surat_dokter' => false,
                'apakah_wajib_dokumen' => false,
                'khusus_gender' => null,
                'keterangan' => 'Ijin khusus (Sakit, Haid, Pernikahan, Duka, Khitanan, Pindah Rumah, dll).',
            ]
        );

        JenisCuti::updateOrCreate(
            ['kode_cuti' => JenisCuti::KODE_FAMILY_VISIT],
            [
                'name_cuti' => 'Cuti Family Visit/ Penugasan Sementara per 3 bulan',
                'kuota_default' => 0,
                'memotong_saldo' => false,
                'butuh_surat_dokter' => false,
                'apakah_wajib_dokumen' => false,
                'khusus_gender' => null,
                'keterangan' => 'Cuti kunjungan keluarga atau penugasan sementara per 3 bulan.',
            ]
        );

        $jenisCm = JenisCuti::updateOrCreate(
            ['kode_cuti' => JenisCuti::KODE_MELAHIRKAN],
            [
                'name_cuti' => 'Cuti Melahirkan',
                'kuota_default' => 45,
                'memotong_saldo' => false,
                'butuh_surat_dokter' => true,
                'apakah_wajib_dokumen' => false,
                'khusus_gender' => 'Perempuan',
                'keterangan' => 'Cuti khusus persalinan / melahirkan bagi karyawati.',
            ]
        );

        JenisCuti::updateOrCreate(
            ['kode_cuti' => JenisCuti::KODE_CUTI_TAHUNAN],
            [
                'name_cuti' => 'Cuti',
                'kuota_default' => 12,
                'memotong_saldo' => true,
                'butuh_surat_dokter' => false,
                'apakah_wajib_dokumen' => false,
                'khusus_gender' => null,
                'keterangan' => 'Cuti tahunan karyawan (memotong kuota saldo cuti tahunan).',
            ]
        );

        $subCutis = [
            [
                'jenis_cuti_id' => $jenisImp->id,
                'nama_sub_cuti' => 'Sakit',
                'durasi_default' => null,
                'memotong_saldo' => false,
                'butuh_surat_dokter' => true,
                'khusus_gender' => null,
                'keterangan_opsional' => 'Lampirkan surat keterangan dokter jika lebih dari 1 hari.',
            ],
            [
                'jenis_cuti_id' => $jenisImp->id,
                'nama_sub_cuti' => 'Haid',
                'durasi_default' => 2,
                'memotong_saldo' => false,
                'butuh_surat_dokter' => false,
                'khusus_gender' => 'Perempuan',
                'keterangan_opsional' => 'Maksimal 2 hari per bulan (Khusus Karyawati).',
            ],
            [
                'jenis_cuti_id' => $jenisImp->id,
                'nama_sub_cuti' => 'Pernikahan',
                'durasi_default' => 3,
                'memotong_saldo' => false,
                'butuh_surat_dokter' => false,
                'khusus_gender' => null,
                'keterangan_opsional' => 'Maksimal 3 hari kerja.',
            ],
            [
                'jenis_cuti_id' => $jenisImp->id,
                'nama_sub_cuti' => 'Istri Melahirkan',
                'durasi_default' => 3,
                'memotong_saldo' => false,
                'butuh_surat_dokter' => false,
                'khusus_gender' => 'Laki-laki',
                'keterangan_opsional' => 'Maksimal 3 hari kerja (Khusus Karyawan Laki-laki).',
            ],
            [
                'jenis_cuti_id' => $jenisImp->id,
                'nama_sub_cuti' => 'Kematian Suami/Istri/Anak/Orang Tua/Mertua',
                'durasi_default' => 3,
                'memotong_saldo' => false,
                'butuh_surat_dokter' => false,
                'khusus_gender' => null,
                'keterangan_opsional' => 'Maksimal 3 hari kerja.',
            ],
            [
                'jenis_cuti_id' => $jenisImp->id,
                'nama_sub_cuti' => 'Kematian Kakak/Adik',
                'durasi_default' => 2,
                'memotong_saldo' => false,
                'butuh_surat_dokter' => false,
                'khusus_gender' => null,
                'keterangan_opsional' => 'Maksimal 2 hari kerja.',
            ],
            [
                'jenis_cuti_id' => $jenisImp->id,
                'nama_sub_cuti' => 'Pernikahan Anak/Kakak/Adik',
                'durasi_default' => 2,
                'memotong_saldo' => false,
                'butuh_surat_dokter' => false,
                'khusus_gender' => null,
                'keterangan_opsional' => 'Maksimal 2 hari kerja.',
            ],
            [
                'jenis_cuti_id' => $jenisImp->id,
                'nama_sub_cuti' => 'Khitanan / Pembaptisan Anak',
                'durasi_default' => 2,
                'memotong_saldo' => false,
                'butuh_surat_dokter' => false,
                'khusus_gender' => null,
                'keterangan_opsional' => 'Maksimal 2 hari kerja.',
            ],
            [
                'jenis_cuti_id' => $jenisImp->id,
                'nama_sub_cuti' => 'Pindah Rumah / Bencana Alam',
                'durasi_default' => 2,
                'memotong_saldo' => false,
                'butuh_surat_dokter' => false,
                'khusus_gender' => null,
                'keterangan_opsional' => 'Maksimal 2 hari kerja.',
            ],
            [
                'jenis_cuti_id' => $jenisCm->id,
                'nama_sub_cuti' => 'Istirahat Bersalin',
                'durasi_default' => 45,
                'memotong_saldo' => false,
                'butuh_surat_dokter' => true,
                'khusus_gender' => 'Perempuan',
                'keterangan_opsional' => '1,5 bulan sebelum / sesudah melahirkan.',
            ],
            [
                'jenis_cuti_id' => $jenisCm->id,
                'nama_sub_cuti' => 'Istirahat Gugur Kandungan',
                'durasi_default' => 45,
                'memotong_saldo' => false,
                'butuh_surat_dokter' => true,
                'khusus_gender' => 'Perempuan',
                'keterangan_opsional' => 'Sesuai surat keterangan dokter.',
            ],
        ];

        SubCuti::whereNotIn('jenis_cuti_id', [$jenisImp->id, $jenisCm->id])->delete();

        foreach ($subCutis as $sub) {
            SubCuti::updateOrCreate(
                [
                    'jenis_cuti_id' => $sub['jenis_cuti_id'],
                    'nama_sub_cuti' => $sub['nama_sub_cuti'],
                ],
                $sub
            );
        }

        // 4. Hari Libur Nasional Baseline (2025 - 2027)
        $holidayService = app(HolidayService::class);
        foreach ([2025, 2026, 2027] as $year) {
            $holidayService->seedBaselineForYear($year);
        }
    }

    public function down(): void
    {
        // Data master sistem tidak dihapus saat rollback agar integritas data cuti terjaga.
    }
};
