<?php

namespace App\Services;

use App\Models\Procurement;
use App\Models\Role;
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
            $updated = DB::transaction(function () use ($procurement, $storedPath, $originalName): Procurement {
                /** @var Procurement $locked */
                $locked = Procurement::withoutGlobalScopes()
                    ->whereKey($procurement->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $locked->canUploadScan()) {
                    throw new DomainException('Pengajuan ini sudah dikirim ke HRD atau sudah selesai diproses.');
                }

                $oldPath = $locked->scan_dokumen_path;

                $locked->update([
                    'scan_dokumen_path' => $storedPath,
                    'scan_dokumen_original_name' => $originalName,
                    'scan_uploaded_at' => now(),
                    'submitted_to_hrd_at' => now(),
                    'status' => Procurement::STATUS_MENUNGGU_APPROVAL_HRD,
                    'ttd_pimpinan_verified' => false,
                    'hrd_validator_id' => null,
                    'hrd_rejected_at' => null,
                    'catatan_hrd' => null,
                    'catatan_penolakan' => null,
                ]);

                if ($oldPath && $oldPath !== $storedPath && Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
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
        $hrdRoute = $typeCode === Procurement::TYPE_CAR
            ? route('hrd.car.show', $updated->id)
            : route('hrd.mpr.show', $updated->id);

        $hrdUsers = User::where('is_active', true)
            ->where('id', '!=', $actor->id)
            ->whereHas('role', fn ($q) => $q->where('slug', Role::SLUG_HRD))
            ->get();

        foreach ($hrdUsers as $hrdUser) {
            $hrdUser->notify(new PengajuanProcurementStatusNotification(
                $updated,
                "Pengajuan {$typeCode} Baru Masuk Antrean HRD",
                "{$actor->name} mengunggah berkas {$typeCode} ({$updated->nomor_pengajuan}) bertanda tangan pimpinan terkait.",
                $hrdRoute
            ));
        }

        return $updated;
    }

    public function approveByHrd(
        Procurement $procurement,
        User $hrdUser,
        ?string $catatanHrd = null
    ): Procurement {
        $approved = DB::transaction(function () use ($procurement, $hrdUser, $catatanHrd): Procurement {
            /** @var Procurement $locked */
            $locked = Procurement::withoutGlobalScopes()
                ->with('user')
                ->whereKey($procurement->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === Procurement::STATUS_APPROVED || $locked->hrd_approved_at !== null) {
                throw new DomainException("Pengajuan {$locked->tipe} ini sudah disetujui sebelumnya.");
            }

            if (! $locked->canBeReviewedByHrd()) {
                throw new DomainException("Pengajuan {$locked->tipe} tidak berada pada status menunggu approval HRD.");
            }

            if (empty($locked->scan_dokumen_path)) {
                throw new DomainException('Berkas scan bertanda tangan pimpinan terkait belum diunggah.');
            }

            $locked->update([
                'status' => Procurement::STATUS_APPROVED,
                'ttd_pimpinan_verified' => true,
                'hrd_validator_id' => $hrdUser->id,
                'hrd_approved_at' => now(),
                'hrd_rejected_at' => null,
                'catatan_hrd' => $catatanHrd ? trim($catatanHrd) : null,
                'catatan_penolakan' => null,
            ]);

            return $locked->fresh(['user', 'hrdValidator', 'details']);
        });

        $detailRoute = $approved->tipe === Procurement::TYPE_CAR
            ? route('car.show', $approved->id)
            : route('mpr.show', $approved->id);

        if ($approved->user) {
            $approved->user->notify(new PengajuanProcurementStatusNotification(
                $approved,
                "Pengajuan {$approved->tipe} Disetujui HRD",
                "Pengajuan {$approved->tipe} {$approved->nomor_pengajuan} telah diverifikasi & disetujui oleh {$hrdUser->name}.",
                $detailRoute
            ));
        }

        return $approved;
    }

    public function rejectByHrd(
        Procurement $procurement,
        User $hrdUser,
        string $catatanPenolakan
    ): Procurement {
        $rejected = DB::transaction(function () use ($procurement, $hrdUser, $catatanPenolakan): Procurement {
            /** @var Procurement $locked */
            $locked = Procurement::withoutGlobalScopes()
                ->with('user')
                ->whereKey($procurement->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->canBeReviewedByHrd()) {
                throw new DomainException("Hanya pengajuan {$locked->tipe} berstatus menunggu approval HRD yang dapat ditolak.");
            }

            $locked->update([
                'status' => Procurement::STATUS_REJECTED,
                'ttd_pimpinan_verified' => false,
                'hrd_validator_id' => $hrdUser->id,
                'hrd_rejected_at' => now(),
                'hrd_approved_at' => null,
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
                "Pengajuan {$rejected->tipe} Ditolak HRD",
                "Pengajuan {$rejected->tipe} {$rejected->nomor_pengajuan} ditolak: {$rejected->catatan_penolakan}",
                $detailRoute
            ));
        }

        return $rejected;
    }
}
