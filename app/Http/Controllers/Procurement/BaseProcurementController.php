<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\UploadScanProcurementRequest;
use App\Models\Procurement;
use App\Models\User;
use App\Services\ProcurementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

abstract class BaseProcurementController extends Controller
{
    public function __construct(protected ProcurementService $procurementService) {}

    protected function authorizeOwner(Procurement $item, string $message = 'Anda tidak memiliki hak akses pada pengajuan ini.'): User
    {
        /** @var User $user */
        $user = Auth::user();

        if ((int) $item->user_id !== (int) $user->id) {
            abort(403, $message);
        }

        return $user;
    }

    protected function authorizeView(Procurement $item): User
    {
        /** @var User $user */
        $user = Auth::user();

        $isOwner = (int) $item->user_id === (int) $user->id;
        $canReview = $item->isCar
            ? $user->canAccessCarReview()
            : $user->canReviewMpr();

        if (! $isOwner && ! $canReview) {
            abort(403, 'Anda tidak memiliki wewenang untuk mengakses dokumen pengajuan ini.');
        }

        return $user;
    }

    protected function handleUploadScan(
        UploadScanProcurementRequest $request,
        Procurement $item,
        string $showRouteName
    ): RedirectResponse {
        $user = $this->authorizeOwner($item, 'Anda tidak berhak mengunggah scan untuk pengajuan ini.');

        try {
            $this->procurementService->uploadScanAndSubmit(
                $item,
                $request->file('scan_dokumen'),
                $user
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $targetLabel = $item->isCar ? 'Antrean Validasi Tahap 1' : 'Procurement';

        return redirect()
            ->route($showRouteName, $item)
            ->with('success', "Scan {$item->tipe} yang telah disetujui pimpinan berhasil diunggah dan diajukan ke {$targetLabel}.");
    }

    protected function serveStoredFile(
        Request $request,
        ?string $relativePath,
        ?string $downloadName,
        string $notFoundMessage
    ): BinaryFileResponse {
        if (empty($relativePath) || ! Storage::disk('public')->exists($relativePath)) {
            abort(404, $notFoundMessage);
        }

        $absolutePath = Storage::disk('public')->path($relativePath);
        $resolvedName = $downloadName ?: basename($relativePath);

        if ($request->boolean('download')) {
            return response()->download($absolutePath, $resolvedName);
        }

        return response()->file($absolutePath);
    }

    /**
     * @param  array<int, string|null>  $extraPaths
     */
    protected function handleDestroy(
        Procurement $item,
        string $indexRouteName,
        array $extraPaths = []
    ): RedirectResponse {
        $this->authorizeOwner($item);

        if (! $item->canEdit()) {
            return back()->with('error', "Pengajuan {$item->tipe} yang sudah dikirim ke HRD atau selesai diproses tidak dapat dihapus.");
        }

        $pathsToDelete = array_filter([
            $item->scan_dokumen_path,
            $item->dokumen_pendukung_path,
            ...$extraPaths,
        ]);

        foreach ($pathsToDelete as $path) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        $item->delete();

        return redirect()
            ->route($indexRouteName)
            ->with('success', "Pengajuan {$item->tipe} berhasil dibatalkan dan dihapus.");
    }

    protected function resolveUpdateStatus(Procurement $item, ?string $submittedAction): string
    {
        // Pertahankan status rejected agar riwayat penolakan & tombol Upload Ulang tetap terlihat sampai scan revisi diunggah
        if ($item->status === Procurement::STATUS_REJECTED) {
            return Procurement::STATUS_REJECTED;
        }

        return ! empty($submittedAction) ? $submittedAction : $item->status;
    }

    protected function deleteStoredFileIfExists(?string $relativePath): void
    {
        if (! empty($relativePath) && Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }
    }

    /**
     * @return array{total: int, menunggu_upload: int, menunggu_hrd: int, approved: int}
     */
    protected function buildUserSummary(string $tipe, int $userId): array
    {
        $base = Procurement::withoutGlobalScopes()
            ->where('tipe', $tipe)
            ->where('user_id', $userId);

        $pendingStatuses = $tipe === Procurement::TYPE_CAR
            ? [Procurement::STATUS_MENUNGGU_APPROVAL_HRD, Procurement::STATUS_MENUNGGU_PENCAIRAN_FINANCE]
            : [Procurement::STATUS_MENUNGGU_APPROVAL_PROCUREMENT, Procurement::STATUS_MENUNGGU_APPROVAL_HRD, Procurement::STATUS_DIPROSES_PROCUREMENT];

        $approvedStatuses = $tipe === Procurement::TYPE_CAR
            ? [Procurement::STATUS_DICAIRKAN, Procurement::STATUS_APPROVED]
            : [Procurement::STATUS_SUDAH_PO, Procurement::STATUS_SELESAI, Procurement::STATUS_APPROVED];

        return [
            'total' => (clone $base)->count(),
            'menunggu_upload' => (clone $base)
                ->whereIn('status', [Procurement::STATUS_DRAFT, Procurement::STATUS_MENUNGGU_UPLOAD_TTD])
                ->count(),
            'menunggu_hrd' => (clone $base)
                ->whereIn('status', $pendingStatuses)
                ->count(),
            'approved' => (clone $base)
                ->whereIn('status', $approvedStatuses)
                ->count(),
        ];
    }
}
