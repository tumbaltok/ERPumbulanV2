<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\JenisCuti;
use App\Models\PengajuanCuti;
use App\Models\SaldoCuti;
use App\Models\SubCuti;
use App\Models\User;
use App\Notifications\PengajuanCutiStatusNotification;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class CutiService
{
    public const DEFAULT_CARRY_OVER_MAX_MONTH = 6;
    public const HAID_MONTHLY_QUOTA = 2;

    public function __construct(
        protected ScheduleService $scheduleService,
        protected HolidayService $holidayService
    ) {
    }

    public function getCarryOverMaxMonth(): int
    {
        $raw = (int) AppSetting::getValue('carry_over_max_month', self::DEFAULT_CARRY_OVER_MAX_MONTH);

        return max(1, min(12, $raw ?: self::DEFAULT_CARRY_OVER_MAX_MONTH));
    }

    public function getMonthNameIndonesian(int $month): string
    {
        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return $months[$month] ?? 'Juni';
    }

    public function isCarryOverPeriodActive(?Carbon $referenceTime = null): bool
    {
        $now = $referenceTime ?? now();

        return (int) $now->month <= $this->getCarryOverMaxMonth();
    }

    public function getUsableLastYearQuotaForDate(User $user, ?Carbon $leaveStartDate = null, ?Carbon $referenceTime = null): int
    {
        $now = ($referenceTime ?? now())->copy();
        $maxMonth = $this->getCarryOverMaxMonth();
        $sisaLalu = max(0, (int) $user->sisa_cuti_tahun_lalu);

        if ($sisaLalu <= 0 || (int) $now->month > $maxMonth) {
            return 0;
        }

        if ($leaveStartDate !== null) {
            if ((int) $leaveStartDate->year !== (int) $now->year || (int) $leaveStartDate->month > $maxMonth) {
                return 0;
            }
        }

        return $sisaLalu;
    }

    public function getAvailableQuotaForDate(User $user, ?Carbon $leaveStartDate = null, ?Carbon $referenceTime = null): int
    {
        $usableLalu = $this->getUsableLastYearQuotaForDate($user, $leaveStartDate, $referenceTime);
        $sisaBerjalan = max(0, (int) $user->sisa_cuti_tahun_berjalan);

        return $usableLalu + $sisaBerjalan;
    }

    public function hitungTotalHari(
        Carbon $tanggalMulai,
        Carbon $tanggalSelesai,
        ?JenisCuti $jenisCuti = null,
        ?User $user = null
    ): int {
        if ($tanggalSelesai->lt($tanggalMulai)) {
            return 0;
        }

        // Cuti Melahirkan dihitung berdasarkan hari kalender penuh
        if ($jenisCuti && $jenisCuti->kode_cuti === JenisCuti::KODE_MELAHIRKAN) {
            return (int) $tanggalMulai->diffInDays($tanggalSelesai) + 1;
        }

        $totalHariKerja = 0;
        $cursor = $tanggalMulai->copy()->startOfDay();
        $end = $tanggalSelesai->copy()->startOfDay();

        $holidaysByYear = [];
        for ($yr = $cursor->year; $yr <= $end->year; $yr++) {
            $holidaysByYear[$yr] = $this->holidayService->getNationalHolidays($yr);
        }

        while ($cursor->lte($end)) {
            $dateString = $cursor->format('Y-m-d');

            if ($user && $user->isRoster()) {
                $sched = $this->scheduleService->getTodaySchedule($user, $dateString);
                if (! $sched['is_day_off'] && ($sched['shift_type'] ?? '') !== 'libur') {
                    $totalHariKerja++;
                }
            } else {
                $isNationalHoliday = isset($holidaysByYear[$cursor->year][$dateString]);
                if (! $cursor->isWeekend() && ! $isNationalHoliday) {
                    $totalHariKerja++;
                }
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

    public function isHaidLeave(?SubCuti $subCuti): bool
    {
        return $subCuti !== null && $subCuti->isHaid();
    }

    public function getHaidUsageByMonth(
        User $user,
        int $year,
        int $month,
        ?int $excludePengajuanId = null,
        bool $lockForUpdate = false
    ): int {
        $query = PengajuanCuti::where('user_id', $user->id)
            ->whereHas('subCuti', fn ($q) => $q->whereRaw('LOWER(nama_sub_cuti) LIKE ?', ['%haid%']))
            ->when($excludePengajuanId, fn ($q) => $q->where('id', '!=', $excludePengajuanId))
            ->whereIn('status', [
                PengajuanCuti::STATUS_DRAFT,
                PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD,
                PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD,
                PengajuanCuti::STATUS_APPROVED,
            ])
            ->whereYear('tanggal_mulai', $year)
            ->whereMonth('tanggal_mulai', $month);

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return (int) $query->sum('total_hari');
    }

    /**
     * @return array<string, int>
     */
    public function getHaidMonthlyUsageMap(User $user, ?int $excludePengajuanId = null): array
    {
        if (! $user->isPerempuan()) {
            return [];
        }

        $rows = PengajuanCuti::where('user_id', $user->id)
            ->whereHas('subCuti', fn ($q) => $q->whereRaw('LOWER(nama_sub_cuti) LIKE ?', ['%haid%']))
            ->when($excludePengajuanId, fn ($q) => $q->where('id', '!=', $excludePengajuanId))
            ->whereIn('status', [
                PengajuanCuti::STATUS_DRAFT,
                PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD,
                PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD,
                PengajuanCuti::STATUS_APPROVED,
            ])
            ->get(['tanggal_mulai', 'total_hari']);

        $usage = [];
        foreach ($rows as $row) {
            $key = $row->tanggal_mulai->format('Y-m');
            $usage[$key] = ($usage[$key] ?? 0) + (int) $row->total_hari;
        }

        return $usage;
    }

    public function assertHaidMonthlyQuota(
        User $user,
        ?SubCuti $subCuti,
        Carbon $mulai,
        Carbon $selesai,
        int $totalHari,
        ?int $excludePengajuanId = null,
        bool $lockForUpdate = true
    ): void {
        if (! $this->isHaidLeave($subCuti)) {
            return;
        }

        if (! $user->isPerempuan()) {
            throw new DomainException('Cuti Haid hanya diperuntukkan bagi karyawati perempuan.');
        }

        if ((int) $mulai->year !== (int) $selesai->year || (int) $mulai->month !== (int) $selesai->month) {
            throw new DomainException(
                'Pengajuan Cuti Haid tidak boleh melintasi pergantian bulan kalender. Silakan ajukan terpisah untuk masing-masing bulan.'
            );
        }

        $year = (int) $mulai->year;
        $month = (int) $mulai->month;
        $usedInMonth = $this->getHaidUsageByMonth($user, $year, $month, $excludePengajuanId, $lockForUpdate);

        if (($usedInMonth + $totalHari) > self::HAID_MONTHLY_QUOTA) {
            $sisaBulan = max(0, self::HAID_MONTHLY_QUOTA - $usedInMonth);
            $monthName = $this->getMonthNameIndonesian($month);

            throw new DomainException(
                "Batas jatah Cuti Haid maksimal " . self::HAID_MONTHLY_QUOTA . " hari per bulan. "
                . "Sisa jatah bulan {$monthName} {$year}: {$sisaBulan} hari (pengajuan: {$totalHari} hari)."
            );
        }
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

        if ($pengajuan->user) {
            $this->ensureCurrentYearQuota($pengajuan->user);
        }

        $sisaLalu = $pengajuan->user
            ? $this->getUsableLastYearQuotaForDate($pengajuan->user, $pengajuan->tanggal_mulai)
            : 0;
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

    /**
     * Sinkronisasi pergantian tahun & masa berlaku sisa cuti tahun lalu:
     * - Sisa tahun sebelumnya di-carry-over ke `sisa_cuti_tahun_lalu` pada awal tahun baru (kuota tahun berjalan reset ke 12).
     * - Jika sudah melewati batas bulan (default Juni -> mulai Juli), sisa cuti tahun lalu otomatis hangus menjadi 0.
     */
    public function ensureCurrentYearQuota(User $user, ?int $targetYear = null): User
    {
        $now = now();
        $year = $targetYear ?? (int) $now->year;
        $maxMonth = $this->getCarryOverMaxMonth();

        $sameYear = (int) ($user->cuti_quota_year ?? 0) === $year;
        $expiredCarryOver = ((int) $now->month > $maxMonth) && ((int) $user->sisa_cuti_tahun_lalu > 0);

        if ($sameYear && ! $expiredCarryOver) {
            return $user;
        }

        $updated = DB::transaction(function () use ($user, $year): User {
            /** @var User $lockedUser */
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->applyAnnualResetIfNeeded($lockedUser, $year);

            return $lockedUser->fresh() ?? $lockedUser;
        });

        $user->setRawAttributes($updated->getAttributes(), true);

        return $user;
    }

    /**
     * Periksa & perbarui kuota seluruh user yang berganti tahun atau melewati batas bulan hangus.
     */
    public function resetAnnualQuotaAllUsers(?int $targetYear = null): int
    {
        $now = now();
        $year = $targetYear ?? (int) $now->year;
        $pastExpiryMonth = (int) $now->month > $this->getCarryOverMaxMonth();
        $resetCount = 0;

        $staleUserIds = User::where(function ($q) use ($year, $pastExpiryMonth): void {
            $q->whereNull('cuti_quota_year')
                ->orWhere('cuti_quota_year', '!=', $year);

            if ($pastExpiryMonth) {
                $q->orWhere('sisa_cuti_tahun_lalu', '>', 0);
            }
        })->pluck('id');

        foreach ($staleUserIds as $userId) {
            DB::transaction(function () use ($userId, $year, &$resetCount): void {
                /** @var User|null $lockedUser */
                $lockedUser = User::whereKey($userId)->lockForUpdate()->first();
                if (! $lockedUser) {
                    return;
                }

                if ($this->applyAnnualResetIfNeeded($lockedUser, $year)) {
                    $resetCount++;
                }
            });
        }

        return $resetCount;
    }

    public function applyAnnualResetIfNeeded(User $lockedUser, ?int $targetYear = null): bool
    {
        $now = now();
        $year = $targetYear ?? (int) $now->year;
        $currentMonth = (int) $now->month;
        $maxMonth = $this->getCarryOverMaxMonth();
        $quotaYear = (int) ($lockedUser->cuti_quota_year ?? 0);

        if ($quotaYear !== $year) {
            $canCarryOver = ($quotaYear === ($year - 1)) && ($currentMonth <= $maxMonth);
            $carriedOver = $canCarryOver ? max(0, (int) $lockedUser->sisa_cuti_tahun_berjalan) : 0;

            $lockedUser->update([
                'sisa_cuti_tahun_lalu' => $carriedOver,
                'kuota_cuti_tahun_berjalan' => User::DEFAULT_ANNUAL_QUOTA,
                'sisa_cuti_tahun_berjalan' => User::DEFAULT_ANNUAL_QUOTA,
                'cuti_quota_year' => $year,
            ]);

            $this->syncUserSaldoTables($lockedUser, $year);

            return true;
        }

        if ($currentMonth > $maxMonth && (int) $lockedUser->sisa_cuti_tahun_lalu > 0) {
            $lockedUser->update([
                'sisa_cuti_tahun_lalu' => 0,
            ]);

            $this->expireLastYearSaldoTable($lockedUser, $year - 1);

            return true;
        }

        return false;
    }

    public function approveByHrd(PengajuanCuti $pengajuan, User $hrdUser, ?string $catatanHrd = null): PengajuanCuti
    {
        $approved = DB::transaction(function () use ($pengajuan, $hrdUser, $catatanHrd): PengajuanCuti {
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

            $this->applyAnnualResetIfNeeded($applicant, (int) now()->year);

            $sisaLaluSebelum = (int) $applicant->sisa_cuti_tahun_lalu;
            $sisaBerjalanSebelum = (int) $applicant->sisa_cuti_tahun_berjalan;
            $usableLalu = $this->getUsableLastYearQuotaForDate($applicant, $lockedPengajuan->tanggal_mulai);
            $totalTersediaUntukTanggalIni = $usableLalu + $sisaBerjalanSebelum;
            $totalHari = (int) $lockedPengajuan->total_hari;
            $memotongSaldo = $lockedPengajuan->apakahMemotongSaldo();

            $this->assertHaidMonthlyQuota(
                $applicant,
                $lockedPengajuan->subCuti,
                $lockedPengajuan->tanggal_mulai,
                $lockedPengajuan->tanggal_selesai,
                $totalHari,
                $lockedPengajuan->id,
                lockForUpdate: true
            );

            $outstanding = $sisaLaluSebelum + $sisaBerjalanSebelum;

            if ($memotongSaldo) {
                if ($totalTersediaUntukTanggalIni < $totalHari) {
                    throw new DomainException(
                        "Sisa cuti {$applicant->name} yang berlaku ({$totalTersediaUntukTanggalIni} hari) tidak mencukupi untuk pengajuan {$totalHari} hari."
                    );
                }

                // Prioritas: potong sisa cuti tahun lalu lebih dulu selama belum kedaluwarsa
                $potongLalu = min($usableLalu, $totalHari);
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

        $approved->user?->notify(new PengajuanCutiStatusNotification(
            $approved,
            'Pengajuan Cuti Disetujui HRD',
            "Pengajuan {$approved->nomor_pengajuan} ({$approved->total_hari} hari) telah disetujui oleh {$hrdUser->name}.",
            route('cuti.show', $approved)
        ));

        return $approved;
    }

    public function rejectByHrd(PengajuanCuti $pengajuan, User $hrdUser, string $catatanPenolakan): PengajuanCuti
    {
        $rejected = DB::transaction(function () use ($pengajuan, $hrdUser, $catatanPenolakan): PengajuanCuti {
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

        $rejected->user?->notify(new PengajuanCutiStatusNotification(
            $rejected,
            'Pengajuan Cuti Ditolak HRD',
            "Pengajuan {$rejected->nomor_pengajuan} ditolak: {$catatanPenolakan}. Silakan unggah ulang scan formulir jika perlu revisi.",
            route('cuti.show', $rejected)
        ));

        return $rejected;
    }

    public function syncUserSaldoTables(User $user, ?int $targetYear = null): void
    {
        $cutiTahunan = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->first();
        if (! $cutiTahunan) {
            return;
        }

        $tahunSekarang = $targetYear ?? (int) ($user->cuti_quota_year ?: now()->year);

        SaldoCuti::updateOrCreate(
            [
                'user_id' => $user->id,
                'jenis_cuti_id' => $cutiTahunan->id,
                'tahun' => $tahunSekarang,
            ],
            [
                'kuota_awal' => (int) $user->kuota_cuti_tahun_berjalan,
                'sisa_saldo' => (int) $user->sisa_cuti_tahun_berjalan,
            ]
        );

        if ((int) $user->sisa_cuti_tahun_lalu > 0) {
            SaldoCuti::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'jenis_cuti_id' => $cutiTahunan->id,
                    'tahun' => $tahunSekarang - 1,
                ],
                [
                    'kuota_awal' => (int) $user->sisa_cuti_tahun_lalu,
                    'sisa_saldo' => (int) $user->sisa_cuti_tahun_lalu,
                ]
            );
        } else {
            $this->expireLastYearSaldoTable($user, $tahunSekarang - 1);
        }
    }

    private function expireLastYearSaldoTable(User $user, int $lastYear): void
    {
        $cutiTahunan = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->first();
        if (! $cutiTahunan) {
            return;
        }

        SaldoCuti::where('user_id', $user->id)
            ->where('jenis_cuti_id', $cutiTahunan->id)
            ->where('tahun', $lastYear)
            ->update(['sisa_saldo' => 0]);
    }

    private function syncSaldoCutisTable(User $applicant, int $potongLalu, int $potongBerjalan): void
    {
        $cutiTahunan = JenisCuti::where('kode_cuti', JenisCuti::KODE_CUTI_TAHUNAN)->first();
        if (! $cutiTahunan) {
            return;
        }

        $tahunSekarang = (int) ($applicant->cuti_quota_year ?: now()->year);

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
