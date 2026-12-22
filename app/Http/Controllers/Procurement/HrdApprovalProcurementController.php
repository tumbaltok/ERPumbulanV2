<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\ApproveHrdProcurementRequest;
use App\Http\Requests\Procurement\DisburseCarRequest;
use App\Http\Requests\Procurement\RejectHrdProcurementRequest;
use App\Http\Requests\Procurement\UpdateMprStatusRequest;
use App\Models\ApprovalTrafficRule;
use App\Models\PengajuanCar;
use App\Models\PengajuanMpr;
use App\Models\Procurement;
use App\Models\User;
use App\Services\ProcurementService;
use App\Services\TrafficRoutingService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HrdApprovalProcurementController extends Controller
{
    public function __construct(
        protected ProcurementService $procurementService,
        protected TrafficRoutingService $trafficRoutingService
    ) {}

    public function indexCar(Request $request): View
    {
        return $this->renderIndex($request, Procurement::TYPE_CAR);
    }

    public function showCar(PengajuanCar $car): View
    {
        return $this->renderShow($car);
    }

    public function approveCar(ApproveHrdProcurementRequest $request, PengajuanCar $car): RedirectResponse
    {
        try {
            $this->procurementService->approveCarStage1(
                $car,
                Auth::user(),
                $request->validated('catatan_hrd')
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('hrd.car.show', $car)
            ->with('success', "Pengajuan CAR {$car->nomor_pengajuan} telah ditandai Diketahui dan diteruskan ke antrean Finance.");
    }

    public function disburseCar(DisburseCarRequest $request, PengajuanCar $car): RedirectResponse
    {
        try {
            $this->procurementService->disburseCarByFinance(
                $car,
                Auth::user(),
                $request->file('bukti_transfer'),
                $request->validated('finance_note')
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('hrd.car.show', $car)
            ->with('success', "Dana CAR {$car->nomor_pengajuan} telah dikonfirmasi cair/dikirim dan notifikasi telah dikirim ke pemohon.");
    }

    public function rejectCar(RejectHrdProcurementRequest $request, PengajuanCar $car): RedirectResponse
    {
        return $this->handleReject($car, $request->validated('catatan_penolakan'), 'hrd.car.show');
    }

    public function indexMpr(Request $request): View
    {
        return $this->renderIndex($request, Procurement::TYPE_MPR);
    }

    public function showMpr(PengajuanMpr $mpr): View
    {
        return $this->renderShow($mpr);
    }

    public function approveMpr(ApproveHrdProcurementRequest $request, PengajuanMpr $mpr): RedirectResponse
    {
        try {
            $this->procurementService->updateMprStatus(
                $mpr,
                Auth::user(),
                Procurement::STATUS_DIPROSES_PROCUREMENT,
                null,
                $request->validated('catatan_hrd')
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('hrd.mpr.show', $mpr)
            ->with('success', "Pengajuan MPR {$mpr->nomor_pengajuan} diterima & sedang diproses Procurement.");
    }

    public function updateMprStatus(UpdateMprStatusRequest $request, PengajuanMpr $mpr): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $updated = $this->procurementService->updateMprStatus(
                $mpr,
                Auth::user(),
                $validated['target_status'],
                $validated['po_number'] ?? null,
                $validated['procurement_note'] ?? null
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('hrd.mpr.show', $mpr)
            ->with('success', "Status MPR {$mpr->nomor_pengajuan} berhasil diperbarui menjadi \"{$updated->status_label}\".");
    }

    public function rejectMpr(RejectHrdProcurementRequest $request, PengajuanMpr $mpr): RedirectResponse
    {
        return $this->handleReject($mpr, $request->validated('catatan_penolakan'), 'hrd.mpr.show');
    }

    private function renderIndex(Request $request, string $tipe): View
    {
        /** @var User $authUser */
        $authUser = Auth::user();
        $isCar = $tipe === Procurement::TYPE_CAR;

        if ($isCar) {
            $defaultTab = ($authUser->canDisburseCar() && ! $authUser->canReviewCarStage1())
                ? Procurement::STATUS_MENUNGGU_PENCAIRAN_FINANCE
                : Procurement::STATUS_MENUNGGU_APPROVAL_HRD;
        } else {
            $defaultTab = Procurement::STATUS_MENUNGGU_APPROVAL_PROCUREMENT;
        }

        $statusFilter = (string) $request->query('status', $defaultTab);
        $search = trim((string) $request->query('q', ''));

        $allowedStatuses = $isCar
            ? [
                Procurement::STATUS_MENUNGGU_APPROVAL_HRD,
                Procurement::STATUS_MENUNGGU_PENCAIRAN_FINANCE,
                Procurement::STATUS_DICAIRKAN,
                Procurement::STATUS_APPROVED,
                Procurement::STATUS_REJECTED,
            ]
            : [
                Procurement::STATUS_MENUNGGU_APPROVAL_PROCUREMENT,
                Procurement::STATUS_MENUNGGU_APPROVAL_HRD,
                Procurement::STATUS_DIPROSES_PROCUREMENT,
                Procurement::STATUS_SUDAH_PO,
                Procurement::STATUS_SELESAI,
                Procurement::STATUS_APPROVED,
                Procurement::STATUS_REJECTED,
            ];

        $baseQuery = Procurement::withoutGlobalScopes()
            ->with(['user.role', 'user.station', 'details', 'hrdValidator', 'knownBy', 'assignedFinance', 'financeValidator', 'procurementValidator'])
            ->where('tipe', $tipe)
            ->whereIn('status', $allowedStatuses);

        if ($isCar) {
            $stats = [
                'stage1_pending' => (clone $baseQuery)->where('status', Procurement::STATUS_MENUNGGU_APPROVAL_HRD)->count(),
                'finance_pending' => (clone $baseQuery)->where('status', Procurement::STATUS_MENUNGGU_PENCAIRAN_FINANCE)->count(),
                'completed' => (clone $baseQuery)->whereIn('status', [Procurement::STATUS_DICAIRKAN, Procurement::STATUS_APPROVED])->count(),
                'rejected' => (clone $baseQuery)->where('status', Procurement::STATUS_REJECTED)->count(),
                'all' => (clone $baseQuery)->count(),
            ];
        } else {
            $stats = [
                'mpr_pending' => (clone $baseQuery)->whereIn('status', [Procurement::STATUS_MENUNGGU_APPROVAL_PROCUREMENT, Procurement::STATUS_MENUNGGU_APPROVAL_HRD])->count(),
                'in_process' => (clone $baseQuery)->whereIn('status', [Procurement::STATUS_DIPROSES_PROCUREMENT, Procurement::STATUS_APPROVED])->count(),
                'sudah_po' => (clone $baseQuery)->where('status', Procurement::STATUS_SUDAH_PO)->count(),
                'selesai' => (clone $baseQuery)->where('status', Procurement::STATUS_SELESAI)->count(),
                'rejected' => (clone $baseQuery)->where('status', Procurement::STATUS_REJECTED)->count(),
                'all' => (clone $baseQuery)->count(),
            ];
        }

        $query = clone $baseQuery;

        if ($statusFilter !== 'all') {
            if (! $isCar && $statusFilter === Procurement::STATUS_MENUNGGU_APPROVAL_PROCUREMENT) {
                $query->whereIn('status', [Procurement::STATUS_MENUNGGU_APPROVAL_PROCUREMENT, Procurement::STATUS_MENUNGGU_APPROVAL_HRD]);
            } elseif (! $isCar && $statusFilter === Procurement::STATUS_DIPROSES_PROCUREMENT) {
                $query->whereIn('status', [Procurement::STATUS_DIPROSES_PROCUREMENT, Procurement::STATUS_APPROVED]);
            } elseif ($isCar && $statusFilter === Procurement::STATUS_DICAIRKAN) {
                $query->whereIn('status', [Procurement::STATUS_DICAIRKAN, Procurement::STATUS_APPROVED]);
            } else {
                $query->where('status', $statusFilter);
            }
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('nomor_pengajuan', 'like', "%{$search}%")
                    ->orWhere('po_number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq->searchIdentity($search));
            });
        }

        $daftarPengajuan = $query
            ->orderByDesc('submitted_to_hrd_at')
            ->orderByDesc('created_at')
            ->get();

        return view('hrd.procurement.index', [
            'tipe' => $tipe,
            'isCar' => $isCar,
            'daftarPengajuan' => $daftarPengajuan,
            'stats' => $stats,
            'statusFilter' => $statusFilter,
            'search' => $search,
        ]);
    }

    private function renderShow(Procurement $procurement): View
    {
        /** @var User $authUser */
        $authUser = Auth::user();
        $procurement->load([
            'user.role',
            'user.station',
            'details',
            'hrdValidator.role',
            'knownBy.role',
            'assignedFinance.role',
            'financeValidator.role',
            'procurementValidator.role',
        ]);

        $isCar = $procurement->tipe === Procurement::TYPE_CAR;
        $canValidateCarStage1 = $isCar
            && $procurement->canBeValidatedStage1()
            && $this->trafficRoutingService->canHandleStage($authUser, ApprovalTrafficRule::STAGE_CAR_VALIDATION, $procurement);

        $canDisburseCarStage2 = $isCar
            && $procurement->canBeDisbursedByFinance()
            && $this->trafficRoutingService->canHandleStage($authUser, ApprovalTrafficRule::STAGE_CAR_FINANCE, $procurement);

        $canUpdateMpr = ! $isCar
            && $procurement->canUpdateMprProgress()
            && $this->trafficRoutingService->canHandleStage($authUser, ApprovalTrafficRule::STAGE_MPR_PROCUREMENT, $procurement);

        $canReject = $isCar
            ? ($canValidateCarStage1 || $canDisburseCarStage2)
            : ($canUpdateMpr && in_array($procurement->status, [
                Procurement::STATUS_MENUNGGU_APPROVAL_PROCUREMENT,
                Procurement::STATUS_MENUNGGU_APPROVAL_HRD,
                Procurement::STATUS_DIPROSES_PROCUREMENT,
            ], true));

        return view('hrd.procurement.show', [
            'item' => $procurement,
            'isCar' => $isCar,
            'canValidateCarStage1' => $canValidateCarStage1,
            'canDisburseCarStage2' => $canDisburseCarStage2,
            'canUpdateMpr' => $canUpdateMpr,
            'canReject' => $canReject,
        ]);
    }

    private function handleReject(Procurement $procurement, string $catatanPenolakan, string $redirectRoute): RedirectResponse
    {
        try {
            $this->procurementService->rejectByHrd($procurement, Auth::user(), $catatanPenolakan);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route($redirectRoute, $procurement)
            ->with('success', "Pengajuan {$procurement->tipe} {$procurement->nomor_pengajuan} ditolak agar pemohon dapat memperbaiki dan mengunggah ulang berkas scan.");
    }
}
