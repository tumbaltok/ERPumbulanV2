<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalTrafficRule extends Model
{
    public const MODULE_CUTI = 'CUTI';

    public const MODULE_CAR = 'CAR';

    public const MODULE_MPR = 'MPR';

    public const STAGE_CUTI_APPROVAL = 'cuti_approval';

    public const STAGE_CAR_VALIDATION = 'car_validation';

    public const STAGE_CAR_FINANCE = 'car_finance_disbursement';

    public const STAGE_MPR_PROCUREMENT = 'mpr_procurement';

    /**
     * @var array<int, string>
     */
    public const ALL_STAGES = [
        self::STAGE_CUTI_APPROVAL,
        self::STAGE_CAR_VALIDATION,
        self::STAGE_CAR_FINANCE,
        self::STAGE_MPR_PROCUREMENT,
    ];

    protected $fillable = [
        'module',
        'stage_order',
        'stage_code',
        'stage_label',
        'target_role_id',
        'target_user_id',
        'is_active',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stage_order' => 'integer',
            'target_role_id' => 'integer',
            'target_user_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function targetRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'target_role_id');
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }
}
