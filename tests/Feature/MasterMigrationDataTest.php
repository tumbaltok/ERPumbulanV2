<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\JenisCuti;
use App\Models\Role;
use App\Models\Station;
use App\Models\SubCuti;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MasterMigrationDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_system_data_exists_seeders_empty_and_manual_db_user_with_pin_table_works(): void
    {
        // Tidak ada akun demo atau seeder user bawaan setelah migrate maupun seed
        $this->seed();
        $this->assertSame(0, User::count());

        $this->assertFalse(Route::has('register'));
        $this->assertTrue(Schema::hasColumn('users', 'nik'));
        $this->assertFalse(Schema::hasColumn('users', 'nip'));
        $this->assertFalse(Schema::hasColumn('users', 'email'));
        $this->assertFalse(Schema::hasColumn('users', 'email_verified_at'));
        $this->assertTrue(Schema::hasTable('user_pins'));
        $this->assertTrue(Schema::hasColumn('pengajuan_cutis', 'no_telp'));

        $roles = Role::orderBy('id')->pluck('slug')->all();
        $this->assertSame([Role::SLUG_KARYAWAN, Role::SLUG_HRD], $roles);

        $this->assertSame(4, Station::count());
        $this->assertSame(4, JenisCuti::count());
        $this->assertSame(11, SubCuti::count());
        $this->assertGreaterThan(20, Holiday::forYear(2026)->count());

        // Simulasikan Administrator meng-insert akun manual langsung ke database
        $station = Station::where('kode_stasiun', 'UMBULAN')->firstOrFail();
        $karyawanRole = Role::where('slug', Role::SLUG_KARYAWAN)->firstOrFail();

        DB::table('users')->insert([
            'nik' => 'EMP-778899',
            'name' => 'Pegawai Produksi',
            'password' => Hash::make('PasswordAwal123'),
            'job_title' => 'OPERATOR (Umbulan)',
            'gender' => 'Laki-laki',
            'role_id' => $karyawanRole->id,
            'station_id' => $station->id,
            'schedule_type' => 'normal',
            'sisa_cuti_tahun_lalu' => 0,
            'kuota_cuti_tahun_berjalan' => 12,
            'sisa_cuti_tahun_berjalan' => 12,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $registered = User::where('nik', 'EMP-778899')->firstOrFail();
        $this->assertTrue($registered->needsPinSetup());
        $this->assertTrue($registered->needsInitialPasswordChange());

        // Perintah CLI produksi untuk menetapkan Staff HRD berdasarkan NIK
        $this->artisan('user:make-hrd', ['nik' => 'EMP-778899'])->assertExitCode(0);
        $this->assertTrue($registered->fresh('role')->isHrd());
    }
}
