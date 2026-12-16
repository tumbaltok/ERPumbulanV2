<?php

namespace Tests\Feature;

use App\Models\PengajuanCuti;
use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    public function test_login_and_register_pages_render_umbulan_branding(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('PT. META ADHYA TIRTA UMBULAN')
            ->assertSee('/images/iconfav.png');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Registrasi Karyawan')
            ->assertSee('/images/iconfav.png')
            ->assertSee('Stasiun Umbulan')
            ->assertSee('OPERATOR (Umbulan)')
            ->assertDontSee('Atasan Langsung')
            ->assertDontSee('TMT Bekerja')
            ->assertDontSee('Gambar Tanda Tangan');
    }

    public function test_user_can_register_with_leave_profile_schedule_and_login(): void
    {
        $station = Station::where('kode_stasiun', 'UMBULAN')->firstOrFail();
        $karyawanRole = Role::where('slug', Role::SLUG_KARYAWAN)->firstOrFail();
        $hrdRole = Role::where('slug', Role::SLUG_HRD)->firstOrFail();

        // Role, kuota cuti & jabatan eksekutif tidak dapat dimanipulasi dari form registrasi publik
        $this->post(route('register.post'), [
            'nip' => 'EMP-999002',
            'name' => 'TestBlocked',
            'email' => 'blocked@umbulan.local',
            'job_title' => 'GENERAL MANAGER',
            'gender' => 'Laki-laki',
            'station_id' => $station->id,
            'schedule_type' => 'normal',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertSessionHasErrors('job_title');

        $response = $this->post(route('register.post'), [
            'nip' => 'EMP-999001',
            'name' => 'Andi Kurniawan',
            'email' => 'andi@umbulan.local',
            'job_title' => 'OPERATOR (Umbulan)',
            'gender' => 'Laki-laki',
            'station_id' => $station->id,
            'role_id' => $hrdRole->id,
            'sisa_cuti_tahun_lalu' => 99,
            'kuota_cuti_tahun_berjalan' => 99,
            'schedule_type' => 'roster',
            'current_shift_choice' => 'pagi',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertRedirect(route('login'));

        $user = User::where('email', 'andi@umbulan.local')->firstOrFail();
        $this->assertSame('OPERATOR (Umbulan)', $user->job_title);
        $this->assertSame($karyawanRole->id, $user->role_id);
        $this->assertSame(0, $user->sisa_cuti_tahun_lalu);
        $this->assertSame(12, $user->kuota_cuti_tahun_berjalan);
        $this->assertSame(12, $user->sisa_cuti_tahun_berjalan);
        $this->assertSame(User::SCHEDULE_ROSTER, $user->schedule_type);
        $this->assertNotNull($user->roster_start_date);

        $this->post(route('login.post'), [
            'email' => 'andi@umbulan.local',
            'password' => 'Password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_role_middleware_blocks_non_hrd_users_from_hrd_routes(): void
    {
        $this->assertSame(2, Role::count());

        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $budi = User::where('email', 'budi@umbulan.local')->firstOrFail();
        $hrd = User::where('email', 'hrd@umbulan.local')->firstOrFail();

        $this->get(route('hrd.cuti.index'))->assertRedirect(route('login'));

        $this->actingAs($yoga)
            ->get(route('hrd.cuti.index'))
            ->assertForbidden();

        $this->actingAs($budi)
            ->get(route('hrd.cuti.index'))
            ->assertForbidden();

        $this->actingAs($hrd)
            ->get(route('hrd.cuti.index'))
            ->assertOk();
    }

    public function test_login_page_hides_demo_accounts_without_demo_users_or_in_production(): void
    {
        // Saat akun demo tersedia di environment non-production, panduan tampil
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Akun Demo Pengujian')
            ->assertSee('yoga@umbulan.local');

        // Saat di production, panduan akun demo wajib tersembunyi walau user ada
        $originalEnv = app()->environment();
        app()->detectEnvironment(fn () => 'production');
        try {
            $this->get(route('login'))
                ->assertOk()
                ->assertDontSee('Akun Demo Pengujian')
                ->assertDontSee('yoga@umbulan.local')
                ->assertDontSee('fillDemoLogin');
        } finally {
            app()->detectEnvironment(fn () => $originalEnv);
        }

        // Di non-production pun, jika akun demo tidak ada di DB (misal deploy baru tanpa seeder), panduan tidak tampil
        User::whereIn('email', ['yoga@umbulan.local', 'hrd@umbulan.local'])->delete();

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Akun Demo Pengujian')
            ->assertDontSee('yoga@umbulan.local')
            ->assertDontSee('fillDemoLogin');
    }
}
