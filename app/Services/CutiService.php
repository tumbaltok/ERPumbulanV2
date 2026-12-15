<?php

namespace App\Services;

use App\Models\JenisCuti;
use App\Models\PengajuanCuti;
use App\Models\SaldoCuti;
use App\Models\SubCuti;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class CutiService
{
    public function hitungTotalHari(Carbon $tanggalMulai, Carbon $tanggalSelesai, ?JenisCuti $jenisCuti = null): int
    {
        if ($tanggalSelesai->lt($tanggalMulai)) {
            return 0;
        }

        // Cuti Melahirkan dihitung berdasarkan hari kalender
        if ($jenisCuti && $jenisCuti->kode_cuti === JenisCuti::KODE_MELAHIRKAN) {
            return (int) $tanggalMulai->diffInDays($tanggalSelesai) + 1;
        }

        // Hari kerja efektif (Senin - Jumat)
        $totalHariKerja = 0;
        $cursor = $tanggalMulai->copy()->startOfDay();
        $end = $tanggalSelesai->copy()->startOfDay();

        while ($cursor->lte($end)) {
            if (! $cursor->isWeekend()) {
                $totalHariKerja++;
            }
            $cursor->addDay();
        }

        return $totalHariKerja;
    }

    public function apakahMemotongSaldo(?JenisCuti $jenisCuti, ?SubCuti $subCuti = null): bool
    {
        if ($subCuti && ! is_null($subCuti->memotong_saldo)) {
            return (bool) $subCuti->memotong_saldo;
        }

        return (bool) ($jenisCuti?->memotong_saldo ?? false);
    }

    /**
     * Menghitung ringkasan saldo cuti untuk bagian "(diisi oleh bagian SDM) Catatan" pada cuticetak.blade.php.
     *
     * @return array{
     *     sisa_tahun_lalu: int,
     *     sisa_tahun_berjalan: int,
     *     total_sisa_cuti: int,
     *     cuti_akan_diambil: int,
     *     outstanding: int
     * }
     */
    public function hitungRingkasanSaldo(PengajuanCuti $pengajuan): array
    {
        $pengajuan->loadMissing(['user', 'jenisCuti', 'subCuti']);

        if ($pengajuan->status === PengajuanCuti::STATUS_APPROVED
            && ! is_null($pengajuan->saldo_tahun_lalu_snapshot)
            && ! is_null($pengajuan->saldo_tahun_berjalan_snapshot)
        ) {
            $sisaLalu = (int) $pengajuan->saldo_tahun_lalu_snapshot;
            $sisaBerjalan = (int) $pengajuan->saldo_tahun_berjalan_snapshot;
            $totalSisa = $sisaLalu + $sisaBerjalan;
            $akanDiambil = (int) $pengajuan->total_hari;
            $outstanding = (int) ($pengajuan->outstanding_snapshot ?? $totalSisa);

            return [
                'sisa_tahun_lalu' => $sisaLalu,
                'sisa_tahun_berjalan' => $sisaBerjalan,
                'total_sisa_cuti' => $totalSisa,
                'cuti_akan_diambil' => $akanDiambil,
                'outstanding' => $outstanding,
            ];
        }

        $sisaLalu = (int) ($pengajuan->user?->sisa_cuti_tahun_lalu ?? 0);
        $sisaBerjalan = (int) ($pengajuan->user?->sisa_cuti_tahun_berjalan ?? 0);
        $totalSisa = $sisaLalu + $sisaBerjalan;
        $akanDiambil = (int) $pengajuan->total_hari;
        $outstanding = $pengajuan->apakahMemotongSaldo()
            ? max(0, $totalSisa - $akanDiambil)
            : $totalSisa;

        return [
            'sisa_tahun_lalu' => $sisaLalu,
            'sisa_tahun_berjalan' => $sisaBerjalan,
            'total_sisa_cuti' => $totalSisa,
            'cuti_akan_diambil' => $akanDiambil,
            'outstanding' => $outstanding,
        ];
    }

    public function approveByHrd(PengajuanCuti $pengajuan, User $hrdUser, ?string $catatanHrd = null): PengajuanCuti
    {
        return DB::transaction(function () use ($pengajuan, $hrdUser, $catatanHrd): PengajuanCuti {
            /** @var PengajuanCuti $lockedPengajuan */
            $lockedPengajuan = PengajuanCuti::with(['jenisCuti', 'subCuti'])
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPengajuan->status !== PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD) {
                throw new DomainException('Pengajuan cuti ini tidak berada dalam status menunggu approval HRD.');
            }

            if ($lockedPengajuan->is_saldo_deducted || ! is_null($lockedPengajuan->hrd_approved_at)) {
                throw new DomainException('Pengajuan cuti ini sudah pernah diproses dan disetujui sebelumnya.');
            }

            if (empty($lockedPengajuan->scan_dokumen_path)) {
                throw new DomainException('Dokumen hasil scan bertanda tangan atasan belum diunggah.');
            }

            /** @var User $applicant */
            $applicant = User::whereKey($lockedPengajuan->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $sisaLaluSebelum = (int) $applicant->sisa_cuti_tahun_lalu;
            $sisaBerjalanSebelum = (int) $applicant->sisa_cuti_tahun_berjalan;
            $totalSisaSebelum = $sisaLaluSebelum + $sisaBerjalanSebelum;
            $totalHari = (int) $lockedPengajuan->total_hari;
            $memotongSaldo = $lockedPengajuan->apakahMemotongSaldo();

            $outstanding = $totalSisaSebelum;

            if ($memotongSaldo) {
                if ($totalSisaSebelum < $totalHari) {
                    throw new DomainException(
                        "Sisa cuti {$applicant->name} ({$totalSisaSebelum} hari) tidak mencukupi untuk pengajuan {$totalHari} hari."
                    );
                }

                // Prioritaskan pemotongan sisa cuti tahun lalu terlebih dahulu, kemudian tahun berjalan
                $potongLalu = min($sisaLaluSebelum, $totalHari);
                $sisaPengurang = $totalHari - $potongLalu;
                $potongBerjalan = min($sisaBerjalanSebelum, $sisaPengurang);

                $sisaLaluSesudah = $sisaLaluSebelum - $potongLalu;
                $sisaBerjalanSesudah = $sisaBerjalanSebelum - $potongBerjalan;

                $applicant->update([
                    'sisa_cuti_tahun_lalu' => $sisaLaluSesudah,
                    'sisa_cuti_tahun_berjalan' => $sisaBerjalanSesudah,
                ]);

                $this->syncSaldoCutisTable($applicant, $potongLalu, $potongBerjalan);

                $outstanding = $sisaLaluSesudah + $sisaBerjalanSesudah;
            }

            $lockedPengajuan->update([
                'status' => PengajuanCuti::STATUS_APPROVED,
                'ttd_atasan_verified' => true,
                'hrd_validator_id' => $hrdUser->id,
                'hrd_approved_at' => now(),
                'hrd_rejected_at' => null,
                'catatan_hrd' => $catatanHrd,
                'catatan_penolakan' => null,
                'is_saldo_deducted' => $memotongSaldo,
                'saldo_tahun_lalu_snapshot' => $sisaLaluSebelum,
                'saldo_tahun_berjalan_snapshot' => $sisaBerjalanSebelum,
                'outstanding_snapshot' => $outstanding,
            ]);

            return $lockedPengajuan->fresh(['user.role', 'user.station', 'jenisCuti', 'subCuti', 'hrdValidator']);
        });
    }

    public function rejectByHrd(PengajuanCuti $pengajuan, User $hrdUser, string $catatanPenolakan): PengajuanCuti
    {
        return DB::transaction(function () use ($pengajuan, $hrdUser, $catatanPenolakan): PengajuanCuti {
            /** @var PengajuanCuti $lockedPengajuan */
            $lockedPengajuan = PengajuanCuti::whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPengajuan->status !== PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD) {
                throw new DomainException('Hanya pengajuan berstatus menunggu approval HRD yang dapat ditolak.');
            }

            $lockedPengajuan->update([
                'status' => PengajuanCuti::STATUS_REJECTED,
                'ttd_atasan_verified' => false,
                'hrd_validator_id' => $hrdUser->id,
                'hrd_rejected_at' => now(),
                'catatan_penolakan' => $catatanPenolakan,
            ]);

            return $lockedPengajuan->fresh(['user.role', 'user.station', 'jenisCuti', 'subCuti', 'hrdValidator']);
        });
    }

    private function syncSaldoCutisTable(User $applicant, int $potongLalu, int $potongBerjalan): void
    {
        $cutiTahunan = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->first();
        if (! $cutiTahunan) {
            return;
        }

        $tahunSekarang = (int) now()->year;

        if ($potongLalu > 0) {
            $saldoLalu = SaldoCuti::where('user_id', $applicant->id)
                ->where('jenis_cuti_id', $cutiTahunan->id)
                ->where('tahun', $tahunSekarang - 1)
                ->lockForUpdate()
                ->first();

            if ($saldoLalu) {
                $saldoLalu->update(['sisa_saldo' => max(0, (int) $saldoLalu->sisa_saldo - $potongLalu)]);
            }
        }

        if ($potongBerjalan > 0) {
            $saldoBerjalan = SaldoCuti::where('user_id', $applicant->id)
                ->where('jenis_cuti_id', $cutiTahunan->id)
                ->where('tahun', $tahunSekarang)
                ->lockForUpdate()
                ->first();

            if ($saldoBerjalan) {
                $saldoBerjalan->update(['sisa_saldo' => max(0, (int) $saldoBerjalan->sisa_saldo - $potongBerjalan)]);
            }
        }
    }
}
