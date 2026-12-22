<?php

namespace App\Http\Controllers\Cuti;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cuti\StorePengajuanCutiRequest;
use App\Http\Requests\Cuti\UploadScanCutiRequest;
use App\Http\Requests\Security\ConfirmSecurityPinRequest;
use App\Models\ApprovalTrafficRule;
use App\Models\JenisCuti;
use App\Models\PengajuanCuti;
use App\Models\SubCuti;
use App\Models\User;
use App\Notifications\PengajuanCutiStatusNotification;
use App\Services\CutiService;
use App\Services\HolidayService;
use App\Services\ScheduleService;
use App\Services\TrafficRoutingService;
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
    public function __construct(
        protected CutiService $cutiService,
        protected ScheduleService $scheduleService,
        protected HolidayService $holidayService,
        protected TrafficRoutingService $trafficRoutingService
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user()->load(['role', 'station']);
        $this->cutiService->ensureCurrentYearQuota($user);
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
        $user = Auth::user()->load(['role', 'station']);
        $this->cutiService->ensureCurrentYearQuota($user);

        return view('cuti.create', $this->buildFormViewData($user));
    }

    public function store(StorePengajuanCutiRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->cutiService->ensureCurrentYearQuota($user);
        $validated = $request->validated();

        $jenisCuti = JenisCuti::findOrFail($validated['jenis_cuti_id']);
        $subCuti = $this->resolveSubCuti($jenisCuti, $validated['sub_cuti_id'] ?? null);
        $subCutiId = $subCuti?->id;

        $mulai = Carbon::parse($validated['tanggal_mulai'])->startOfDay();
        $selesai = Carbon::parse($validated['tanggal_selesai'])->startOfDay();

        $totalHari = $this->cutiService->hitungTotalHari($mulai, $selesai, $jenisCuti, $user);

        if ($totalHari <= 0) {
            return back()
                ->withErrors(['tanggal_mulai' => 'Rentang tanggal yang dipilih tidak memiliki hari kerja efektif (hanya jatuh pada hari libur/off).'])
                ->withInput();
        }

        $memotongSaldo = $this->cutiService->apakahMemotongSaldo($jenisCuti, $subCuti);
        $statusAwal = $validated['submit_action'] ?? PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD;

        try {
            $pengajuan = DB::transaction(function () use ($user, $validated, $subCuti, $subCutiId, $mulai, $selesai, $totalHari, $memotongSaldo, $statusAwal): PengajuanCuti {
                /** @var User $lockedUser */
                $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $this->cutiService->applyAnnualResetIfNeeded($lockedUser, (int) now()->year);

                $this->assertQuotaAndNoOverlap($lockedUser, $subCuti, $mulai, $selesai, $totalHari, $memotongSaldo);

                return PengajuanCuti::create([
                    'nomor_pengajuan' => PengajuanCuti::generateNomorPengajuan(),
                    'user_id' => $lockedUser->id,
                    'jenis_cuti_id' => $validated['jenis_cuti_id'],
                    'sub_cuti_id' => $subCutiId,
                    'tanggal_mulai' => $mulai->toDateString(),
                    'tanggal_selesai' => $selesai->toDateString(),
                    'total_hari' => $totalHari,
                    'tunjangan_cuti' => array_key_exists('tunjangan_cuti', $validated) ? (bool) $validated['tunjangan_cuti'] : null,
                    'alasan_cuti' => $validated['alasan_cuti'],
                    'no_telp' => trim((string) $validated['no_telp']),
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

    public function edit(PengajuanCuti $pengajuan): View|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user()->load(['role', 'station']);

        if ((int) $pengajuan->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah pengajuan ini.');
        }

        if (! $pengajuan->canEdit()) {
            return redirect()
                ->route('cuti.show', $pengajuan)
                ->with('error', 'Pengajuan yang sudah dikirim ke HRD atau selesai diproses tidak dapat diubah.');
        }

        $pengajuan->loadMissing('hrdValidator');

        return view('cuti.edit', array_merge(
            $this->buildFormViewData($user, $pengajuan->id),
            ['pengajuan' => $pengajuan]
        ));
    }

    public function update(StorePengajuanCutiRequest $request, PengajuanCuti $pengajuan): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ((int) $pengajuan->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah pengajuan ini.');
        }

        if (! $pengajuan->canEdit()) {
            return redirect()
                ->route('cuti.show', $pengajuan)
                ->with('error', 'Pengajuan ini sudah tidak dapat diubah.');
        }

        $validated = $request->validated();
        $jenisCuti = JenisCuti::findOrFail($validated['jenis_cuti_id']);
        $subCuti = $this->resolveSubCuti($jenisCuti, $validated['sub_cuti_id'] ?? null);
        $subCutiId = $subCuti?->id;

        $mulai = Carbon::parse($validated['tanggal_mulai'])->startOfDay();
        $selesai = Carbon::parse($validated['tanggal_selesai'])->startOfDay();

        $totalHari = $this->cutiService->hitungTotalHari($mulai, $selesai, $jenisCuti, $user);

        if ($totalHari <= 0) {
            return back()
                ->withErrors(['tanggal_mulai' => 'Rentang tanggal yang dipilih tidak memiliki hari kerja efektif (hanya jatuh pada hari libur/off).'])
                ->withInput();
        }

        $memotongSaldo = $this->cutiService->apakahMemotongSaldo($jenisCuti, $subCuti);
        $wasRejected = false;
        $oldScanPath = null;

        try {
            DB::transaction(function () use ($user, $pengajuan, $validated, $subCuti, $subCutiId, $mulai, $selesai, $totalHari, $memotongSaldo, &$wasRejected, &$oldScanPath): void {
                /** @var User $lockedUser */
                $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $this->cutiService->applyAnnualResetIfNeeded($lockedUser, (int) now()->year);

                /** @var PengajuanCuti $lockedPengajuan */
                $lockedPengajuan = PengajuanCuti::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();

                if (! $lockedPengajuan->canEdit()) {
                    throw new \DomainException('Pengajuan ini sudah tidak berada pada status yang dapat diubah.');
                }

                $this->assertQuotaAndNoOverlap($lockedUser, $subCuti, $mulai, $selesai, $totalHari, $memotongSaldo, $lockedPengajuan->id);

                $wasRejected = $lockedPengajuan->status === PengajuanCuti::STATUS_REJECTED;
                $oldScanPath = $wasRejected ? $lockedPengajuan->scan_dokumen_path : null;

                $payload = [
                    'jenis_cuti_id' => $validated['jenis_cuti_id'],
                    'sub_cuti_id' => $subCutiId,
                    'tanggal_mulai' => $mulai->toDateString(),
                    'tanggal_selesai' => $selesai->toDateString(),
                    'total_hari' => $totalHari,
                    'alasan_cuti' => $validated['alasan_cuti'],
                    'no_telp' => trim((string) $validated['no_telp']),
                    'status' => $wasRejected
                        ? PengajuanCuti::STATUS_REJECTED
                        : ($validated['submit_action'] ?? PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD),
                ];

                if ($wasRejected) {
                    $payload = array_merge($payload, $lockedPengajuan->scanResetAttributes());
                }

                $lockedPengajuan->update($payload);
            });
        } catch (\DomainException $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }

        if ($wasRejected && $oldScanPath && Storage::disk('public')->exists($oldScanPath)) {
            Storage::disk('public')->delete($oldScanPath);
        }

        $message = $wasRejected
            ? 'Revisi pengajuan cuti berhasil disimpan. Silakan cetak ulang formulir untuk tanda tangan atasan, lalu gunakan tombol Upload Ulang / Ajukan Ulang ke HRD.'
            : 'Perubahan pengajuan cuti berhasil disimpan. Silakan cetak ulang formulir jika ada perubahan tanggal.';

        return redirect()
            ->route('cuti.show', $pengajuan)
            ->with('success', $message);
    }

    public function show(PengajuanCuti $pengajuan): View
    {
        $this->authorizeView($pengajuan);

        $pengajuan->load([
            'user.role',
            'user.station',
            'jenisCuti',
            'subCuti',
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
        $safeFilename = 'Formulir-Cuti-'.preg_replace('/[^A-Za-z0-9\-_]/', '_', $pengajuan->nomor_pengajuan).'.pdf';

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
                    'hrd_validator_id' => null,
                    'hrd_rejected_at' => null,
                    'catatan_hrd' => null,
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

        $pengajuan->refresh()->loadMissing(['user', 'jenisCuti']);
        $reviewers = $this->trafficRoutingService->resolveRecipients(
            ApprovalTrafficRule::STAGE_CUTI_APPROVAL,
            $user->id
        );

        foreach ($reviewers as $reviewer) {
            $reviewer->notify(new PengajuanCutiStatusNotification(
                $pengajuan,
                'Pengajuan Cuti Baru Masuk ke Antrean Review',
                "{$user->name} mengajukan {$pengajuan->jenisCuti?->name_cuti} ({$pengajuan->total_hari} hari) beserta scan form bertanda tangan atasan.",
                route('hrd.cuti.show', $pengajuan)
            ));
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
                'is_haid' => $sub->isHaid(),
            ]);

        return response()->json($subs);
    }

    public function destroy(ConfirmSecurityPinRequest $request, PengajuanCuti $pengajuan): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ((int) $pengajuan->user_id !== (int) $user->id) {
            abort(403);
        }

        if (! $pengajuan->canEdit()) {
            return back()->with('error', 'Pengajuan yang sudah dikirim ke HRD atau sudah selesai diproses tidak dapat dihapus.');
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
        $canReviewCuti = $user->canReviewCuti();

        if (! $isOwner && ! $canReviewCuti) {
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
            'jenisCuti',
            'subCuti',
            'hrdValidator.role',
        ]);

        $ringkasanSaldo = $this->cutiService->hitungRingkasanSaldo($pengajuan);

        return [
            'pengajuan' => $pengajuan,
            'ringkasanSaldo' => $ringkasanSaldo,
            'isPdf' => $isPdf,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFormViewData(User $user, ?int $excludePengajuanId = null): array
    {
        $jenisCutis = JenisCuti::with(['subCutis' => fn ($q) => $q->orderBy('id')])
            ->orderBy('id')
            ->get()
            ->filter(fn (JenisCuti $j) => $j->isAllowedForUser($user))
            ->map(function (JenisCuti $j) use ($user): JenisCuti {
                $supportsSubCuti = in_array($j->kode_cuti, [JenisCuti::KODE_IJIN, JenisCuti::KODE_MELAHIRKAN], true);
                $filteredSubs = $supportsSubCuti
                    ? $j->subCutis->filter(fn (SubCuti $s) => $s->isAllowedForUser($user))->values()
                    : collect();
                $j->setRelation('subCutis', $filteredSubs);

                return $j;
            })
            ->values();

        $pendingPotongSaldo = (int) PengajuanCuti::with(['jenisCuti', 'subCuti'])
            ->where('user_id', $user->id)
            ->when($excludePengajuanId, fn ($q) => $q->where('id', '!=', $excludePengajuanId))
            ->whereIn('status', [
                PengajuanCuti::STATUS_DRAFT,
                PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD,
                PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD,
            ])
            ->get()
            ->filter(fn (PengajuanCuti $item) => $item->apakahMemotongSaldo())
            ->sum('total_hari');

        $currentYear = now()->year;
        $holidays = array_replace(
            $this->holidayService->getNationalHolidays($currentYear - 1),
            $this->holidayService->getNationalHolidays($currentYear),
            $this->holidayService->getNationalHolidays($currentYear + 1)
        );

        $rosterOffDates = $this->scheduleService->getRosterOffDates(
            $user,
            now()->subMonths(2)->startOfDay(),
            now()->addYear()->endOfDay()
        );

        $workingStatus = $this->scheduleService->getWorkingStatusText($user);
        $todaySchedule = $this->scheduleService->getTodaySchedule($user);
        $carryOverMaxMonth = $this->cutiService->getCarryOverMaxMonth();
        $carryOverMaxMonthName = $this->cutiService->getMonthNameIndonesian($carryOverMaxMonth);
        $carryOverActive = $this->cutiService->isCarryOverPeriodActive();
        $haidMonthlyUsage = $this->cutiService->getHaidMonthlyUsageMap($user, $excludePengajuanId);
        $haidMonthlyQuota = CutiService::HAID_MONTHLY_QUOTA;

        return compact(
            'user',
            'jenisCutis',
            'pendingPotongSaldo',
            'holidays',
            'rosterOffDates',
            'workingStatus',
            'todaySchedule',
            'carryOverMaxMonth',
            'carryOverMaxMonthName',
            'carryOverActive',
            'haidMonthlyUsage',
            'haidMonthlyQuota'
        );
    }

    private function resolveSubCuti(JenisCuti $jenisCuti, mixed $subCutiId): ?SubCuti
    {
        $supportsSubCuti = in_array($jenisCuti->kode_cuti, [JenisCuti::KODE_IJIN, JenisCuti::KODE_MELAHIRKAN], true);
        $resolvedId = $supportsSubCuti ? ($subCutiId ? (int) $subCutiId : null) : null;

        return $resolvedId ? SubCuti::find($resolvedId) : null;
    }

    private function assertQuotaAndNoOverlap(
        User $lockedUser,
        ?SubCuti $subCuti,
        Carbon $mulai,
        Carbon $selesai,
        int $totalHari,
        bool $memotongSaldo,
        ?int $excludePengajuanId = null
    ): void {
        $this->cutiService->assertHaidMonthlyQuota(
            $lockedUser,
            $subCuti,
            $mulai,
            $selesai,
            $totalHari,
            $excludePengajuanId,
            lockForUpdate: true
        );

        if ($memotongSaldo) {
            $pendingHari = (int) PengajuanCuti::with(['jenisCuti', 'subCuti'])
                ->where('user_id', $lockedUser->id)
                ->when($excludePengajuanId, fn ($q) => $q->where('id', '!=', $excludePengajuanId))
                ->whereIn('status', [
                    PengajuanCuti::STATUS_DRAFT,
                    PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD,
                    PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD,
                ])
                ->lockForUpdate()
                ->get()
                ->filter(fn (PengajuanCuti $p) => $p->apakahMemotongSaldo())
                ->sum('total_hari');

            $sisaTersediaUntukTanggal = $this->cutiService->getAvailableQuotaForDate($lockedUser, $mulai);
            $sisaEfektif = $sisaTersediaUntukTanggal - $pendingHari;

            if ($sisaEfektif < $totalHari) {
                throw new \DomainException(
                    "Sisa kuota cuti efektif Anda tidak mencukupi (Sisa efektif: {$sisaEfektif} hari, pengajuan: {$totalHari} hari)."
                );
            }
        }

        $bentrok = PengajuanCuti::where('user_id', $lockedUser->id)
            ->when($excludePengajuanId, fn ($q) => $q->where('id', '!=', $excludePengajuanId))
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
    }
}
