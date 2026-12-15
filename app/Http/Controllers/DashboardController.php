<?php

namespace App\Http\Controllers;

use App\Models\PengajuanCuti;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        /** @var User $user */
        $user = Auth::user()->load(['role', 'station', 'atasanLangsung', 'atasanDua']);

        $myLeaveQuery = PengajuanCuti::with(['jenisCuti', 'subCuti'])
            ->where('user_id', $user->id);

        $recentPengajuan = (clone $myLeaveQuery)
            ->latest()
            ->take(5)
            ->get();

        $stats = [
            'sisa_tahun_lalu' => (int) $user->sisa_cuti_tahun_lalu,
            'kuota_tahun_berjalan' => (int) $user->kuota_cuti_tahun_berjalan,
            'sisa_tahun_berjalan' => (int) $user->sisa_cuti_tahun_berjalan,
            'total_sisa_cuti' => $user->total_sisa_cuti,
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

        $hrdPendingCount = 0;
        if ($user->isHrd()) {
            $hrdPendingCount = PengajuanCuti::where('status', PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD)->count();
        }

        $atasanSubordinatePendingCount = 0;
        if ($user->isAtasan()) {
            $atasanSubordinatePendingCount = PengajuanCuti::where(function ($q) use ($user): void {
                $q->where('approver_level_1_id', $user->id)
                    ->orWhere('approver_level_2_id', $user->id);
            })->where('status', PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD)->count();
        }

        return view('dashboard.index', compact(
            'user',
            'stats',
            'recentPengajuan',
            'hrdPendingCount',
            'atasanSubordinatePendingCount'
        ));
    }
}
