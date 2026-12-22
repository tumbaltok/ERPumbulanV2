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
        // 1. Master 6 Roles (Level 1, 2, 3.1 HRD, 3.2 Finance, 3.3 Procurement, 4 Administrator)
        $roleKaryawan = Role::updateOrCreate(
            ['slug' => Role::SLUG_KARYAWAN],
            [
                'role_name' => 'Karyawan - Cuti (Role 1)',
                'level' => Role::LEVEL_1,
                'description' => 'Karyawan Level 1: hanya dapat melakukan pengajuan Cuti / Ijin.',
                'can_approve_hrd' => false,
                'is_supervisor' => false,
                'can_submit_cuti' => true,
                'can_submit_car' => false,
                'can_submit_mpr' => false,
                'can_review_cuti' => false,
                'can_review_car' => false,
                'can_disburse_car' => false,
                'can_review_mpr' => false,
                'can_manage_schedule' => false,
                'can_manage_accounts' => false,
                'can_manage_traffic' => false,
                'is_super_admin' => false,
            ]
        );

        Role::updateOrCreate(
            ['slug' => Role::SLUG_KARYAWAN_ERP],
            [
                'role_name' => 'Karyawan - Cuti, CAR & MPR (Role 2)',
                'level' => Role::LEVEL_2,
                'description' => 'Karyawan Level 2: dapat melakukan pengajuan Cuti, CAR, dan MPR.',
                'can_approve_hrd' => false,
                'is_supervisor' => false,
                'can_submit_cuti' => true,
                'can_submit_car' => true,
                'can_submit_mpr' => true,
                'can_review_cuti' => false,
                'can_review_car' => false,
                'can_disburse_car' => false,
                'can_review_mpr' => false,
                'can_manage_schedule' => false,
                'can_manage_accounts' => false,
                'can_manage_traffic' => false,
                'is_super_admin' => false,
            ]
        );

        $roleHrd = Role::updateOrCreate(
            ['slug' => Role::SLUG_HRD],
            [
                'role_name' => 'Admin HRD (Role 3.1)',
                'level' => Role::LEVEL_3_HRD,
                'description' => 'Admin HRD (3.1): review & approval Cuti, validasi CAR tahap 1, manajemen jadwal & kuota, hari libur, serta laporan Cuti & CAR.',
                'can_approve_hrd' => true,
                'is_supervisor' => false,
                'can_submit_cuti' => true,
                'can_submit_car' => true,
                'can_submit_mpr' => true,
                'can_review_cuti' => true,
                'can_review_car' => true,
                'can_disburse_car' => false,
                'can_review_mpr' => false,
                'can_manage_schedule' => true,
                'can_manage_accounts' => false,
                'can_manage_traffic' => false,
                'is_super_admin' => false,
            ]
        );

        Role::updateOrCreate(
            ['slug' => Role::SLUG_FINANCE],
            [
                'role_name' => 'Admin Finance (Role 3.2)',
                'level' => Role::LEVEL_3_FINANCE,
                'description' => 'Admin Finance (3.2): memproses pencairan CAR yang sudah diketahui tahap 1, upload bukti transfer / notif, serta laporan CAR.',
                'can_approve_hrd' => false,
                'is_supervisor' => false,
                'can_submit_cuti' => true,
                'can_submit_car' => true,
                'can_submit_mpr' => true,
                'can_review_cuti' => false,
                'can_review_car' => false,
                'can_disburse_car' => true,
                'can_review_mpr' => false,
                'can_manage_schedule' => false,
                'can_manage_accounts' => false,
                'can_manage_traffic' => false,
                'is_super_admin' => false,
            ]
        );

        Role::updateOrCreate(
            ['slug' => Role::SLUG_PROCUREMENT],
            [
                'role_name' => 'Admin Procurement (Role 3.3)',
                'level' => Role::LEVEL_3_PROCUREMENT,
                'description' => 'Admin Procurement (3.3): review pengajuan MPR, update status PO / selesai, serta laporan MPR.',
                'can_approve_hrd' => false,
                'is_supervisor' => false,
                'can_submit_cuti' => true,
                'can_submit_car' => true,
                'can_submit_mpr' => true,
                'can_review_cuti' => false,
                'can_review_car' => false,
                'can_disburse_car' => false,
                'can_review_mpr' => true,
                'can_manage_schedule' => false,
                'can_manage_accounts' => false,
                'can_manage_traffic' => false,
                'is_super_admin' => false,
            ]
        );

        $roleAdmin = Role::updateOrCreate(
            ['slug' => Role::SLUG_ADMIN],
            [
                'role_name' => 'Administrator (Role 4)',
                'level' => Role::LEVEL_4,
                'description' => 'Full Administrator (Role 4): akses penuh seluruh fitur termasuk Settingan Akun Karyawan & Pengaturan Alur Traffic.',
                'can_approve_hrd' => true,
                'is_supervisor' => false,
                'can_submit_cuti' => true,
                'can_submit_car' => true,
                'can_submit_mpr' => true,
                'can_review_cuti' => true,
                'can_review_car' => true,
                'can_disburse_car' => true,
                'can_review_mpr' => true,
                'can_manage_schedule' => true,
                'can_manage_accounts' => true,
                'can_manage_traffic' => true,
                'is_super_admin' => true,
            ]
        );

        // Migrasi aman jika ada database lama yang masih menyimpan role usang
        $obsoleteRoleIds = Role::whereNotIn('slug', Role::ALL_SLUGS)->pluck('id', 'slug');
        foreach ($obsoleteRoleIds as $slug => $oldRoleId) {
            $replacementId = in_array($slug, ['superadmin', 'super_admin'], true)
                ? $roleAdmin->id
                : $roleKaryawan->id;
            User::where('role_id', $oldRoleId)->update(['role_id' => $replacementId]);
        }
        Role::whereNotIn('slug', Role::ALL_SLUGS)->delete();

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
