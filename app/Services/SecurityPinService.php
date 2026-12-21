<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserPin;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class SecurityPinService
{
    public const MAX_FAILED_ATTEMPTS = 5;
    public const LOCK_DURATION_SECONDS = 60;
    public const DEFAULT_RESET_PASSWORD = 'umbulan123';

    /**
     * Tetapkan PIN 6 digit awal untuk akun yang belum memiliki PIN aktif.
     */
    public function setInitialPin(User $user, string $plainPin): UserPin
    {
        $this->assertValidPinFormat($plainPin);

        return DB::transaction(function () use ($user, $plainPin): UserPin {
            /** @var UserPin|null $existing */
            $existing = UserPin::where('user_id', $user->id)->lockForUpdate()->first();

            if ($existing && ! empty($existing->pin)) {
                throw new DomainException('PIN keamanan sudah pernah ditetapkan dan tidak dapat diubah langsung oleh pengguna. Hubungi Admin jika perlu reset PIN.');
            }

            if ($existing) {
                $existing->update([
                    'pin' => Hash::make($plainPin),
                    'pin_set_at' => now(),
                    'failed_attempts' => 0,
                    'locked_until' => null,
                ]);

                return $existing->fresh();
            }

            return UserPin::create([
                'user_id' => $user->id,
                'pin' => Hash::make($plainPin),
                'pin_set_at' => now(),
                'must_change_password' => true,
                'password_changed_at' => null,
                'failed_attempts' => 0,
                'locked_until' => null,
            ]);
        });
    }

    /**
     * Selesaikan kewajiban ganti kata sandi awal dengan memverifikasi PIN terlebih dahulu.
     */
    public function completeInitialPasswordChange(User $user, string $plainPin, string $newPassword): void
    {
        $verification = $this->verify($user, $plainPin);
        if (! $verification['valid']) {
            throw new DomainException($verification['message'] ?? 'PIN keamanan tidak valid.');
        }

        if (Hash::check($newPassword, (string) $user->password)) {
            throw new DomainException('Kata sandi baru harus berbeda dari kata sandi awal yang diberikan Admin.');
        }

        DB::transaction(function () use ($user, $newPassword): void {
            /** @var User $lockedUser */
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedUser->update([
                'password' => Hash::make($newPassword),
            ]);

            UserPin::where('user_id', $lockedUser->id)->update([
                'must_change_password' => false,
                'password_changed_at' => now(),
                'failed_attempts' => 0,
                'locked_until' => null,
            ]);
        });
    }

    /**
     * Verifikasi PIN keamanan 6 digit milik pengguna dengan pembatasan percobaan gagal.
     *
     * @return array{valid: bool, message: ?string}
     */
    public function verify(User $user, string $plainPin): array
    {
        /** @var UserPin|null $userPin */
        $userPin = UserPin::where('user_id', $user->id)->first();

        if (! $userPin || empty($userPin->pin)) {
            return [
                'valid' => false,
                'message' => 'PIN keamanan akun belum diatur. Silakan selesaikan pengaturan PIN terlebih dahulu.',
            ];
        }

        if ($userPin->locked_until && $userPin->locked_until->isFuture()) {
            $seconds = max(1, (int) now()->diffInSeconds($userPin->locked_until, false));

            return [
                'valid' => false,
                'message' => "Terlalu banyak percobaan PIN salah. Silakan coba lagi dalam {$seconds} detik.",
            ];
        }

        if (! preg_match('/^\d{6}$/', $plainPin)) {
            return [
                'valid' => false,
                'message' => 'PIN keamanan harus terdiri dari tepat 6 digit angka.',
            ];
        }

        if (! Hash::check($plainPin, (string) $userPin->pin)) {
            $currentAttempts = ($userPin->locked_until && $userPin->locked_until->isPast())
                ? 1
                : ((int) $userPin->failed_attempts + 1);

            if ($currentAttempts >= self::MAX_FAILED_ATTEMPTS) {
                $userPin->update([
                    'failed_attempts' => $currentAttempts,
                    'locked_until' => now()->addSeconds(self::LOCK_DURATION_SECONDS),
                ]);

                return [
                    'valid' => false,
                    'message' => 'PIN keamanan tidak sesuai. Akses PIN dikunci sementara selama ' . self::LOCK_DURATION_SECONDS . ' detik.',
                ];
            }

            $remaining = self::MAX_FAILED_ATTEMPTS - $currentAttempts;
            $userPin->update([
                'failed_attempts' => $currentAttempts,
                'locked_until' => null,
            ]);

            return [
                'valid' => false,
                'message' => "PIN keamanan 6 digit tidak sesuai (sisa percobaan: {$remaining}).",
            ];
        }

        if ($userPin->failed_attempts > 0 || $userPin->locked_until !== null) {
            $userPin->update([
                'failed_attempts' => 0,
                'locked_until' => null,
            ]);
        }

        return [
            'valid' => true,
            'message' => null,
        ];
    }

    /**
     * Ubah PIN keamanan 6 digit oleh pengguna pada halaman Profil dengan verifikasi kata sandi akun.
     */
    public function changePinWithPassword(User $user, string $currentPassword, string $newPin): UserPin
    {
        if (! Hash::check($currentPassword, (string) $user->password)) {
            throw new DomainException('Kata sandi akun saat ini tidak sesuai.');
        }

        $this->assertValidPinFormat($newPin);

        return DB::transaction(function () use ($user, $newPin): UserPin {
            /** @var UserPin|null $existing */
            $existing = UserPin::where('user_id', $user->id)->lockForUpdate()->first();

            return UserPin::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'pin' => Hash::make($newPin),
                    'pin_set_at' => now(),
                    'must_change_password' => $existing ? (bool) $existing->must_change_password : false,
                    'password_changed_at' => $existing?->password_changed_at ?? now(),
                    'failed_attempts' => 0,
                    'locked_until' => null,
                ]
            );
        });
    }

    /**
     * Reset & tetapkan PIN baru (6 digit) oleh Admin / HRD tanpa mengubah password, role, maupun histori pengajuan.
     */
    public function resetPinByAdmin(User $targetUser, string $newPin): void
    {
        $this->assertValidPinFormat($newPin);

        DB::transaction(function () use ($targetUser, $newPin): void {
            /** @var User $lockedUser */
            $lockedUser = User::whereKey($targetUser->id)->lockForUpdate()->firstOrFail();
            /** @var UserPin|null $existing */
            $existing = UserPin::where('user_id', $lockedUser->id)->lockForUpdate()->first();

            UserPin::updateOrCreate(
                ['user_id' => $lockedUser->id],
                [
                    'pin' => Hash::make($newPin),
                    'pin_set_at' => now(),
                    'must_change_password' => $existing ? (bool) $existing->must_change_password : true,
                    'password_changed_at' => $existing?->password_changed_at,
                    'failed_attempts' => 0,
                    'locked_until' => null,
                ]
            );
        });
    }

    /**
     * Reset & tetapkan password baru oleh Admin / HRD tanpa mengubah PIN keamanan maupun histori pengajuan.
     */
    public function resetPasswordByAdmin(User $targetUser, string $newPassword, ?int $actingAdminId = null): void
    {
        DB::transaction(function () use ($targetUser, $newPassword, $actingAdminId): void {
            /** @var User $lockedUser */
            $lockedUser = User::whereKey($targetUser->id)->lockForUpdate()->firstOrFail();
            /** @var UserPin|null $existing */
            $existing = UserPin::where('user_id', $lockedUser->id)->lockForUpdate()->first();

            $lockedUser->forceFill([
                'password' => Hash::make($newPassword),
                'remember_token' => null,
            ])->save();

            UserPin::updateOrCreate(
                ['user_id' => $lockedUser->id],
                [
                    'pin' => $existing?->pin,
                    'pin_set_at' => $existing?->pin_set_at,
                    'must_change_password' => false,
                    'password_changed_at' => now(),
                    'failed_attempts' => 0,
                    'locked_until' => null,
                ]
            );

            $this->clearOtherUserDatabaseSessions($lockedUser->id, $actingAdminId);
        });
    }

    /**
     * Reset & tetapkan password baru sekaligus PIN baru (6 digit) oleh Admin / HRD.
     * Role, penempatan, jadwal, saldo cuti, serta riwayat Cuti/CAR/MPR pengguna tetap dipertahankan.
     */
    public function resetPasswordAndPinByAdmin(User $targetUser, string $newPassword, string $newPin, ?int $actingAdminId = null): void
    {
        $this->assertValidPinFormat($newPin);

        DB::transaction(function () use ($targetUser, $newPassword, $newPin, $actingAdminId): void {
            /** @var User $lockedUser */
            $lockedUser = User::whereKey($targetUser->id)->lockForUpdate()->firstOrFail();

            $lockedUser->forceFill([
                'password' => Hash::make($newPassword),
                'remember_token' => null,
            ])->save();

            UserPin::updateOrCreate(
                ['user_id' => $lockedUser->id],
                [
                    'pin' => Hash::make($newPin),
                    'pin_set_at' => now(),
                    'must_change_password' => false,
                    'password_changed_at' => now(),
                    'failed_attempts' => 0,
                    'locked_until' => null,
                ]
            );

            $this->clearOtherUserDatabaseSessions($lockedUser->id, $actingAdminId);
        });
    }

    private function clearOtherUserDatabaseSessions(int $targetUserId, ?int $actingAdminId): void
    {
        if (
            $targetUserId !== $actingAdminId
            && config('session.driver') === 'database'
            && Schema::hasTable('sessions')
        ) {
            DB::table('sessions')->where('user_id', $targetUserId)->delete();
        }
    }

    private function assertValidPinFormat(string $plainPin): void
    {
        if (! preg_match('/^\d{6}$/', $plainPin)) {
            throw new DomainException('PIN keamanan harus berupa 6 digit angka.');
        }
    }
}
