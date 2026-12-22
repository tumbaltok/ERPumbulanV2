<?php

namespace App\Services;

use App\Models\ApprovalTrafficRule;
use App\Models\Procurement;
use App\Models\User;
use App\Notifications\PengajuanProcurementStatusNotification;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProcurementService
{
    /**
     * @var array<int, string>
     */
    private const ROMAN_MONTHS = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    public function __construct(protected TrafficRoutingService $trafficRoutingService) {}

    /**
     * Generate preview nomor resmi berikutnya ([No] / META / PAS / CAR|MPR / [Romawi] / [Tahun]).
     */
    public function generateNomorPreview(string $tipe): string
    {
        return $this->buildNomor($tipe, locked: false);
    }

    /**
     * Generate nomor resmi secara atomik dengan row-lock di dalam transaksi.
     */
    public function generateNomorLocked(string $tipe): string
    {
        return $this->buildNomor($tipe, locked: true);
    }

    private function buildNomor(string $tipe, bool $locked): string
    {
        $now = now();
        $year = (int) $now->year;
        $romanMonth = self::ROMAN_MONTHS[(int) $now->month] ?? 'I';
        $normalizedType = strtoupper($tipe) === Procurement::TYPE_MPR
            ? Procurement::TYPE_MPR
            : Procurement::TYPE_CAR;

        $query = Procurement::withoutGlobalScopes()
            ->where('tipe', $normalizedType)
            ->whereYear('created_at', $year);

        if ($locked) {
            $query->lockForUpdate();
        }

        $existingNumbers = $query->pluck('nomor_pengajuan');
        $maxSequence = 0;

        foreach ($existingNumbers as $nomor) {
            $parts = explode('/', (string) $nomor);
            $seq = (int) trim($parts[0] ?? '0');
            if ($seq > $maxSequence) {
                $maxSequence = $seq;
            }
        }

        $nextNumber = $maxSequence + 1;

        return "{$nextNumber} / META / PAS / {$normalizedType} / {$romanMonth} / {$year}";
    }

    public function uploadScanAndSubmit(
        Procurement $procurement,
        UploadedFile $file,
        User $actor
    ): Procurement {
        $isCar = $procurement->tipe === Procurement::TYPE_CAR;
        $storageFolder = $isCar ? 'scan_car' : 'scan_mpr';
        $storedPath = $file->store($storageFolder, 'public');
        $originalName = $file->getClientOriginalName();

        try {
            $updated = DB::transaction(function () use ($procurement, $isCar, $storedPath, $originalName): Procurement {
                /** @var Procurement $locked */
                $locked = Procurement::withoutGlobalScopes()
                    ->whereKey($procurement->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $locked->canUploadScan()) {
                    throw new DomainException('Pengajuan ini sudah dikirim atau sudah selesai diproses.');
                }

                $oldPath = $locked->scan_dokumen_path;
                $oldBuktiPath = $locked->bukti_transfer_path;

                $locked->update([
                    'scan_dokumen_path' => $storedPath,
                    'scan_dokumen_original_name' => $originalName,
                    'scan_uploaded_at' => now(),
                    'submitted_to_hrd_at' => now(),
                    'status' => $isCar
                        ? Procurement::STATUS_MENUNGGU_APPROVAL_HRD
                        : Procurement::STATUS_MENUNGGU_APPROVAL_PROCUREMENT,
                    'ttd_pimpinan_verified' => false,
                    'hrd_validator_id' => null,
                    'hrd_approved_at' => null,
                    'hrd_rejected_at' => null,
                    'catatan_hrd' => null,
                    'catatan_penolakan' => null,
                    'known_by_id' => null,
                    'known_at' => null,
                    'known_note' => null,
                    'assigned_finance_id' => null,
                    'finance_validator_id' => null,
                    'finance_disbursed_at' => null,
                    'finance_note' => null,
                    'bukti_transfer_path' => null,
                    'bukti_transfer_original_name' => null,
                    'procurement_validator_id' => null,
                    'procurement_processed_at' => null,
                    'po_number' => null,
                    'po_issued_at' => null,
                    'mpr_completed_at' => null,
                    'procurement_note' => null,
                ]);

                if ($oldPath && $oldPath !== $storedPath && Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }

                if ($oldBuktiPath && Storage::disk('public')->exists($oldBuktiPath)) {
                    Storage::disk('public')->delete($oldBuktiPath);
                }

                return $locked;
            });
        } catch (\Throwable $e) {
            if (Storage::disk('public')->exists($storedPath)) {
                Storage::disk('public')->delete($storedPath);
            }

            throw $e;
        }

        $typeCode = $updated->tipe;
        $stageCode = $isCar
            ? ApprovalTrafficRule::STAGE_CAR_VALIDATION
            : ApprovalTrafficRule::STAGE_MPR_PROCUREMENT;
        $reviewRoute = $isCar
            ? route('hrd.car.show', $updated->id)
            : route('hrd.mpr.show', $updated->id);

        $recipients = $this->trafficRoutingService->resolveRecipients($stageCode, $actor->id);
        $title = $isCar
            ? 'Pengajuan CAR Baru Masuk Antrean Validasi'
            : 'Pengajuan MPR Baru Masuk Antrean Procurement';
        $message = $isCar
            ? "{$actor->name} mengunggah berkas CAR ({$updated->nomor_pengajuan}) untuk validasi tahap 1."
            : "{$actor->name} mengunggah berkas MPR ({$updated->nomor_pengajuan}) untuk diproses Procurement.";

        foreach ($recipients as $recipient) {
            $recipient->notify(new PengajuanProcurementStatusNotification(
                $updated,
                $title,
                $message,
                $reviewRoute
            ));
        }

        return $updated;
    }

    public function approveCarStage1(
        Procurement $procurement,
        User $validator,
        ?string $catatan = null
    ): Procurement {
        $assignedFinanceId = $this->trafficRoutingService->resolveAssignedFinanceUserId();
        $cleanNote = $catatan ? trim($catatan) : null;

        $validated = DB::transaction(function () use ($procurement, $validator, $cleanNote, $assignedFinanceId): Procurement {
            /** @var Procurement $locked */
            $locked = Procurement::withoutGlobalScopes()
                ->with('user')
                ->whereKey($procurement->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isCar) {
                throw new DomainException('Aksi validasi tahap 1 hanya berlaku untuk pengajuan CAR.');
            }

            if (! $locked->canBeValidatedStage1()) {
                throw new DomainException('Pengajuan CAR tidak berada pada status menunggu validasi tahap 1.');
            }

            if (empty($locked->scan_dokumen_path)) {
                throw new DomainException('Berkas scan bertanda tangan pimpinan terkait belum diunggah.');
            }

            $locked->update([
                'status' => Procurement::STATUS_MENUNGGU_PENCAIRAN_FINANCE,
                'ttd_pimpinan_verified' => true,
                'hrd_validator_id' => $validator->id,
                'hrd_approved_at' => now(),
                'hrd_rejected_at' => null,
                'catatan_hrd' => $cleanNote,
                'catatan_penolakan' => null,
                'known_by_id' => $validator->id,
                'known_at' => now(),
                'known_note' => $cleanNote,
                'assigned_finance_id' => $assignedFinanceId,
            ]);

            return $locked->fresh(['user', 'hrdValidator', 'knownBy', 'assignedFinance', 'details']);
        });

        $financeRecipients = $this->trafficRoutingService->resolveRecipients(
            ApprovalTrafficRule::STAGE_CAR_FINANCE,
            $validator->id,
            $validated->assigned_finance_id
        );

        foreach ($financeRecipients as $financeUser) {
            $financeUser->notify(new PengajuanProcurementStatusNotification(
                $validated,
                'Antrean Pencairan Dana CAR (Sudah Diketahui)',
                "CAR {$validated->nomor_pengajuan} telah diketahui oleh {$validator->name} dan siap diproses pencairan dana oleh Finance.",
                route('hrd.car.show', $validated->id)
            ));
        }

        if ($validated->user) {
            $validated->user->notify(new PengajuanProcurementStatusNotification(
                $validated,
                'CAR Diketahui — Diteruskan ke Finance',
                "CAR {$validated->nomor_pengajuan} telah divalidasi (diketahui) oleh {$validator->name} dan kini masuk antrean pencairan Finance.",
                route('car.show', $validated->id)
            ));
        }

        return $validated;
    }

    public function disburseCarByFinance(
        Procurement $procurement,
        User $financeUser,
        ?UploadedFile $buktiTransfer = null,
        ?string $financeNote = null
    ): Procurement {
        $storedBuktiPath = null;
        $storedBuktiName = null;

        if ($buktiTransfer !== null) {
            $storedBuktiPath = $buktiTransfer->store('bukti_transfer_car', 'public');
            $storedBuktiName = $buktiTransfer->getClientOriginalName();
        }

        $cleanNote = $financeNote ? trim($financeNote) : null;

        try {
            $disbursed = DB::transaction(function () use (
                $procurement,
                $financeUser,
                $storedBuktiPath,
                $storedBuktiName,
                $cleanNote
            ): Procurement {
                /** @var Procurement $locked */
                $locked = Procurement::withoutGlobalScopes()
                    ->with('user')
                    ->whereKey($procurement->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $locked->isCar) {
                    throw new DomainException('Pencairan dana hanya berlaku untuk pengajuan CAR.');
                }

                if ($locked->status === Procurement::STATUS_DICAIRKAN) {
                    throw new DomainException('Dana CAR ini sudah dicairkan sebelumnya.');
                }

                if (! $locked->canBeDisbursedByFinance()) {
                    throw new DomainException('CAR belum melewati validasi tahap 1 atau tidak berada di antrean pencairan Finance.');
                }

                $oldBuktiPath = $locked->bukti_transfer_path;

                $locked->update([
                    'status' => Procurement::STATUS_DICAIRKAN,
                    'finance_validator_id' => $financeUser->id,
                    'finance_disbursed_at' => now(),
                    'finance_note' => $cleanNote,
                    'bukti_transfer_path' => $storedBuktiPath ?? $locked->bukti_transfer_path,
                    'bukti_transfer_original_name' => $storedBuktiName ?? $locked->bukti_transfer_original_name,
                ]);

                if ($storedBuktiPath && $oldBuktiPath && $oldBuktiPath !== $storedBuktiPath && Storage::disk('public')->exists($oldBuktiPath)) {
                    Storage::disk('public')->delete($oldBuktiPath);
                }

                return $locked->fresh(['user', 'knownBy', 'financeValidator', 'details']);
            });
        } catch (\Throwable $e) {
            if ($storedBuktiPath && Storage::disk('public')->exists($storedBuktiPath)) {
                Storage::disk('public')->delete($storedBuktiPath);
            }

            throw $e;
        }

        if ($disbursed->user) {
            $disbursed->user->notify(new PengajuanProcurementStatusNotification(
                $disbursed,
                'Dana CAR Telah Dicairkan / Dikirimkan',
                "Dana CAR {$disbursed->nomor_pengajuan} telah diproses & dikirimkan oleh {$financeUser->name} (Finance)."
                .($cleanNote ? " Catatan: {$cleanNote}" : ''),
                route('car.show', $disbursed->id)
            ));
        }

        return $disbursed;
    }

    public function updateMprStatus(
        Procurement $procurement,
        User $procurementUser,
        string $targetStatus,
        ?string $poNumber = null,
        ?string $note = null
    ): Procurement {
        $cleanPo = $poNumber ? trim($poNumber) : null;
        $cleanNote = $note ? trim($note) : null;

        $updated = DB::transaction(function () use (
            $procurement,
            $procurementUser,
            $targetStatus,
            $cleanPo,
            $cleanNote
        ): Procurement {
            /** @var Procurement $locked */
            $locked = Procurement::withoutGlobalScopes()
                ->with('user')
                ->whereKey($procurement->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isCar) {
                throw new DomainException('Pembaruan status PO hanya berlaku untuk pengajuan MPR.');
            }

            if (! $locked->canUpdateMprProgress()) {
                throw new DomainException('Pengajuan MPR ini tidak berada pada status yang dapat diperbarui oleh Procurement.');
            }

            if (empty($locked->scan_dokumen_path)) {
                throw new DomainException('Berkas scan bertanda tangan pimpinan terkait belum diunggah.');
            }

            $payload = [
                'status' => $targetStatus,
                'ttd_pimpinan_verified' => true,
                'procurement_validator_id' => $procurementUser->id,
                'procurement_processed_at' => $locked->procurement_processed_at ?? now(),
                'hrd_validator_id' => $locked->hrd_validator_id ?? $procurementUser->id,
                'hrd_approved_at' => $locked->hrd_approved_at ?? now(),
                'hrd_rejected_at' => null,
                'catatan_penolakan' => null,
                'po_number' => $cleanPo !== null && $cleanPo !== '' ? $cleanPo : $locked->po_number,
                'procurement_note' => $cleanNote !== null && $cleanNote !== '' ? $cleanNote : $locked->procurement_note,
            ];

            if ($targetStatus === Procurement::STATUS_SUDAH_PO) {
                $payload['po_issued_at'] = $locked->po_issued_at ?? now();
            }

            if ($targetStatus === Procurement::STATUS_SELESAI) {
                if (($cleanPo !== null && $cleanPo !== '') && $locked->po_issued_at === null) {
                    $payload['po_issued_at'] = now();
                }
                $payload['mpr_completed_at'] = now();
            }

            $locked->update($payload);

            return $locked->fresh(['user', 'procurementValidator', 'details']);
        });

        if ($updated->user) {
            $statusMsg = match ($updated->status) {
                Procurement::STATUS_SUDAH_PO => 'MPR Sudah di-PO'.($updated->po_number ? " ({$updated->po_number})" : ''),
                Procurement::STATUS_SELESAI => 'MPR Selesai / Barang Diterima',
                default => 'MPR Diterima & Diproses Procurement',
            };

            $updated->user->notify(new PengajuanProcurementStatusNotification(
                $updated,
                "Pembaruan Status MPR: {$statusMsg}",
                "Pengajuan MPR {$updated->nomor_pengajuan} diperbarui oleh {$procurementUser->name} menjadi status {$updated->status_label}."
                .($updated->po_number ? " No. PO: {$updated->po_number}." : ''),
                route('mpr.show', $updated->id)
            ));
        }

        return $updated;
    }

    public function approveByHrd(
        Procurement $procurement,
        User $validator,
        ?string $catatan = null
    ): Procurement {
        if ($procurement->isCar) {
            return $this->approveCarStage1($procurement, $validator, $catatan);
        }

        return $this->updateMprStatus(
            $procurement,
            $validator,
            Procurement::STATUS_DIPROSES_PROCUREMENT,
            null,
            $catatan
        );
    }

    public function rejectByHrd(
        Procurement $procurement,
        User $validator,
        string $catatanPenolakan
    ): Procurement {
        $rejected = DB::transaction(function () use ($procurement, $validator, $catatanPenolakan): Procurement {
            /** @var Procurement $locked */
            $locked = Procurement::withoutGlobalScopes()
                ->with('user')
                ->whereKey($procurement->id)
                ->lockForUpdate()
                ->firstOrFail();

            $canReject = $locked->isCar
                ? ($locked->canBeValidatedStage1() || $locked->canBeDisbursedByFinance())
                : ($locked->canBeReviewedByProcurement() || $locked->status === Procurement::STATUS_DIPROSES_PROCUREMENT);

            if (! $canReject) {
                throw new DomainException("Pengajuan {$locked->tipe} ini tidak berada pada status yang dapat ditolak.");
            }

            $locked->update([
                'status' => Procurement::STATUS_REJECTED,
                'ttd_pimpinan_verified' => false,
                'hrd_validator_id' => $validator->id,
                'hrd_rejected_at' => now(),
                'hrd_approved_at' => null,
                'known_by_id' => null,
                'known_at' => null,
                'assigned_finance_id' => null,
                'catatan_penolakan' => trim($catatanPenolakan),
            ]);

            return $locked->fresh(['user', 'hrdValidator', 'details']);
        });

        $detailRoute = $rejected->tipe === Procurement::TYPE_CAR
            ? route('car.show', $rejected->id)
            : route('mpr.show', $rejected->id);

        if ($rejected->user) {
            $rejected->user->notify(new PengajuanProcurementStatusNotification(
                $rejected,
                "Pengajuan {$rejected->tipe} Ditolak",
                "Pengajuan {$rejected->tipe} {$rejected->nomor_pengajuan} ditolak oleh {$validator->name}: {$rejected->catatan_penolakan}",
                $detailRoute
            ));
        }

        return $rejected;
    }
}
