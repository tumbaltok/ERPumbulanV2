<?php

namespace App\Http\Controllers;

use App\Models\PengajuanCar;
use App\Models\PengajuanCuti;
use App\Models\PengajuanMpr;
use App\Models\Procurement;
use App\Models\User;
use App\Services\CutiService;
use App\Services\ScheduleService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected ScheduleService $scheduleService,
        protected CutiService $cutiService
    ) {}

    public function index(): View
    {
        /** @var User $user */
        $user = Auth::user()->load(['role', 'station']);
        $this->cutiService->ensureCurrentYearQuota($user);

        $myLeaveQuery = PengajuanCuti::with(['jenisCuti', 'subCuti'])
            ->where('user_id', $user->id);

        $recentPengajuan = (clone $myLeaveQuery)
            ->latest()
            ->take(5)
            ->get();

        $carryOverMaxMonth = $this->cutiService->getCarryOverMaxMonth();

        $stats = [
            'sisa_tahun_lalu' => (int) $user->sisa_cuti_tahun_lalu,
            'kuota_tahunan' => (int) $user->kuota_cuti_tahun_berjalan,
            'sisa_tahun_berjalan' => (int) $user->sisa_cuti_tahun_berjalan,
            'total_sisa_cuti' => $user->total_sisa_cuti,
            'tahun_kuota' => (int) ($user->cuti_quota_year ?? now()->year),
            'carry_over_max_month' => $carryOverMaxMonth,
            'carry_over_max_month_name' => $this->cutiService->getMonthNameIndonesian($carryOverMaxMonth),
            'carry_over_active' => $this->cutiService->isCarryOverPeriodActive(),
            'menunggu_upload_ttd' => (clone $myLeaveQuery)
                ->whereIn('status', [PengajuanCuti::STATUS_DRAFT, PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD])
                ->count(),
            'menunggu_approval_hrd' => (clone $myLeaveQuery)
                ->where('status', PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD)
                ->count(),
            'disetujui' => (clone $myLeaveQuery)
                ->where('status', PengajuanCuti::STATUS_APPROVED)
                ->count(),
            'ditolak' => (clone $myLeaveQuery)
                ->where('status', PengajuanCuti::STATUS_REJECTED)
                ->count(),
        ];

        $todaySchedule = $this->scheduleService->getTodaySchedule($user);
        $workingStatus = $this->scheduleService->getWorkingStatusText($user);
        $rosterPreview = $user->isRoster() ? $this->scheduleService->getRosterUpcomingPreview($user) : [];

        $hrdPendingCount = $user->canReviewCuti()
            ? PengajuanCuti::where('status', PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD)->count()
            : 0;

        $hrdCarPendingCount = 0;
        if ($user->canReviewCarStage1()) {
            $hrdCarPendingCount += PengajuanCar::where('status', Procurement::STATUS_MENUNGGU_APPROVAL_HRD)->count();
        }
        if ($user->canDisburseCar()) {
            $hrdCarPendingCount += PengajuanCar::where('status', Procurement::STATUS_MENUNGGU_PENCAIRAN_FINANCE)->count();
        }

        $hrdMprPendingCount = $user->canReviewMpr()
            ? PengajuanMpr::whereIn('status', [
                Procurement::STATUS_MENUNGGU_APPROVAL_PROCUREMENT,
                Procurement::STATUS_MENUNGGU_APPROVAL_HRD,
            ])->count()
            : 0;

        $recentCars = $user->canSubmitCar()
            ? PengajuanCar::with('details')
                ->where('user_id', $user->id)
                ->latest()
                ->take(5)
                ->get()
            : collect();

        $recentMprs = $user->canSubmitMpr()
            ? PengajuanMpr::with('details')
                ->where('user_id', $user->id)
                ->latest()
                ->take(5)
                ->get()
            : collect();

        return view('dashboard.index', compact(
            'user',
            'stats',
            'recentPengajuan',
            'recentCars',
            'recentMprs',
            'hrdPendingCount',
            'hrdCarPendingCount',
            'hrdMprPendingCount',
            'todaySchedule',
            'workingStatus',
            'rosterPreview'
        ));
    }
}
