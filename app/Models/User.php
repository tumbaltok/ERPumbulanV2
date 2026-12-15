<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'nip',
        'name',
        'email',
        'email_verified_at',
        'password',
        'job_title',
        'gender',
        'role_id',
        'station_id',
        'atasan_langsung_id',
        'atasan_dua_id',
        'tmt_bekerja',
        'sisa_cuti_tahun_lalu',
        'kuota_cuti_tahun_berjalan',
        'sisa_cuti_tahun_berjalan',
        'signature',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'tmt_bekerja' => 'date',
            'sisa_cuti_tahun_lalu' => 'integer',
            'kuota_cuti_tahun_berjalan' => 'integer',
            'sisa_cuti_tahun_berjalan' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (User $user): void {
            $cutiTahunan = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->first();
            if (! $cutiTahunan) {
                return;
            }

            $tahunSekarang = (int) now()->year;

            SaldoCuti::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'jenis_cuti_id' => $cutiTahunan->id,
                    'tahun' => $tahunSekarang,
                ],
                [
                    'kuota_awal' => (int) ($user->kuota_cuti_tahun_berjalan ?? 12),
                    'sisa_saldo' => (int) ($user->sisa_cuti_tahun_berjalan ?? 12),
                ]
            );

            if ((int) ($user->sisa_cuti_tahun_lalu ?? 0) > 0) {
                SaldoCuti::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'jenis_cuti_id' => $cutiTahunan->id,
                        'tahun' => $tahunSekarang - 1,
                    ],
                    [
                        'kuota_awal' => (int) $user->sisa_cuti_tahun_lalu,
                        'sisa_saldo' => (int) $user->sisa_cuti_tahun_lalu,
                    ]
                );
            }
        });
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class, 'station_id');
    }

    public function atasanLangsung(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atasan_langsung_id');
    }

    public function atasanDua(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atasan_dua_id');
    }

    public function bawahan(): HasMany
    {
        return $this->hasMany(User::class, 'atasan_langsung_id');
    }

    public function pengajuanCuti(): HasMany
    {
        return $this->hasMany(PengajuanCuti::class, 'user_id');
    }

    public function saldoCuti(): HasMany
    {
        return $this->hasMany(SaldoCuti::class, 'user_id');
    }

    public function getTotalSisaCutiAttribute(): int
    {
        return (int) $this->sisa_cuti_tahun_lalu + (int) $this->sisa_cuti_tahun_berjalan;
    }

    public function hasRole(string|array $roles): bool
    {
        $roleList = is_array($roles) ? $roles : explode(',', $roles);
        $normalized = array_map(fn (string $r) => strtolower(trim($r)), $roleList);

        $userSlug = strtolower((string) ($this->role?->slug ?? ''));
        $userRoleName = strtolower((string) ($this->role?->role_name ?? ''));

        return in_array($userSlug, $normalized, true) || in_array($userRoleName, $normalized, true);
    }

    public function isHrd(): bool
    {
        return (bool) ($this->role?->can_approve_hrd)
            || $this->hasRole([Role::SLUG_HRD, Role::SLUG_ADMIN]);
    }

    public function isAtasan(): bool
    {
        return (bool) ($this->role?->is_supervisor)
            || $this->hasRole([Role::SLUG_ATASAN]);
    }

    public function isPerempuan(): bool
    {
        return in_array(strtolower((string) $this->gender), ['perempuan', 'wanita', 'female', 'p'], true);
    }
}
