<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory;

    public const LEVEL_1 = '1';

    public const LEVEL_2 = '2';

    public const LEVEL_3_HRD = '3.1';

    public const LEVEL_3_FINANCE = '3.2';

    public const LEVEL_3_PROCUREMENT = '3.3';

    public const LEVEL_4 = '4';

    public const SLUG_KARYAWAN = 'karyawan';

    public const SLUG_KARYAWAN_ERP = 'karyawan_erp';

    public const SLUG_HRD = 'hrd';

    public const SLUG_FINANCE = 'finance';

    public const SLUG_PROCUREMENT = 'procurement';

    public const SLUG_ADMIN = 'admin';

    /**
     * @var array<int, string>
     */
    public const ALL_SLUGS = [
        self::SLUG_KARYAWAN,
        self::SLUG_KARYAWAN_ERP,
        self::SLUG_HRD,
        self::SLUG_FINANCE,
        self::SLUG_PROCUREMENT,
        self::SLUG_ADMIN,
    ];

    /**
     * @var array<int, string>
     */
    public const REVIEWER_SLUGS = [
        self::SLUG_HRD,
        self::SLUG_FINANCE,
        self::SLUG_PROCUREMENT,
        self::SLUG_ADMIN,
    ];

    protected $fillable = [
        'role_name',
        'slug',
        'level',
        'description',
        'can_approve_hrd',
        'is_supervisor',
        'can_submit_cuti',
        'can_submit_car',
        'can_submit_mpr',
        'can_review_cuti',
        'can_review_car',
        'can_disburse_car',
        'can_review_mpr',
        'can_manage_schedule',
        'can_manage_accounts',
        'can_manage_traffic',
        'is_super_admin',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'can_approve_hrd' => 'boolean',
            'is_supervisor' => 'boolean',
            'can_submit_cuti' => 'boolean',
            'can_submit_car' => 'boolean',
            'can_submit_mpr' => 'boolean',
            'can_review_cuti' => 'boolean',
            'can_review_car' => 'boolean',
            'can_disburse_car' => 'boolean',
            'can_review_mpr' => 'boolean',
            'can_manage_schedule' => 'boolean',
            'can_manage_accounts' => 'boolean',
            'can_manage_traffic' => 'boolean',
            'is_super_admin' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
    }

    public function trafficRules(): HasMany
    {
        return $this->hasMany(ApprovalTrafficRule::class, 'target_role_id');
    }

    public function getNameAttribute(): string
    {
        return (string) $this->role_name;
    }
}
