<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use App\Models\UserPin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_uses_nik_and_removes_register_and_demo_accounts(): void
    {
        $this->get('/register')->assertNotFound();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('PT. META ADHYA TIRTA UMBULAN')
            ->assertSee('NIK (Nomor Induk Karyawan)')
            ->assertDontSee('Daftar Akun Baru')
            ->assertDontSee('Akun Demo Pengujian')
            ->assertDontSee('Alamat Email');
    }

    public function test_initial_login_forces_6_digit_pin_setup_then_mandatory_password_change_with_pin_verification(): void
    {
        $station = Station::where('kode_stasiun', 'UMBULAN')->firstOrFail();

        $user = User::factory()->pendingSecuritySetup()->create([
            'nik' => 'EMP-2026001',
            'name' => 'Andi Kurniawan',
            'password' => Hash::make('SandiAwal123'),
            'station_id' => $station->id,
        ]);

        // 1. Login dengan NIK & password awal -> wajib diarahkan ke halaman Set PIN 6 digit
        $this->post(route('login.post'), [
            'nik' => 'EMP-2026001',
            'password' => 'SandiAwal123',
        ])->assertRedirect(route('security.pin.show'));

        $this->assertAuthenticatedAs($user);

        // Sebelum set PIN, akses Dashboard, Profil, maupun Cuti/CAR/MPR diblokir
        $this->get(route('dashboard'))->assertRedirect(route('security.pin.show'));
        $this->get(route('profile.edit'))->assertRedirect(route('security.pin.show'));
        $this->get(route('cuti.create'))->assertRedirect(route('security.pin.show'));

        // PIN bukan 6 digit angka harus ditolak
        $this->post(route('security.pin.store'), [
            'pin' => '1234',
            'pin_confirmation' => '1234',
        ])->assertSessionHasErrors('pin');

        $this->post(route('security.pin.store'), [
            'pin' => 'abc123',
            'pin_confirmation' => 'abc123',
        ])->assertSessionHasErrors('pin');

        // 2. Set PIN 6 digit valid -> tersimpan di tabel user_pins & lanjut wajib ganti kata sandi awal
        $this->post(route('security.pin.store'), [
            'pin' => '654321',
            'pin_confirmation' => '654321',
        ])->assertRedirect(route('security.password.show'));

        $userPin = UserPin::where('user_id', $user->id)->firstOrFail();
        $this->assertTrue(Hash::check('654321', (string) $userPin->pin));
        $this->assertTrue($userPin->must_change_password);

        // Pengguna tidak bisa mengubah PIN ulang melalui rute setup awal
        $this->post(route('security.pin.store'), [
            'pin' => '111111',
            'pin_confirmation' => '111111',
        ])->assertSessionHas('error');

        // Sebelum ganti kata sandi awal selesai, dashboard tetap diblokir ke halaman ganti sandi
        $this->get(route('dashboard'))->assertRedirect(route('security.password.show'));

        // 3. Mengganti kata sandi tanpa PIN atau dengan PIN salah harus DITOLAK
        $this->post(route('security.password.store'), [
            'password' => 'SandiBaruKuat99',
            'password_confirmation' => 'SandiBaruKuat99',
            'security_pin' => '000000',
        ])->assertSessionHasErrors('security_pin');

        $this->assertTrue(Hash::check('SandiAwal123', (string) $user->fresh()->password));

        // Mengganti kata sandi dengan nilai yang sama dengan kata sandi awal harus DITOLAK
        $this->post(route('security.password.store'), [
            'password' => 'SandiAwal123',
            'password_confirmation' => 'SandiAwal123',
            'security_pin' => '654321',
        ])->assertSessionHasErrors('password');

        // 4. Mengganti kata sandi baru + konfirmasi PIN benar -> berhasil masuk Dashboard
        $this->post(route('security.password.store'), [
            'password' => 'SandiBaruKuat99',
            'password_confirmation' => 'SandiBaruKuat99',
            'security_pin' => '654321',
        ])->assertRedirect(route('dashboard'));

        $freshUser = $user->fresh('userPin');
        $this->assertTrue(Hash::check('SandiBaruKuat99', (string) $freshUser->password));
        $this->assertFalse($freshUser->needsPinSetup());
        $this->assertFalse($freshUser->needsInitialPasswordChange());

        $this->get(route('dashboard'))->assertOk();

        // Login ulang dengan NIK & sandi baru -> langsung masuk Dashboard tanpa onboarding ulang
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.post'), [
            'nik' => 'EMP-2026001',
            'password' => 'SandiBaruKuat99',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_role_middleware_blocks_non_hrd_users_from_hrd_routes_and_blocks_inactive_accounts(): void
    {
        $this->assertSame(6, Role::count());

        $yoga = User::factory()->create(['nik' => 'EMP-2024001']);
        $budi = User::factory()->create(['nik' => 'SPV-2022001']);
        $hrd = User::factory()->hrd()->create(['nik' => 'HRD-2023001']);
        $inactive = User::factory()->create(['nik' => 'EMP-0000000', 'is_active' => false]);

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

        Auth::logout();
        $this->post(route('login.post'), [
            'nik' => $inactive->nik,
            'password' => 'password',
        ])->assertSessionHasErrors('nik');
        $this->assertGuest();
    }
}
