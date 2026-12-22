<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Requests\Procurement\StoreMprRequest;
use App\Http\Requests\Procurement\UploadScanProcurementRequest;
use App\Http\Requests\Security\ConfirmSecurityPinRequest;
use App\Models\PengajuanMpr;
use App\Models\Procurement;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PengajuanMprController extends BaseProcurementController
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        $statusFilter = $request->query('status', 'all');

        $query = PengajuanMpr::with(['details', 'hrdValidator', 'procurementValidator'])
            ->where('user_id', $user->id)
            ->latest();

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        $daftarMpr = $query->get();
        $summary = $this->buildUserSummary(Procurement::TYPE_MPR, $user->id);

        return view('mpr.index', compact('daftarMpr', 'statusFilter', 'user', 'summary'));
    }

    public function create(): View
    {
        /** @var User $user */
        $user = Auth::user()->load(['role', 'station']);
        $nomorPreview = $this->procurementService->generateNomorPreview(Procurement::TYPE_MPR);
        $defaultDepartment = $this->resolveDefaultDepartment($user);
        $mpr = null;

        return view('mpr.create', compact(
            'user',
            'mpr',
            'nomorPreview',
            'defaultDepartment'
        ));
    }

    public function store(StoreMprRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $validated = $request->validated();
        $statusAwal = $validated['submit_action'] ?? Procurement::STATUS_MENUNGGU_UPLOAD_TTD;

        $docPath = null;
        $docName = null;
        if ($request->hasFile('dokumen_pendukung')) {
            $file = $request->file('dokumen_pendukung');
            $docPath = $file->store('dokumen_mpr', 'public');
            $docName = $file->getClientOriginalName();
        }

        $rows = $this->prepareMprItems($validated['items']);

        try {
            $mpr = DB::transaction(function () use ($user, $validated, $statusAwal, $docPath, $docName, $rows): PengajuanMpr {
                $nomorMpr = $this->procurementService->generateNomorLocked(Procurement::TYPE_MPR);

                $created = PengajuanMpr::create([
                    'nomor_pengajuan' => $nomorMpr,
                    'user_id' => $user->id,
                    'tanggal_pengajuan' => $validated['tanggal_pengajuan'] ?? now()->toDateString(),
                    'priority' => $validated['priority'],
                    'department' => trim($validated['department']),
                    'delivery_point' => trim($validated['delivery_point']),
                    'latest_mpr_date' => $validated['latest_mpr_date'] ?? null,
                    'keperluan_urgensi' => trim($validated['keperluan_urgensi']),
                    'dokumen_pendukung_path' => $docPath,
                    'dokumen_pendukung_original_name' => $docName,
                    'status' => $statusAwal,
                ]);

                foreach ($rows as $row) {
                    $created->details()->create($row);
                }

                return $created;
            });
        } catch (\Throwable $e) {
            if ($docPath && Storage::disk('public')->exists($docPath)) {
                Storage::disk('public')->delete($docPath);
            }
            throw $e;
        }

        return redirect()
            ->route('mpr.show', $mpr)
            ->with('success', 'Formulir MPR berhasil disimpan! Silakan cetak formulir untuk dimintakan tanda tangan pimpinan terkait, lalu unggah hasil scan.');
    }

    public function show(PengajuanMpr $mpr): View
    {
        $this->authorizeView($mpr);
        $mpr->load(['user.role', 'user.station', 'details', 'hrdValidator.role', 'procurementValidator.role']);

        return view('mpr.show', compact('mpr'));
    }

    public function edit(PengajuanMpr $mpr): View|RedirectResponse
    {
        $user = $this->authorizeOwner($mpr);
        $user->load(['role', 'station']);

        if (! $mpr->canEdit()) {
            return redirect()
                ->route('mpr.show', $mpr)
                ->with('error', 'Pengajuan MPR yang sudah diajukan ke HRD atau selesai diproses tidak dapat diubah.');
        }

        $mpr->load(['details', 'hrdValidator']);
        $nomorPreview = $mpr->nomor_pengajuan;
        $defaultDepartment = $mpr->department ?: $this->resolveDefaultDepartment($user);

        return view('mpr.edit', compact(
            'user',
            'mpr',
            'nomorPreview',
            'defaultDepartment'
        ));
    }

    public function update(StoreMprRequest $request, PengajuanMpr $mpr): RedirectResponse
    {
        $this->authorizeOwner($mpr);

        if (! $mpr->canEdit()) {
            return redirect()
                ->route('mpr.show', $mpr)
                ->with('error', 'Pengajuan MPR ini sudah tidak dapat diubah.');
        }

        $validated = $request->validated();
        $oldDocPath = $mpr->dokumen_pendukung_path;
        $newDocPath = $oldDocPath;
        $newDocName = $mpr->dokumen_pendukung_original_name;
        $uploadedNew = false;

        if ($request->hasFile('dokumen_pendukung')) {
            $file = $request->file('dokumen_pendukung');
            $newDocPath = $file->store('dokumen_mpr', 'public');
            $newDocName = $file->getClientOriginalName();
            $uploadedNew = true;
        }

        $rows = $this->prepareMprItems($validated['items']);
        $wasRejected = false;
        $oldScanPath = null;

        try {
            DB::transaction(function () use ($mpr, $validated, $newDocPath, $newDocName, $rows, &$wasRejected, &$oldScanPath): void {
                /** @var PengajuanMpr $lockedMpr */
                $lockedMpr = PengajuanMpr::whereKey($mpr->id)->lockForUpdate()->firstOrFail();

                if (! $lockedMpr->canEdit()) {
                    throw new DomainException('Pengajuan MPR ini sudah tidak dapat diubah.');
                }

                $wasRejected = $lockedMpr->status === Procurement::STATUS_REJECTED;
                $oldScanPath = $wasRejected ? $lockedMpr->scan_dokumen_path : null;

                $payload = [
                    'tanggal_pengajuan' => $validated['tanggal_pengajuan'] ?? $lockedMpr->tanggal_pengajuan->toDateString(),
                    'priority' => $validated['priority'],
                    'department' => trim($validated['department']),
                    'delivery_point' => trim($validated['delivery_point']),
                    'latest_mpr_date' => $validated['latest_mpr_date'] ?? null,
                    'keperluan_urgensi' => trim($validated['keperluan_urgensi']),
                    'dokumen_pendukung_path' => $newDocPath,
                    'dokumen_pendukung_original_name' => $newDocName,
                    'status' => $this->resolveUpdateStatus($lockedMpr, $validated['submit_action'] ?? null),
                ];

                if ($wasRejected) {
                    $payload = array_merge($payload, $lockedMpr->scanResetAttributes());
                }

                $lockedMpr->update($payload);

                $lockedMpr->details()->delete();
                foreach ($rows as $row) {
                    $lockedMpr->details()->create($row);
                }
            });
        } catch (DomainException $e) {
            if ($uploadedNew) {
                $this->deleteStoredFileIfExists($newDocPath);
            }

            return redirect()
                ->route('mpr.show', $mpr)
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            if ($uploadedNew) {
                $this->deleteStoredFileIfExists($newDocPath);
            }
            throw $e;
        }

        if ($uploadedNew && $oldDocPath !== $newDocPath) {
            $this->deleteStoredFileIfExists($oldDocPath);
        }

        if ($wasRejected) {
            $this->deleteStoredFileIfExists($oldScanPath);
        }

        $message = $wasRejected
            ? 'Revisi formulir MPR berhasil disimpan. Silakan cetak ulang formulir untuk tanda tangan pimpinan, lalu gunakan tombol Upload Ulang / Ajukan Ulang ke HRD.'
            : 'Perubahan formulir MPR berhasil disimpan.';

        return redirect()
            ->route('mpr.show', $mpr)
            ->with('success', $message);
    }

    public function cetak(PengajuanMpr $mpr): View
    {
        $this->authorizeView($mpr);

        return view('mpr.mprcetak', $this->preparePrintViewData($mpr, isPdf: false));
    }

    public function pdf(PengajuanMpr $mpr): Response
    {
        $this->authorizeView($mpr);

        $pdf = Pdf::loadView('mpr.mprcetak', $this->preparePrintViewData($mpr, isPdf: true))
            ->setPaper('a4', 'portrait');
        $safeName = 'Formulir-MPR-'.preg_replace('/[^A-Za-z0-9\-_]/', '_', $mpr->nomor_pengajuan).'.pdf';

        return $pdf->stream($safeName);
    }

    public function uploadScanAndSubmit(UploadScanProcurementRequest $request, PengajuanMpr $mpr): RedirectResponse
    {
        return $this->handleUploadScan($request, $mpr, 'mpr.show');
    }

    public function downloadScan(Request $request, PengajuanMpr $mpr): BinaryFileResponse
    {
        $this->authorizeView($mpr);

        return $this->serveStoredFile(
            $request,
            $mpr->scan_dokumen_path,
            $mpr->scan_dokumen_original_name,
            'File scan formulir MPR tidak ditemukan.'
        );
    }

    public function downloadAttachment(Request $request, PengajuanMpr $mpr): BinaryFileResponse
    {
        $this->authorizeView($mpr);

        return $this->serveStoredFile(
            $request,
            $mpr->dokumen_pendukung_path,
            $mpr->dokumen_pendukung_original_name,
            'Dokumen pendukung MPR tidak ditemukan.'
        );
    }

    public function destroy(ConfirmSecurityPinRequest $request, PengajuanMpr $mpr): RedirectResponse
    {
        return $this->handleDestroy($mpr, 'mpr.index');
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function prepareMprItems(array $items): array
    {
        $rows = [];

        foreach ($items as $item) {
            $qty = (int) $item['jumlah'];
            $price = round((float) ($item['estimasi_harga'] ?? 0), 2);
            $rows[] = [
                'nama_barang' => trim((string) $item['nama_barang']),
                'keterangan_item' => ! empty($item['keterangan_item']) ? trim((string) $item['keterangan_item']) : null,
                'jumlah' => $qty,
                'satuan' => trim((string) $item['satuan']),
                'estimasi_harga' => $price,
                'ongkir' => 0,
                'total_harga' => round($qty * $price, 2),
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function preparePrintViewData(PengajuanMpr $mpr, bool $isPdf): array
    {
        $mpr->loadMissing(['user.role', 'user.station', 'details', 'hrdValidator']);

        $departmentName = $mpr->department ?: ($mpr->user->station->name ?? 'Operation');
        $deliveryPoint = $mpr->delivery_point ?: 'Site Umbulan';
        $latestMprDate = $mpr->latest_mpr_date?->translatedFormat('j F Y');

        return [
            'mpr' => $mpr,
            'isPdf' => $isPdf,
            'departmentName' => $departmentName,
            'deliveryPoint' => $deliveryPoint,
            'latestMprDate' => $latestMprDate,
        ];
    }

    private function resolveDefaultDepartment(User $user): string
    {
        if ($user->station && str_contains(strtolower((string) $user->station->name), 'kantor')) {
            return $user->display_job_title ?: 'Operation';
        }

        return 'Operation';
    }
}
