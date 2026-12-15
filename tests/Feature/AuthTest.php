<?php

namespace Tests\Feature;

use App\Models\PengajuanCuti;
use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
            ->assertSee('Stasiun Umbulan');
    }

    public function test_user_can_register_with_leave_profile_and_signature_and_login(): void
    {
        Storage::fake('public');

        $station = Station::where('kode_stasiun', 'UMBULAN')->firstOrFail();
        $role = Role::where('slug', Role::SLUG_KARYAWAN)->firstOrFail();
        $signatureFile = UploadedFile::fake()->image('ttd_baru.png', 200, 100);

        $response = $this->post(route('register.post'), [
            'nip' => 'EMP-999001',
            'name' => 'Andi Kurniawan',
            'email' => 'andi@umbulan.local',
            'job_title' => 'Teknisi Lapangan',
            'gender' => 'Laki-laki',
            'station_id' => $station->id,
            'role_id' => $role->id,
            'sisa_cuti_tahun_lalu' => 3,
            'kuota_cuti_tahun_berjalan' => 12,
            'signature' => $signatureFile,
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertRedirect(route('login'));

        $user = User::where('email', 'andi@umbulan.local')->firstOrFail();
        $this->assertSame('Teknisi Lapangan', $user->job_title);
        $this->assertSame(3, $user->sisa_cuti_tahun_lalu);
        $this->assertSame(12, $user->sisa_cuti_tahun_berjalan);
        $this->assertNotNull($user->signature);
        Storage::disk('public')->assertExists($user->signature);

        $this->post(route('login.post'), [
            'email' => 'andi@umbulan.local',
            'password' => 'Password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_role_middleware_blocks_non_hrd_users_from_hrd_routes(): void
    {
        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $atasan = User::where('email', 'atasan@umbulan.local')->firstOrFail();
        $hrd = User::where('email', 'hrd@umbulan.local')->firstOrFail();

        $this->get(route('hrd.cuti.index'))->assertRedirect(route('login'));

        $this->actingAs($yoga)
            ->get(route('hrd.cuti.index'))
            ->assertForbidden();

        $this->actingAs($atasan)
            ->get(route('hrd.cuti.index'))
            ->assertForbidden();

        $this->actingAs($hrd)
            ->get(route('hrd.cuti.index'))
            ->assertOk();
    }
}
