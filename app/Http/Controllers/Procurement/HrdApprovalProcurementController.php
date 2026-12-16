<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\ApproveHrdProcurementRequest;
use App\Http\Requests\Procurement\RejectHrdProcurementRequest;
use App\Models\PengajuanCar;
use App\Models\PengajuanMpr;
use App\Models\Procurement;
use App\Services\ProcurementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HrdApprovalProcurementController extends Controller
{
    public function __construct(protected ProcurementService $procurementService)
    {
    }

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
        return $this->handleApprove($car, $request->validated('catatan_hrd'), 'hrd.car.show');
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
        return $this->handleApprove($mpr, $request->validated('catatan_hrd'), 'hrd.mpr.show');
    }

    public function rejectMpr(RejectHrdProcurementRequest $request, PengajuanMpr $mpr): RedirectResponse
    {
        return $this->handleReject($mpr, $request->validated('catatan_penolakan'), 'hrd.mpr.show');
    }

    private function renderIndex(Request $request, string $tipe): View
    {
        $statusFilter = $request->query('status', Procurement::STATUS_MENUNGGU_APPROVAL_HRD);
        $search = trim((string) $request->query('q', ''));
        $isCar = $tipe === Procurement::TYPE_CAR;

        $baseQuery = Procurement::withoutGlobalScopes()
            ->with(['user.role', 'user.station', 'details', 'hrdValidator'])
            ->where('tipe', $tipe)
            ->whereIn('status', [
                Procurement::STATUS_MENUNGGU_APPROVAL_HRD,
                Procurement::STATUS_APPROVED,
                Procurement::STATUS_REJECTED,
            ]);

        $stats = [
            'menunggu_approval_hrd' => (clone $baseQuery)->where('status', Procurement::STATUS_MENUNGGU_APPROVAL_HRD)->count(),
            'approved' => (clone $baseQuery)->where('status', Procurement::STATUS_APPROVED)->count(),
            'rejected' => (clone $baseQuery)->where('status', Procurement::STATUS_REJECTED)->count(),
            'all' => (clone $baseQuery)->count(),
        ];

        $query = clone $baseQuery;

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('nomor_pengajuan', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search): void {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('nip', 'like', "%{$search}%")
                            ->orWhere('job_title', 'like', "%{$search}%");
                    });
            });
        }

        $daftarPengajuan = $query->orderByRaw("CASE WHEN status = 'menunggu_approval_hrd' THEN 0 ELSE 1 END")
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
        $procurement->load(['user.role', 'user.station', 'details', 'hrdValidator.role']);

        return view('hrd.procurement.show', [
            'item' => $procurement,
            'isCar' => $procurement->tipe === Procurement::TYPE_CAR,
        ]);
    }

    private function handleApprove(Procurement $procurement, ?string $catatanHrd, string $redirectRoute): RedirectResponse
    {
        try {
            $this->procurementService->approveByHrd($procurement, Auth::user(), $catatanHrd);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route($redirectRoute, $procurement)
            ->with('success', "Pengajuan {$procurement->tipe} {$procurement->nomor_pengajuan} telah diverifikasi & disetujui HRD.");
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
