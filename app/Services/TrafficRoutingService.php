<?php

namespace App\Services;

use App\Models\ApprovalTrafficRule;
use App\Models\Procurement;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class TrafficRoutingService
{
    /**
     * @var array<string, ApprovalTrafficRule|null>
     */
    private array $ruleCache = [];

    public function clearCache(): void
    {
        $this->ruleCache = [];
    }

    public function getRule(string $stageCode): ?ApprovalTrafficRule
    {
        if (array_key_exists($stageCode, $this->ruleCache)) {
            return $this->ruleCache[$stageCode];
        }

        if (! Schema::hasTable('approval_traffic_rules')) {
            return $this->ruleCache[$stageCode] = null;
        }

        return $this->ruleCache[$stageCode] = ApprovalTrafficRule::with(['targetRole', 'targetUser'])
            ->where('stage_code', $stageCode)
            ->first();
    }

    /**
     * @return Collection<int, ApprovalTrafficRule>
     */
    public function getAllRules(): Collection
    {
        if (! Schema::hasTable('approval_traffic_rules')) {
            return collect();
        }

        return ApprovalTrafficRule::with(['targetRole', 'targetUser.role'])
            ->orderByRaw("CASE module WHEN 'CUTI' THEN 1 WHEN 'CAR' THEN 2 WHEN 'MPR' THEN 3 ELSE 4 END")
            ->orderBy('stage_order')
            ->get();
    }

    public function canAccessStageMenu(User $user, string $stageCode): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        $rule = $this->getRule($stageCode);
        if ($rule && $rule->is_active) {
            if ((int) $user->role_id === (int) $rule->target_role_id) {
                return $rule->target_user_id === null || (int) $user->id === (int) $rule->target_user_id;
            }

            if ($rule->target_user_id !== null && (int) $user->id === (int) $rule->target_user_id) {
                return true;
            }

            return false;
        }

        return $this->fallbackRoleAbilityForStage($user, $stageCode);
    }

    public function canHandleStage(User $user, string $stageCode, ?Procurement $procurement = null): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        $rule = $this->getRule($stageCode);

        if ($stageCode === ApprovalTrafficRule::STAGE_CAR_FINANCE && $procurement && $procurement->assigned_finance_id !== null) {
            $matchesAssigned = (int) $user->id === (int) $procurement->assigned_finance_id;
            $matchesCurrentRuleUser = $rule?->target_user_id !== null && (int) $user->id === (int) $rule->target_user_id;

            return $matchesAssigned || $matchesCurrentRuleUser;
        }

        return $this->canAccessStageMenu($user, $stageCode);
    }

    /**
     * @return Collection<int, User>
     */
    public function resolveRecipients(string $stageCode, ?int $excludeUserId = null, ?int $specificUserId = null): Collection
    {
        $rule = $this->getRule($stageCode);
        $targetUserId = $specificUserId ?? $rule?->target_user_id;

        if ($targetUserId !== null) {
            $pic = User::where('is_active', true)
                ->whereKey($targetUserId)
                ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
                ->get();

            if ($pic->isNotEmpty()) {
                return $pic;
            }
        }

        if ($rule && $rule->target_role_id) {
            return User::where('is_active', true)
                ->where('role_id', $rule->target_role_id)
                ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
                ->get();
        }

        $fallbackSlug = match ($stageCode) {
            ApprovalTrafficRule::STAGE_CAR_FINANCE => Role::SLUG_FINANCE,
            ApprovalTrafficRule::STAGE_MPR_PROCUREMENT => Role::SLUG_PROCUREMENT,
            default => Role::SLUG_HRD,
        };

        return User::where('is_active', true)
            ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->whereHas('role', fn ($q) => $q->where('slug', $fallbackSlug))
            ->get();
    }

    public function resolveAssignedFinanceUserId(): ?int
    {
        $rule = $this->getRule(ApprovalTrafficRule::STAGE_CAR_FINANCE);
        if (! $rule || ! $rule->target_user_id) {
            return null;
        }

        $exists = User::whereKey($rule->target_user_id)
            ->where('is_active', true)
            ->exists();

        return $exists ? (int) $rule->target_user_id : null;
    }

    private function fallbackRoleAbilityForStage(User $user, string $stageCode): bool
    {
        $role = $user->role;
        if (! $role) {
            return false;
        }

        return match ($stageCode) {
            ApprovalTrafficRule::STAGE_CUTI_APPROVAL => (bool) $role->can_review_cuti || (bool) $role->can_approve_hrd,
            ApprovalTrafficRule::STAGE_CAR_VALIDATION => (bool) $role->can_review_car || (bool) $role->can_approve_hrd,
            ApprovalTrafficRule::STAGE_CAR_FINANCE => (bool) $role->can_disburse_car,
            ApprovalTrafficRule::STAGE_MPR_PROCUREMENT => (bool) $role->can_review_mpr,
            default => false,
        };
    }
}
