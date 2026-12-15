<?php

namespace Database\Seeders;

use App\Models\JenisCuti;
use App\Models\Role;
use App\Models\Station;
use App\Models\SubCuti;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Master Roles
        $roleKaryawan = Role::updateOrCreate(
            ['slug' => Role::SLUG_KARYAWAN],
            [
                'role_name' => 'Karyawan',
                'description' => 'Karyawan / Pemohon pengajuan cuti dan ijin kerja.',
                'can_approve_hrd' => false,
                'is_supervisor' => false,
            ]
        );

        $roleAtasan = Role::updateOrCreate(
            ['slug' => Role::SLUG_ATASAN],
            [
                'role_name' => 'Atasan',
                'description' => 'Atasan langsung / Manager yang menandatangani formulir cuti secara fisik.',
                'can_approve_hrd' => false,
                'is_supervisor' => true,
            ]
        );

        $roleHrd = Role::updateOrCreate(
            ['slug' => Role::SLUG_HRD],
            [
                'role_name' => 'Staff HRD',
                'description' => 'Staff HRD / SDM yang memverifikasi form bertanda tangan atasan dan memproses approval.',
                'can_approve_hrd' => true,
                'is_supervisor' => false,
            ]
        );

        // 2. Master Stations
        $stUmbulan = Station::updateOrCreate(
            ['kode_stasiun' => 'UMBULAN'],
            ['name' => 'Stasiun Umbulan', 'type' => 'stasiun', 'address' => 'Desa Umbulan, Winongan, Pasuruan']
        );
        $stBooster = Station::updateOrCreate(
            ['kode_stasiun' => 'BOOSTER_M'],
            ['name' => 'Stasiun Booster-M', 'type' => 'stasiun', 'address' => 'Area Transmisi Booster-M']
        );
        $stSurabaya = Station::updateOrCreate(
            ['kode_stasiun' => 'MO_SBY'],
            ['name' => 'Kantor Surabaya', 'type' => 'kantor', 'address' => 'Kantor Pusat Operasional Surabaya']
        );
        $stJakarta = Station::updateOrCreate(
            ['kode_stasiun' => 'MO_JKT'],
            ['name' => 'Kantor Jakarta', 'type' => 'kantor', 'address' => 'Kantor Perwakilan Jakarta']
        );

        // 3. Master Jenis Cuti & Sub Cuti (Sesuai Formulir Cetak PT META Adhya Tirta Umbulan)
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

        $jenisCfv = JenisCuti::updateOrCreate(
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

        $jenisCt = JenisCuti::updateOrCreate(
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
            // Sub-cuti Ijin Meninggalkan Pekerjaan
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
            // Sub-cuti Melahirkan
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
            // Sub-cuti Cuti Tahunan
            [
                'jenis_cuti_id' => $jenisCt->id,
                'nama_sub_cuti' => 'Cuti Tahunan',
                'durasi_default' => null,
                'memotong_saldo' => true,
                'butuh_surat_dokter' => false,
                'khusus_gender' => null,
                'keterangan_opsional' => 'Memotong saldo cuti tahunan karyawan.',
            ],
            [
                'jenis_cuti_id' => $jenisCt->id,
                'nama_sub_cuti' => 'Cuti Keperluan Keluarga / Pribadi',
                'durasi_default' => null,
                'memotong_saldo' => true,
                'butuh_surat_dokter' => false,
                'khusus_gender' => null,
                'keterangan_opsional' => 'Memotong saldo cuti tahunan karyawan.',
            ],
        ];

        foreach ($subCutis as $sub) {
            SubCuti::updateOrCreate(
                [
                    'jenis_cuti_id' => $sub['jenis_cuti_id'],
                    'nama_sub_cuti' => $sub['nama_sub_cuti'],
                ],
                $sub
            );
        }

        // 4. Akun Demo Pengujian (Manager, Atasan, Yoga Karyawan, Staff HRD)
        $manager = User::updateOrCreate(
            ['email' => 'manager@umbulan.local'],
            [
                'nip' => 'MGR-2021001',
                'name' => 'Hendra Wijaya',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'job_title' => 'Manager Operasional',
                'gender' => 'Laki-laki',
                'role_id' => $roleAtasan->id,
                'station_id' => $stSurabaya->id,
                'tmt_bekerja' => '2021-01-10',
                'sisa_cuti_tahun_lalu' => 0,
                'kuota_cuti_tahun_berjalan' => 12,
                'sisa_cuti_tahun_berjalan' => 12,
            ]
        );

        $atasan = User::updateOrCreate(
            ['email' => 'atasan@umbulan.local'],
            [
                'nip' => 'SPV-2022001',
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'job_title' => 'Supervisor Transmisi Umbulan',
                'gender' => 'Laki-laki',
                'role_id' => $roleAtasan->id,
                'station_id' => $stUmbulan->id,
                'atasan_langsung_id' => $manager->id,
                'tmt_bekerja' => '2022-03-01',
                'sisa_cuti_tahun_lalu' => 1,
                'kuota_cuti_tahun_berjalan' => 12,
                'sisa_cuti_tahun_berjalan' => 12,
            ]
        );

        User::updateOrCreate(
            ['email' => 'yoga@umbulan.local'],
            [
                'nip' => 'EMP-2024001',
                'name' => 'Yoga',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'job_title' => 'Operator Transmisi & Produksi',
                'gender' => 'Laki-laki',
                'role_id' => $roleKaryawan->id,
                'station_id' => $stUmbulan->id,
                'atasan_langsung_id' => $atasan->id,
                'atasan_dua_id' => $manager->id,
                'tmt_bekerja' => '2024-02-01',
                'sisa_cuti_tahun_lalu' => 2,
                'kuota_cuti_tahun_berjalan' => 12,
                'sisa_cuti_tahun_berjalan' => 12,
            ]
        );

        User::updateOrCreate(
            ['email' => 'hrd@umbulan.local'],
            [
                'nip' => 'HRD-2023001',
                'name' => 'Siti Rahmawati',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'job_title' => 'Staff HRD / SDM',
                'gender' => 'Perempuan',
                'role_id' => $roleHrd->id,
                'station_id' => $stSurabaya->id,
                'atasan_langsung_id' => $manager->id,
                'tmt_bekerja' => '2023-05-15',
                'sisa_cuti_tahun_lalu' => 0,
                'kuota_cuti_tahun_berjalan' => 12,
                'sisa_cuti_tahun_berjalan' => 12,
            ]
        );
    }
}
