<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\JenisCuti;
use App\Models\Role;
use App\Models\Station;
use App\Models\SubCuti;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterMigrationDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_system_data_and_two_roles_are_seeded_automatically_by_migrations_without_seeder(): void
    {
        // Tanpa menjalankan MasterDataSeeder sekalipun, data master sistem sudah lengkap di database
        $this->assertSame(0, User::count());

        $roles = Role::orderBy('id')->pluck('slug')->all();
        $this->assertSame([Role::SLUG_KARYAWAN, Role::SLUG_HRD], $roles);

        $this->assertSame(4, Station::count());
        $this->assertSame(4, JenisCuti::count());
        $this->assertSame(11, SubCuti::count());
        $this->assertGreaterThan(20, Holiday::forYear(2026)->count());

        // Registrasi publik dapat langsung berjalan hanya dengan migrasi backend (tanpa seeder)
        $station = Station::where('kode_stasiun', 'UMBULAN')->firstOrFail();

        $this->post(route('register.post'), [
            'name' => 'Pegawai Produksi',
            'email' => 'produksi@umbulan.local',
            'job_title' => 'OPERATOR (Umbulan)',
            'gender' => 'Laki-laki',
            'station_id' => $station->id,
            'schedule_type' => 'normal',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertRedirect(route('verification.notice'));

        $registered = User::where('email', 'produksi@umbulan.local')->firstOrFail();
        $this->assertSame(Role::SLUG_KARYAWAN, $registered->role->slug);

        // Perintah CLI produksi untuk menetapkan Staff HRD tanpa seeder
        $this->artisan('user:make-hrd', ['email' => 'produksi@umbulan.local'])->assertExitCode(0);
        $this->assertTrue($registered->fresh('role')->isHrd());
    }
}
