<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateTrafficRulesRequest;
use App\Models\ApprovalTrafficRule;
use App\Models\Role;
use App\Models\User;
use App\Services\TrafficRoutingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TrafficRuleController extends Controller
{
    public function __construct(protected TrafficRoutingService $trafficRoutingService) {}

    public function index(): View
    {
        $rules = $this->trafficRoutingService->getAllRules();
        $reviewerRoles = Role::whereIn('slug', Role::REVIEWER_SLUGS)
            ->orderBy('id')
            ->get();
        $activeUsers = User::with('role')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.traffic.index', compact('rules', 'reviewerRoles', 'activeUsers'));
    }

    public function update(UpdateTrafficRulesRequest $request): RedirectResponse
    {
        $payload = $request->validated('rules');

        DB::transaction(function () use ($payload): void {
            foreach (ApprovalTrafficRule::ALL_STAGES as $stageCode) {
                $entry = $payload[$stageCode] ?? null;
                if (! $entry) {
                    continue;
                }

                $targetUserId = ! empty($entry['target_user_id'])
                    ? (int) $entry['target_user_id']
                    : null;

                ApprovalTrafficRule::where('stage_code', $stageCode)->update([
                    'target_role_id' => (int) $entry['target_role_id'],
                    'target_user_id' => $targetUserId,
                ]);
            }
        });

        $this->trafficRoutingService->clearCache();

        return redirect()
            ->route('admin.traffic.index')
            ->with('success', 'Konfigurasi alur traffic approval CUTI, CAR & MPR berhasil disimpan dan langsung aktif.');
    }
}
