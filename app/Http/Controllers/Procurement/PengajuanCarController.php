<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Requests\Procurement\StoreCarRequest;
use App\Http\Requests\Procurement\UploadScanProcurementRequest;
use App\Http\Requests\Security\ConfirmSecurityPinRequest;
use App\Models\PengajuanCar;
use App\Models\Procurement;
use App\Models\ProcurementDetail;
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

class PengajuanCarController extends BaseProcurementController
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        $statusFilter = $request->query('status', 'all');

        $query = PengajuanCar::with(['details', 'hrdValidator', 'knownBy', 'financeValidator'])
            ->where('user_id', $user->id)
            ->latest();

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        $daftarCar = $query->get();
        $summary = $this->buildUserSummary(Procurement::TYPE_CAR, $user->id);

        return view('car.index', compact('daftarCar', 'statusFilter', 'user', 'summary'));
    }

    public function create(): View
    {
        /** @var User $user */
        $user = Auth::user()->load(['role', 'station']);
        $nomorPreview = $this->procurementService->generateNomorPreview(Procurement::TYPE_CAR);
        $car = null;

        return view('car.create', compact('user', 'nomorPreview', 'car'));
    }

    public function store(StoreCarRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $validated = $request->validated();
        $statusAwal = $validated['submit_action'] ?? Procurement::STATUS_MENUNGGU_UPLOAD_TTD;

        $preparedItems = $this->prepareCarItems($request, $validated['items'], []);
        $newlyStoredPaths = array_column($preparedItems['newly_stored'], 'path');

        try {
            $car = DB::transaction(function () use ($user, $validated, $statusAwal, $preparedItems): PengajuanCar {
                $nomorCar = $this->procurementService->generateNomorLocked(Procurement::TYPE_CAR);

                $created = PengajuanCar::create([
                    'nomor_pengajuan' => $nomorCar,
                    'user_id' => $user->id,
                    'tanggal_pengajuan' => $validated['tanggal_pengajuan'],
                    'priority' => trim((string) $validated['priority']),
                    'receiving_account' => trim($validated['receiving_account']),
                    'alasan_pembelian' => trim($validated['alasan_pembelian']),
                    'note_explanation' => ! empty($validated['note_explanation']) ? trim($validated['note_explanation']) : null,
                    'status' => $statusAwal,
                ]);

                foreach ($preparedItems['rows'] as $row) {
                    $created->details()->create($row);
                }

                return $created;
            });
        } catch (\Throwable $e) {
            foreach ($newlyStoredPaths as $path) {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
            throw $e;
        }

        return redirect()
            ->route('car.show', $car)
            ->with('success', 'Formulir CAR berhasil disimpan! Silakan cetak formulir untuk dimintakan tanda tangan pimpinan terkait, lalu unggah hasil scan.');
    }

    public function show(PengajuanCar $car): View
    {
        $this->authorizeView($car);
        $car->load(['user.role', 'user.station', 'details', 'hrdValidator.role', 'knownBy.role', 'assignedFinance.role', 'financeValidator.role']);

        return view('car.show', compact('car'));
    }

    public function edit(PengajuanCar $car): View|RedirectResponse
    {
        $user = $this->authorizeOwner($car);
        $user->load(['role', 'station']);

        if (! $car->canEdit()) {
            return redirect()
                ->route('car.show', $car)
                ->with('error', 'Pengajuan CAR yang sudah diajukan ke HRD atau selesai diproses tidak dapat diubah.');
        }

        $car->load(['details', 'hrdValidator']);
        $nomorPreview = $car->nomor_pengajuan;

        return view('car.edit', compact('user', 'car', 'nomorPreview'));
    }

    public function update(StoreCarRequest $request, PengajuanCar $car): RedirectResponse
    {
        $this->authorizeOwner($car);

        if (! $car->canEdit()) {
            return redirect()
                ->route('car.show', $car)
                ->with('error', 'Pengajuan CAR ini sudah tidak dapat diubah.');
        }

        $car->load('details');
        $existingDetails = $car->details->keyBy('id')->all();
        $validated = $request->validated();

        $preparedItems = $this->prepareCarItems($request, $validated['items'], $existingDetails);
        $newlyStoredPaths = array_column($preparedItems['newly_stored'], 'path');
        $retainedPaths = array_values(array_filter(array_column($preparedItems['rows'], 'dokumen_nota_path')));
        $oldPaths = $car->details->pluck('dokumen_nota_path')->filter()->all();
        $wasRejected = false;
        $oldScanPath = null;

        try {
            DB::transaction(function () use ($car, $validated, $preparedItems, &$wasRejected, &$oldScanPath): void {
                /** @var PengajuanCar $lockedCar */
                $lockedCar = PengajuanCar::whereKey($car->id)->lockForUpdate()->firstOrFail();

                if (! $lockedCar->canEdit()) {
                    throw new DomainException('Pengajuan CAR ini sudah tidak dapat diubah.');
                }

                $wasRejected = $lockedCar->status === Procurement::STATUS_REJECTED;
                $oldScanPath = $wasRejected ? $lockedCar->scan_dokumen_path : null;

                $payload = [
                    'tanggal_pengajuan' => $validated['tanggal_pengajuan'],
                    'priority' => trim((string) $validated['priority']),
                    'receiving_account' => trim($validated['receiving_account']),
                    'alasan_pembelian' => trim($validated['alasan_pembelian']),
                    'note_explanation' => ! empty($validated['note_explanation']) ? trim($validated['note_explanation']) : null,
                    'status' => $this->resolveUpdateStatus($lockedCar, $validated['submit_action'] ?? null),
                ];

                if ($wasRejected) {
                    $payload = array_merge($payload, $lockedCar->scanResetAttributes());
                }

                $lockedCar->update($payload);

                $lockedCar->details()->delete();
                foreach ($preparedItems['rows'] as $row) {
                    $lockedCar->details()->create($row);
                }
            });
        } catch (DomainException $e) {
            foreach ($newlyStoredPaths as $path) {
                $this->deleteStoredFileIfExists($path);
            }

            return redirect()
                ->route('car.show', $car)
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            foreach ($newlyStoredPaths as $path) {
                $this->deleteStoredFileIfExists($path);
            }
            throw $e;
        }

        foreach ($oldPaths as $oldPath) {
            if (! in_array($oldPath, $retainedPaths, true)) {
                $this->deleteStoredFileIfExists($oldPath);
            }
        }

        if ($wasRejected) {
            $this->deleteStoredFileIfExists($oldScanPath);
        }

        $message = $wasRejected
            ? 'Revisi formulir CAR berhasil disimpan. Silakan cetak ulang formulir untuk tanda tangan pimpinan, lalu gunakan tombol Upload Ulang / Ajukan Ulang ke HRD.'
            : 'Perubahan formulir CAR berhasil disimpan.';

        return redirect()
            ->route('car.show', $car)
            ->with('success', $message);
    }

    public function cetak(PengajuanCar $car): View
    {
        $this->authorizeView($car);

        return view('car.carcetak', $this->preparePrintViewData($car, isPdf: false));
    }

    public function pdf(PengajuanCar $car): Response
    {
        $this->authorizeView($car);

        $pdf = Pdf::loadView('car.carcetak', $this->preparePrintViewData($car, isPdf: true))
            ->setPaper('a4', 'portrait');
        $safeName = 'Formulir-CAR-'.preg_replace('/[^A-Za-z0-9\-_]/', '_', $car->nomor_pengajuan).'.pdf';

        return $pdf->stream($safeName);
    }

    public function uploadScanAndSubmit(UploadScanProcurementRequest $request, PengajuanCar $car): RedirectResponse
    {
        return $this->handleUploadScan($request, $car, 'car.show');
    }

    public function downloadScan(Request $request, PengajuanCar $car): BinaryFileResponse
    {
        $this->authorizeView($car);

        return $this->serveStoredFile(
            $request,
            $car->scan_dokumen_path,
            $car->scan_dokumen_original_name,
            'File scan formulir CAR tidak ditemukan.'
        );
    }

    public function downloadBuktiTransfer(Request $request, PengajuanCar $car): BinaryFileResponse
    {
        $this->authorizeView($car);

        return $this->serveStoredFile(
            $request,
            $car->bukti_transfer_path,
            $car->bukti_transfer_original_name,
            'Berkas bukti transfer pencairan CAR tidak ditemukan.'
        );
    }

    public function downloadItemAttachment(Request $request, PengajuanCar $car, ProcurementDetail $detail): BinaryFileResponse
    {
        $this->authorizeView($car);

        if ((int) $detail->procurement_id !== (int) $car->id) {
            abort(404);
        }

        return $this->serveStoredFile(
            $request,
            $detail->dokumen_nota_path,
            $detail->dokumen_nota_original_name,
            'Lampiran item CAR tidak ditemukan.'
        );
    }

    public function destroy(ConfirmSecurityPinRequest $request, PengajuanCar $car): RedirectResponse
    {
        $car->load('details');
        $itemPaths = $car->details->pluck('dokumen_nota_path')->filter()->all();

        return $this->handleDestroy($car, 'car.index', $itemPaths);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int|string, ProcurementDetail>  $existingDetails
     * @return array{rows: array<int, array<string, mixed>>, newly_stored: array<int, array{path: string}>}
     */
    private function prepareCarItems(StoreCarRequest $request, array $items, array $existingDetails): array
    {
        $rows = [];
        $newlyStored = [];

        foreach ($items as $index => $item) {
            $qty = (int) $item['jumlah'];
            $price = round((float) $item['estimasi_harga'], 2);
            $ongkir = round((float) ($item['ongkir'] ?? 0), 2);
            $total = round(($qty * $price) + $ongkir, 2);

            $docPath = null;
            $docName = null;
            $existingId = $item['id'] ?? null;

            if ($existingId && isset($existingDetails[$existingId])) {
                $docPath = $existingDetails[$existingId]->dokumen_nota_path;
                $docName = $existingDetails[$existingId]->dokumen_nota_original_name;
            }

            if ($request->hasFile("items.{$index}.dokumen_nota")) {
                $uploaded = $request->file("items.{$index}.dokumen_nota");
                $docPath = $uploaded->store('dokumen_car', 'public');
                $docName = $uploaded->getClientOriginalName();
                $newlyStored[] = ['path' => $docPath];
            }

            $rows[] = [
                'nama_barang' => trim((string) $item['nama_barang']),
                'jumlah' => $qty,
                'satuan' => trim((string) $item['satuan']),
                'estimasi_harga' => $price,
                'ongkir' => $ongkir,
                'total_harga' => $total,
                'dokumen_nota_path' => $docPath,
                'dokumen_nota_original_name' => $docName,
            ];
        }

        return [
            'rows' => $rows,
            'newly_stored' => $newlyStored,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function preparePrintViewData(PengajuanCar $car, bool $isPdf): array
    {
        $car->loadMissing(['user.role', 'user.station', 'details', 'hrdValidator']);

        return [
            'car' => $car,
            'isPdf' => $isPdf,
        ];
    }
}
