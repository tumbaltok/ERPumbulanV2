<?php

namespace App\Http\Controllers\Cuti;

use App\Http\Controllers\Controller;
use App\Models\PengajuanCuti;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AtasanCutiController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $daftarPengajuan = PengajuanCuti::with(['user.role', 'user.station', 'jenisCuti', 'subCuti'])
            ->where(function ($q) use ($user): void {
                $q->where('approver_level_1_id', $user->id)
                    ->orWhere('approver_level_2_id', $user->id)
                    ->orWhereHas('user', function ($uq) use ($user): void {
                        $uq->where('atasan_langsung_id', $user->id)
                            ->orWhere('atasan_dua_id', $user->id);
                    });
            })
            ->latest()
            ->get();

        return view('atasan.cuti.index', compact('daftarPengajuan'));
    }
}
