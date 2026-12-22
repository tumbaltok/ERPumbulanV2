<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use App\Models\UserPin;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nik' => 'EMP-'.fake()->unique()->numerify('######'),
            'name' => fake()->name(),
            'password' => static::$password ??= Hash::make('password'),
            'job_title' => 'OPERATOR (Umbulan)',
            'gender' => 'Laki-laki',
            'role_id' => Role::where('slug', Role::SLUG_KARYAWAN)->value('id'),
            'station_id' => Station::value('id'),
            'schedule_type' => 'normal',
            'normal_work_days' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'],
            'normal_check_in' => '07:00:00',
            'normal_check_out' => '16:00:00',
            'sisa_cuti_tahun_lalu' => 0,
            'kuota_cuti_tahun_berjalan' => 12,
            'sisa_cuti_tahun_berjalan' => 12,
            'cuti_quota_year' => (int) now()->year,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            UserPin::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'pin' => Hash::make('123456'),
                    'pin_set_at' => now(),
                    'must_change_password' => false,
                    'password_changed_at' => now(),
                    'failed_attempts' => 0,
                    'locked_until' => null,
                ]
            );
        });
    }

    /**
     * Simulasi user baru yang baru di-insert ke database tanpa record PIN (wajib setup PIN & ganti sandi awal).
     */
    public function pendingSecuritySetup(): static
    {
        return $this->withoutAfterCreating();
    }

    public function karyawanErp(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::where('slug', Role::SLUG_KARYAWAN_ERP)->value('id'),
            'job_title' => 'OPERATIONAL',
        ]);
    }

    public function hrd(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::where('slug', Role::SLUG_HRD)->value('id'),
            'job_title' => 'HRD',
        ]);
    }

    public function finance(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::where('slug', Role::SLUG_FINANCE)->value('id'),
            'job_title' => 'FINANCE',
        ]);
    }

    public function procurement(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::where('slug', Role::SLUG_PROCUREMENT)->value('id'),
            'job_title' => 'PROCUREMENT',
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::where('slug', Role::SLUG_ADMIN)->value('id'),
            'job_title' => 'BOD',
        ]);
    }
}
