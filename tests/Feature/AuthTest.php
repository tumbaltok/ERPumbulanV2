<?php

namespace Tests\Feature;

use App\Models\PengajuanCuti;
use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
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

        $response->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'andi@umbulan.local')->firstOrFail();
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertSame('OPERATOR (Umbulan)', $user->job_title);
        $this->assertSame($karyawanRole->id, $user->role_id);
        $this->assertSame(0, $user->sisa_cuti_tahun_lalu);
        $this->assertSame(12, $user->kuota_cuti_tahun_berjalan);
        $this->assertSame(12, $user->sisa_cuti_tahun_berjalan);
        $this->assertSame(User::SCHEDULE_ROSTER, $user->schedule_type);
        $this->assertNotNull($user->roster_start_date);

        // Sebelum email diverifikasi, dashboard & modul lain memblokir akses ke /email/verify
        $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
        $this->get(route('cuti.index'))->assertRedirect(route('verification.notice'));

        // Setelah logout dan login ulang sebelum verifikasi, tetap diarahkan ke halaman verifikasi
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.post'), [
            'email' => 'andi@umbulan.local',
            'password' => 'Password123',
        ])->assertRedirect(route('verification.notice'));

        // Klik tautan verifikasi resmi -> langsung verifikasi & arahkan ke dashboard
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())]
        );

        $this->get($verificationUrl)->assertRedirect(route('dashboard'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        // Login ulang setelah terverifikasi -> langsung masuk dashboard
        $this->post(route('logout'))->assertRedirect(route('login'));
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

    public function test_registration_sends_custom_verification_email_and_supports_resend_and_cross_device_verify(): void
    {
        Notification::fake();

        $station = Station::firstOrFail();

        $this->post(route('register.post'), [
            'name' => 'Siti Verifikasi',
            'email' => 'siti.verify@umbulan.local',
            'job_title' => 'OPERATOR (Umbulan)',
            'gender' => 'Perempuan',
            'station_id' => $station->id,
            'schedule_type' => User::SCHEDULE_NORMAL,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'siti.verify@umbulan.local')->firstOrFail();
        $this->assertFalse($user->hasVerifiedEmail());

        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user) {
            $mailMessage = $notification->toMail($user);
            $renderedHtml = (string) $mailMessage->render();

            $this->assertStringContainsString('PT. META ADHYA TIRTA UMBULAN', $renderedHtml);
            $this->assertStringContainsString('Verifikasi Alamat Email', $renderedHtml);
            $this->assertStringContainsString($user->name, $renderedHtml);

            return true;
        });

        // Halaman notice menampilkan email user & fitur kirim ulang berfungsi
        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('siti.verify@umbulan.local')
            ->assertSee('Kirim Ulang Email Verifikasi');

        $this->post(route('verification.send'))
            ->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentToTimes($user, VerifyEmail::class, 2);

        // Tautan yang dimodifikasi atau salah hash harus ditolak 403
        $validUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())]
        );
        $this->get($validUrl.'tampered')->assertForbidden();

        $wrongHashUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('other@umbulan.local')]
        );
        $this->get($wrongHashUrl)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        // Jika dibuka saat sedang login dengan user lain -> ditolak 403
        $otherUser = User::where('email', 'yoga@umbulan.local')->firstOrFail();
        $this->actingAs($otherUser)->get($validUrl)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        // Jika dibuka dari browser/perangkat lain (guest / tanpa sesi login) -> verifikasi sukses & arahkan ke login
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->get($validUrl)
            ->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_make_hrd_command_supports_verify_flag(): void
    {
        $station = Station::firstOrFail();
        $karyawanRole = Role::where('slug', Role::SLUG_KARYAWAN)->firstOrFail();

        $user = User::factory()->unverified()->create([
            'role_id' => $karyawanRole->id,
            'station_id' => $station->id,
        ]);

        $this->assertFalse($user->hasVerifiedEmail());

        $this->artisan('user:make-hrd', [
            'email' => $user->email,
            '--verify' => true,
        ])->assertExitCode(0);

        $fresh = $user->fresh('role');
        $this->assertTrue($fresh->isHrd());
        $this->assertTrue($fresh->hasVerifiedEmail());
    }
}
