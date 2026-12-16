<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const SCHEDULE_NORMAL = 'normal';
    public const SCHEDULE_ROSTER = 'roster';
    public const DEFAULT_ANNUAL_QUOTA = 12;

    /**
     * Daftar Bagian / Jabatan resmi PT META Adhya Tirta Umbulan (selaras project Umbulan)
     * yang diperbolehkan dipilih saat registrasi mandiri karyawan.
     *
     * @var array<int, string>
     */
    public const REGISTERABLE_JOB_TITLES = [
        'ACCOUNT',
        'AREA (PIPELINE)',
        'ASSET',
        'CONSULTANT',
        'DOKUMENT CONTROL',
        'FINANCE',
        'GENERAL AFFAIRS',
        'GENERAL SERVICES',
        'HRD',
        'LEGAL',
        'MAINTANANCE (Booster-M)',
        'MAINTANANCE (Umbulan)',
        'MARKETING',
        'OPERATIONAL',
        'OPERATOR (Booster-M)',
        'OPERATOR (Umbulan)',
        'PROCUREMENT',
        'PUBLIC RELATIONS',
        'Q.HSE (Booster-M)',
        'Q.HSE (Umbulan)',
        'SECRETARY',
        'SPV OPERATOR (Booster-M)',
        'SPV OPERATOR (Umbulan)',
        'SUPORT',
    ];

    /**
     * Jabatan eksekutif yang hanya ditetapkan oleh HRD / seeder.
     *
     * @var array<int, string>
     */
    public const EXECUTIVE_JOB_TITLES = [
        'EXCECUTIVE ADVISOR',
        'GENERAL MANAGER',
    ];

    /**
     * @return array<int, string>
     */
    public static function registerableJobTitles(): array
    {
        return self::REGISTERABLE_JOB_TITLES;
    }

    /**
     * @return array<int, string>
     */
    public static function allJobTitles(): array
    {
        $titles = array_merge(self::REGISTERABLE_JOB_TITLES, self::EXECUTIVE_JOB_TITLES);
        sort($titles, SORT_NATURAL | SORT_FLAG_CASE);

        return $titles;
    }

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
        'avatar_path',
        'schedule_type',
        'normal_work_days',
        'normal_check_in',
        'normal_check_out',
        'roster_start_date',
        'sisa_cuti_tahun_lalu',
        'kuota_cuti_tahun_berjalan',
        'sisa_cuti_tahun_berjalan',
        'cuti_quota_year',
        'is_active',
    ];

    protected $attributes = [
        'schedule_type' => 'normal',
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
            'normal_work_days' => 'array',
            'roster_start_date' => 'date',
            'sisa_cuti_tahun_lalu' => 'integer',
            'kuota_cuti_tahun_berjalan' => 'integer',
            'sisa_cuti_tahun_berjalan' => 'integer',
            'cuti_quota_year' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            $user->sisa_cuti_tahun_lalu = max(0, (int) ($user->sisa_cuti_tahun_lalu ?? 0));
            $user->cuti_quota_year = $user->cuti_quota_year ?: (int) now()->year;
        });

        static::created(function (User $user): void {
            $cutiTahunan = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->first();
            if (! $cutiTahunan) {
                return;
            }

            $tahunQuota = (int) ($user->cuti_quota_year ?: now()->year);

            SaldoCuti::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'jenis_cuti_id' => $cutiTahunan->id,
                    'tahun' => $tahunQuota,
                ],
                [
                    'kuota_awal' => (int) ($user->kuota_cuti_tahun_berjalan ?? self::DEFAULT_ANNUAL_QUOTA),
                    'sisa_saldo' => (int) ($user->sisa_cuti_tahun_berjalan ?? self::DEFAULT_ANNUAL_QUOTA),
                ]
            );

            if ((int) ($user->sisa_cuti_tahun_lalu ?? 0) > 0) {
                SaldoCuti::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'jenis_cuti_id' => $cutiTahunan->id,
                        'tahun' => $tahunQuota - 1,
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

    public function pengajuanCuti(): HasMany
    {
        return $this->hasMany(PengajuanCuti::class, 'user_id');
    }

    public function pengajuanCars(): HasMany
    {
        return $this->hasMany(PengajuanCar::class, 'user_id');
    }

    public function pengajuanMprs(): HasMany
    {
        return $this->hasMany(PengajuanMpr::class, 'user_id');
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
            || $this->hasRole([Role::SLUG_HRD]);
    }

    public function isPerempuan(): bool
    {
        return in_array(strtolower((string) $this->gender), ['perempuan', 'wanita', 'female', 'p'], true);
    }

    public function isRoster(): bool
    {
        return $this->schedule_type === self::SCHEDULE_ROSTER;
    }

    public function isNormal(): bool
    {
        return ! $this->isRoster();
    }

    public function getScheduleLabelAttribute(): string
    {
        return $this->isRoster() ? 'Roster / Shift (Rotasi Selasa)' : 'Reguler (Senin – Jumat)';
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if (! $this->avatar_path || ! $this->id) {
            return null;
        }

        return route('avatar.show', [
            'user' => $this->id,
            'v' => $this->updated_at?->timestamp ?? 1,
        ]);
    }

    public function getInitialsAttribute(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $words = array_values(array_filter($words, fn (string $w) => $w !== ''));

        if (count($words) >= 2) {
            return strtoupper(mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1));
        }

        $single = $words[0] ?? 'U';

        return strtoupper(mb_substr($single, 0, 2));
    }
}
