<?php

namespace App\Http\Controllers\Cuti;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cuti\ApproveHrdCutiRequest;
use App\Http\Requests\Cuti\RejectHrdCutiRequest;
use App\Models\PengajuanCuti;
use App\Services\CutiService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HrdApprovalCutiController extends Controller
{
    public function __construct(protected CutiService $cutiService)
    {
    }

    public function index(Request $request): View
    {
        $statusFilter = $request->query('status', PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD);
        $search = trim((string) $request->query('q', ''));

        $baseQuery = PengajuanCuti::with([
            'user.role',
            'user.station',
            'jenisCuti',
            'subCuti',
            'hrdValidator',
        ])->whereIn('status', [
            PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD,
            PengajuanCuti::STATUS_APPROVED,
            PengajuanCuti::STATUS_REJECTED,
        ]);

        $stats = [
            'menunggu_approval_hrd' => (clone $baseQuery)->where('status', PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD)->count(),
            'approved' => (clone $baseQuery)->where('status', PengajuanCuti::STATUS_APPROVED)->count(),
            'rejected' => (clone $baseQuery)->where('status', PengajuanCuti::STATUS_REJECTED)->count(),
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

        return view('hrd.cuti.index', compact('daftarPengajuan', 'stats', 'statusFilter', 'search'));
    }

    public function show(PengajuanCuti $pengajuan): View
    {
        $pengajuan->load([
            'user.role',
            'user.station',
            'jenisCuti',
            'subCuti',
            'approverLevel1.role',
            'approverLevel2.role',
            'hrdValidator.role',
        ]);

        $ringkasanSaldo = $this->cutiService->hitungRingkasanSaldo($pengajuan);

        return view('hrd.cuti.show', compact('pengajuan', 'ringkasanSaldo'));
    }

    public function approveHrd(ApproveHrdCutiRequest $request, PengajuanCuti $pengajuan): RedirectResponse
    {
        try {
            $this->cutiService->approveByHrd(
                $pengajuan,
                Auth::user(),
                $request->validated('catatan_hrd')
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('hrd.cuti.show', $pengajuan)
            ->with('success', "Pengajuan cuti {$pengajuan->nomor_pengajuan} disetujui HRD dan saldo cuti karyawan telah diperbarui.");
    }

    public function rejectHrd(RejectHrdCutiRequest $request, PengajuanCuti $pengajuan): RedirectResponse
    {
        try {
            $this->cutiService->rejectByHrd(
                $pengajuan,
                Auth::user(),
                $request->validated('catatan_penolakan')
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('hrd.cuti.show', $pengajuan)
            ->with('success', "Pengajuan cuti {$pengajuan->nomor_pengajuan} telah ditolak. Sisa cuti karyawan tidak dikurangi.");
    }
}
