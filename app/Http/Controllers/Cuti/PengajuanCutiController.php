<?php

namespace App\Http\Controllers\Cuti;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cuti\StorePengajuanCutiRequest;
use App\Http\Requests\Cuti\UploadScanCutiRequest;
use App\Models\JenisCuti;
use App\Models\PengajuanCuti;
use App\Models\SubCuti;
use App\Models\User;
use App\Services\CutiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class PengajuanCutiController extends Controller
{
    public function __construct(protected CutiService $cutiService)
    {
    }

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user()->load(['role', 'station']);
        $statusFilter = $request->query('status', 'all');

        $allUserLeaves = PengajuanCuti::with(['jenisCuti', 'subCuti', 'hrdValidator'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $pengajuanList = $statusFilter === 'all'
            ? $allUserLeaves
            : $allUserLeaves->where('status', $statusFilter)->values();

        $summary = [
            'total' => $allUserLeaves->count(),
            'menunggu_upload' => $allUserLeaves->whereIn('status', [PengajuanCuti::STATUS_DRAFT, PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD])->count(),
            'menunggu_hrd' => $allUserLeaves->where('status', PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD)->count(),
            'approved' => $allUserLeaves->where('status', PengajuanCuti::STATUS_APPROVED)->count(),
            'rejected' => $allUserLeaves->where('status', PengajuanCuti::STATUS_REJECTED)->count(),
        ];

        return view('cuti.index', compact('user', 'pengajuanList', 'summary', 'statusFilter'));
    }

    public function create(): View
    {
        /** @var User $user */
        $user = Auth::user()->load(['role', 'station', 'atasanLangsung', 'atasanDua']);

        $jenisCutis = JenisCuti::with(['subCutis' => fn ($q) => $q->orderBy('id')])
            ->orderBy('id')
            ->get()
            ->filter(fn (JenisCuti $j) => $j->isAllowedForUser($user))
            ->map(function (JenisCuti $j) use ($user): JenisCuti {
                $filteredSubs = $j->subCutis
                    ->filter(fn (SubCuti $s) => $s->isAllowedForUser($user))
                    ->values();
                $j->setRelation('subCutis', $filteredSubs);

                return $j;
            })
            ->values();

        $daftarAtasan = User::with('role')
            ->where('id', '!=', $user->id)
            ->whereHas('role', fn ($q) => $q->where('is_supervisor', true))
            ->orderBy('name')
            ->get();

        $pendingPotongSaldo = (int) PengajuanCuti::with(['jenisCuti', 'subCuti'])
            ->where('user_id', $user->id)
            ->whereIn('status', [
                PengajuanCuti::STATUS_DRAFT,
                PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD,
                PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD,
            ])
            ->get()
            ->filter(fn (PengajuanCuti $item) => $item->apakahMemotongSaldo())
            ->sum('total_hari');

        return view('cuti.create', compact('user', 'jenisCutis', 'daftarAtasan', 'pendingPotongSaldo'));
    }

    public function store(StorePengajuanCutiRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $validated = $request->validated();

        $jenisCuti = JenisCuti::findOrFail($validated['jenis_cuti_id']);
        $subCuti = ! empty($validated['sub_cuti_id']) ? SubCuti::find($validated['sub_cuti_id']) : null;

        $mulai = Carbon::parse($validated['tanggal_mulai'])->startOfDay();
        $selesai = Carbon::parse($validated['tanggal_selesai'])->startOfDay();

        $totalHari = $this->cutiService->hitungTotalHari($mulai, $selesai, $jenisCuti);

        if ($totalHari <= 0) {
            return back()
                ->withErrors(['tanggal_mulai' => 'Rentang tanggal yang dipilih tidak memiliki hari kerja efektif (hanya jatuh pada akhir pekan).'])
                ->withInput();
        }

        $memotongSaldo = $this->cutiService->apakahMemotongSaldo($jenisCuti, $subCuti);
        $statusAwal = $validated['submit_action'] ?? PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD;

        try {
            $pengajuan = DB::transaction(function () use ($user, $validated, $mulai, $selesai, $totalHari, $memotongSaldo, $statusAwal): PengajuanCuti {
                /** @var User $lockedUser */
                $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

                // Cek kecukupan kuota jika jenis cuti memotong saldo
                if ($memotongSaldo) {
                    $pendingHari = (int) PengajuanCuti::with(['jenisCuti', 'subCuti'])
                        ->where('user_id', $lockedUser->id)
                        ->whereIn('status', [
                            PengajuanCuti::STATUS_DRAFT,
                            PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD,
                            PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD,
                        ])
                        ->lockForUpdate()
                        ->get()
                        ->filter(fn (PengajuanCuti $p) => $p->apakahMemotongSaldo())
                        ->sum('total_hari');

                    $sisaEfektif = $lockedUser->total_sisa_cuti - $pendingHari;

                    if ($sisaEfektif < $totalHari) {
                        throw new \DomainException(
                            "Sisa kuota cuti efektif Anda tidak mencukupi (Sisa efektif: {$sisaEfektif} hari, pengajuan: {$totalHari} hari)."
                        );
                    }
                }

                // Cek bentrok tanggal dengan pengajuan aktif/disetujui
                $bentrok = PengajuanCuti::where('user_id', $lockedUser->id)
                    ->whereIn('status', [
                        PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD,
                        PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD,
                        PengajuanCuti::STATUS_APPROVED,
                    ])
                    ->where(function ($q) use ($mulai, $selesai): void {
                        $q->whereDate('tanggal_mulai', '<=', $selesai->toDateString())
                            ->whereDate('tanggal_selesai', '>=', $mulai->toDateString());
                    })
                    ->lockForUpdate()
                    ->exists();

                if ($bentrok) {
                    throw new \DomainException('Terdapat pengajuan cuti lain yang masih aktif atau sudah disetujui pada rentang tanggal tersebut.');
                }

                return PengajuanCuti::create([
                    'nomor_pengajuan' => PengajuanCuti::generateNomorPengajuan(),
                    'user_id' => $lockedUser->id,
                    'jenis_cuti_id' => $validated['jenis_cuti_id'],
                    'sub_cuti_id' => $validated['sub_cuti_id'] ?? null,
                    'tanggal_mulai' => $mulai->toDateString(),
                    'tanggal_selesai' => $selesai->toDateString(),
                    'total_hari' => $totalHari,
                    'tunjangan_cuti' => array_key_exists('tunjangan_cuti', $validated) ? (bool) $validated['tunjangan_cuti'] : null,
                    'alasan_cuti' => $validated['alasan_cuti'],
                    'approver_level_1_id' => $validated['approver_level_1_id'] ?? $lockedUser->atasan_langsung_id,
                    'approver_level_2_id' => $validated['approver_level_2_id'] ?? $lockedUser->atasan_dua_id,
                    'status' => $statusAwal,
                ]);
            });
        } catch (\DomainException $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('cuti.show', $pengajuan)
            ->with('success', 'Pengajuan cuti berhasil disimpan! Silakan cetak formulir untuk meminta tanda tangan atasan, lalu unggah hasil scan dan ajukan ke HRD.');
    }

    public function show(PengajuanCuti $pengajuan): View
    {
        $this->authorizeView($pengajuan);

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

        return view('cuti.show', compact('pengajuan', 'ringkasanSaldo'));
    }

    public function cetak(Request $request, PengajuanCuti $pengajuan): View|Response
    {
        $this->authorizeView($pengajuan);

        if ($request->boolean('pdf')) {
            return $this->pdf($pengajuan);
        }

        $viewData = $this->preparePrintViewData($pengajuan, isPdf: false);

        return view('cuti.cuticetak', $viewData);
    }

    public function pdf(PengajuanCuti $pengajuan): Response
    {
        $this->authorizeView($pengajuan);

        $viewData = $this->preparePrintViewData($pengajuan, isPdf: true);

        $pdf = Pdf::loadView('cuti.cuticetak', $viewData)->setPaper('a4', 'portrait');
        $safeFilename = 'Formulir-Cuti-' . preg_replace('/[^A-Za-z0-9\-_]/', '_', $pengajuan->nomor_pengajuan) . '.pdf';

        return $pdf->stream($safeFilename);
    }

    public function uploadScanAndSubmit(UploadScanCutiRequest $request, PengajuanCuti $pengajuan): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ((int) $pengajuan->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengunggah dokumen pada pengajuan ini.');
        }

        $file = $request->file('scan_dokumen');
        $storedPath = $file->store('scan_cuti', 'public');
        $originalName = $file->getClientOriginalName();

        try {
            DB::transaction(function () use ($pengajuan, $storedPath, $originalName): void {
                /** @var PengajuanCuti $lockedPengajuan */
                $lockedPengajuan = PengajuanCuti::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();

                if (! $lockedPengajuan->canUploadScan()) {
                    throw new \DomainException('Pengajuan cuti ini sudah diajukan ke HRD atau sudah selesai diproses.');
                }

                $oldPath = $lockedPengajuan->scan_dokumen_path;

                $lockedPengajuan->update([
                    'scan_dokumen_path' => $storedPath,
                    'scan_dokumen_original_name' => $originalName,
                    'scan_uploaded_at' => now(),
                    'submitted_to_hrd_at' => now(),
                    'status' => PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD,
                    'catatan_penolakan' => null,
                ]);

                if ($oldPath && $oldPath !== $storedPath && Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            });
        } catch (\DomainException $e) {
            Storage::disk('public')->delete($storedPath);

            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($storedPath);
            throw $e;
        }

        return redirect()
            ->route('cuti.show', $pengajuan)
            ->with('success', 'Dokumen scan bertanda tangan atasan berhasil diunggah dan diajukan ke Staff HRD untuk verifikasi.');
    }

    public function downloadScan(Request $request, PengajuanCuti $pengajuan): BinaryFileResponse
    {
        $this->authorizeView($pengajuan);

        if (empty($pengajuan->scan_dokumen_path) || ! Storage::disk('public')->exists($pengajuan->scan_dokumen_path)) {
            abort(404, 'File scan formulir cuti tidak ditemukan.');
        }

        $absolutePath = Storage::disk('public')->path($pengajuan->scan_dokumen_path);
        $downloadName = $pengajuan->scan_dokumen_original_name ?: basename($pengajuan->scan_dokumen_path);

        if ($request->boolean('download')) {
            return response()->download($absolutePath, $downloadName);
        }

        return response()->file($absolutePath);
    }

    public function subCuti(JenisCuti $jenisCuti): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $subs = $jenisCuti->subCutis()
            ->orderBy('id')
            ->get()
            ->filter(fn (SubCuti $sub) => $sub->isAllowedForUser($user))
            ->values()
            ->map(fn (SubCuti $sub) => [
                'id' => $sub->id,
                'nama_sub_cuti' => $sub->nama_sub_cuti,
                'durasi_default' => $sub->durasi_default,
                'memotong_saldo' => $sub->memotong_saldo ?? $jenisCuti->memotong_saldo,
                'butuh_surat_dokter' => $sub->butuh_surat_dokter,
                'keterangan_opsional' => $sub->keterangan_opsional,
            ]);

        return response()->json($subs);
    }

    public function destroy(PengajuanCuti $pengajuan): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ((int) $pengajuan->user_id !== (int) $user->id) {
            abort(403);
        }

        if (! $pengajuan->canUploadScan()) {
            return back()->with('error', 'Pengajuan yang sudah dikirim ke HRD atau sudah diproses tidak dapat dihapus.');
        }

        if ($pengajuan->scan_dokumen_path && Storage::disk('public')->exists($pengajuan->scan_dokumen_path)) {
            Storage::disk('public')->delete($pengajuan->scan_dokumen_path);
        }

        $pengajuan->delete();

        return redirect()->route('cuti.index')->with('success', 'Pengajuan cuti berhasil dibatalkan dan dihapus.');
    }

    private function authorizeView(PengajuanCuti $pengajuan): void
    {
        /** @var User $user */
        $user = Auth::user();

        $isOwner = (int) $pengajuan->user_id === (int) $user->id;
        $isAssignedApprover = (int) $pengajuan->approver_level_1_id === (int) $user->id
            || (int) $pengajuan->approver_level_2_id === (int) $user->id
            || (int) $pengajuan->user?->atasan_langsung_id === (int) $user->id
            || (int) $pengajuan->user?->atasan_dua_id === (int) $user->id;
        $isHrd = $user->isHrd();

        if (! $isOwner && ! $isAssignedApprover && ! $isHrd) {
            abort(403, 'Anda tidak memiliki wewenang untuk mengakses pengajuan cuti ini.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function preparePrintViewData(PengajuanCuti $pengajuan, bool $isPdf): array
    {
        $pengajuan->loadMissing([
            'user.role',
            'user.station',
            'user.atasanLangsung.role',
            'user.atasanDua.role',
            'jenisCuti',
            'subCuti',
            'approverLevel1.role',
            'approverLevel2.role',
            'hrdValidator.role',
        ]);

        $approverLevel1 = $pengajuan->approverLevel1 ?? $pengajuan->user?->atasanLangsung;
        $approverLevel2 = $pengajuan->approverLevel2 ?? $pengajuan->user?->atasanDua ?? $approverLevel1;
        $ringkasanSaldo = $this->cutiService->hitungRingkasanSaldo($pengajuan);

        return [
            'pengajuan' => $pengajuan,
            'approverLevel1' => $approverLevel1,
            'approverLevel2' => $approverLevel2,
            'ringkasanSaldo' => $ringkasanSaldo,
            'isPdf' => $isPdf,
        ];
    }
}
