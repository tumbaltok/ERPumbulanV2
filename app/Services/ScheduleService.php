<?php

namespace App\Services;

use App\Models\PengajuanCuti;
use App\Models\User;
use Carbon\Carbon;

class ScheduleService
{
    public const TIMEZONE = 'Asia/Jakarta';
    public const ROSTER_CHANGE_HOUR = 7;

    private const SHIFT_CYCLE = [
        0 => 'pagi',
        1 => 'malam',
        2 => 'libur',
    ];

    public function __construct(protected HolidayService $holidayService)
    {
    }

    public function resolveRosterAnchorDate(string $currentShiftChoice, ?Carbon $referenceTime = null): string
    {
        $now = ($referenceTime ? $referenceTime->copy() : Carbon::now(self::TIMEZONE))
            ->setTimezone(self::TIMEZONE);

        $currentTuesday = $this->getCurrentRosterTuesday($now);

        return match ($currentShiftChoice) {
            'malam' => $currentTuesday->copy()->subWeek()->format('Y-m-d'),
            'libur' => $currentTuesday->copy()->subWeeks(2)->format('Y-m-d'),
            default => $currentTuesday->copy()->format('Y-m-d'),
        };
    }

    public function isUserWorkingNow(User $user, ?Carbon $referenceNow = null): bool
    {
        $now = ($referenceNow ? $referenceNow->copy() : Carbon::now(self::TIMEZONE))
            ->setTimezone(self::TIMEZONE);

        if ($this->isUserOnApprovedLeave($user, $now)) {
            return false;
        }

        $schedule = $this->getTodaySchedule($user, $now);

        if ($schedule['is_day_off'] || empty($schedule['scheduled_in']) || empty($schedule['scheduled_out'])) {
            return false;
        }

        $currentTime = $now->format('H:i:s');
        $in = $this->normalizeTime($schedule['scheduled_in']);
        $out = $this->normalizeTime($schedule['scheduled_out']);

        if ($in < $out) {
            return $currentTime >= $in && $currentTime < $out;
        }

        // Shift malam lintas tengah malam (19:00:00 - 07:00:00)
        if ($in > $out) {
            return $currentTime >= $in || $currentTime < $out;
        }

        return false;
    }

    /**
     * Ambil status bekerja saat ini (ON / OFF / CUTI) beserta keterangan shift.
     *
     * @return array<string, mixed>
     */
    public function getWorkingStatusText(User $user, ?Carbon $referenceNow = null): array
    {
        $now = ($referenceNow ? $referenceNow->copy() : Carbon::now(self::TIMEZONE))
            ->setTimezone(self::TIMEZONE);

        if ($this->isUserOnApprovedLeave($user, $now)) {
            return [
                'is_on' => false,
                'status_code' => 'CUTI',
                'label' => 'OFF (Sedang Cuti)',
                'shift_name' => 'Cuti Disetujui',
                'badge_class' => 'text-amber-700 bg-amber-50 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800',
                'dot_class' => 'bg-amber-500',
            ];
        }

        $todaySchedule = $this->getTodaySchedule($user, $now);
        $isWorkingNow = $this->isUserWorkingNow($user, $now);

        if ($isWorkingNow) {
            return [
                'is_on' => true,
                'status_code' => 'ON',
                'label' => 'Sedang Bekerja (' . $todaySchedule['shift_name'] . ')',
                'shift_name' => $todaySchedule['shift_name'],
                'badge_class' => 'text-emerald-700 bg-emerald-50 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800',
                'dot_class' => 'bg-emerald-500 animate-pulse',
            ];
        }

        if ($user->isRoster()) {
            $detailText = match ($todaySchedule['shift_type']) {
                'pagi' => 'OFF • Roster Shift Pagi (Di Luar Jam Shift 07:00–19:00)',
                'malam' => 'OFF • Roster Shift Malam (Di Luar Jam Shift 19:00–07:00)',
                default => 'OFF (Libur Roster Mingguan)',
            };
        } else {
            if (! empty($todaySchedule['holiday_name'])) {
                $detailText = 'OFF (Libur Nasional: ' . $todaySchedule['holiday_name'] . ')';
            } elseif ($todaySchedule['is_day_off']) {
                $detailText = 'OFF (Libur Akhir Pekan)';
            } else {
                $detailText = 'OFF (Di Luar Jam Kerja 07:00–16:00)';
            }
        }

        return [
            'is_on' => false,
            'status_code' => 'OFF',
            'label' => $detailText,
            'shift_name' => $todaySchedule['shift_name'],
            'badge_class' => 'text-slate-600 bg-slate-100 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
            'dot_class' => $todaySchedule['is_day_off'] ? 'bg-rose-500' : 'bg-slate-400',
        ];
    }

    /**
     * Ambil detail jadwal kerja karyawan pada tanggal tertentu.
     *
     * @return array<string, mixed>
     */
    public function getTodaySchedule(User $user, mixed $date = null): array
    {
        if ($date === null) {
            $evalDate = Carbon::now(self::TIMEZONE);
        } elseif ($date instanceof Carbon) {
            $evalDate = $date->copy()->setTimezone(self::TIMEZONE);
        } else {
            $evalDate = Carbon::createFromFormat(
                'Y-m-d',
                substr((string) $date, 0, 10),
                self::TIMEZONE
            )->setTime(self::ROSTER_CHANGE_HOUR, 0, 0);
        }

        if ($user->isRoster()) {
            if (empty($user->roster_start_date)) {
                return $this->getShiftRosterDetail('pagi');
            }

            return $this->calculateRosterByDateTime($user, $evalDate);
        }

        return $this->calculateNormalSchedule($evalDate);
    }

    /**
     * Ambil pratinjau rotasi shift 3 minggu berturut-turut untuk karyawan roster.
     *
     * @return array<int, array<string, string>>
     */
    public function getRosterUpcomingPreview(User $user, ?Carbon $referenceDate = null): array
    {
        $base = ($referenceDate ? $referenceDate->copy() : Carbon::now(self::TIMEZONE))
            ->setTimezone(self::TIMEZONE);

        $labels = ['Minggu Ini', 'Selasa Depan', '2 Minggu Lagi'];
        $preview = [];

        for ($i = 0; $i < 3; $i++) {
            $target = $base->copy()->addWeeks($i);
            $sched = $this->getTodaySchedule($user, $target);
            $preview[] = [
                'periode' => $labels[$i],
                'shift_type' => $sched['shift_type'],
                'shift_name' => $sched['shift_name'],
            ];
        }

        return $preview;
    }

    /**
     * Daftar tanggal libur roster dalam rentang hari ke depan untuk kalender form cuti.
     *
     * @return array<int, string>
     */
    public function getRosterOffDates(User $user, ?Carbon $start = null, ?Carbon $end = null): array
    {
        if (! $user->isRoster()) {
            return [];
        }

        $cursor = ($start ? $start->copy() : Carbon::now(self::TIMEZONE)->startOfMonth())->startOfDay();
        $until = ($end ? $end->copy() : Carbon::now(self::TIMEZONE)->addMonths(3)->endOfMonth())->startOfDay();
        $offDates = [];

        while ($cursor->lte($until)) {
            $sched = $this->getTodaySchedule($user, $cursor->format('Y-m-d'));
            if ($sched['is_day_off'] || ($sched['shift_type'] ?? '') === 'libur') {
                $offDates[] = $cursor->format('Y-m-d');
            }
            $cursor->addDay();
        }

        return $offDates;
    }

    public function getCurrentRosterTuesday(?Carbon $dateTime = null): Carbon
    {
        $dateTime = ($dateTime ? $dateTime->copy() : Carbon::now(self::TIMEZONE))
            ->setTimezone(self::TIMEZONE);

        $tuesday = $dateTime->copy()
            ->startOfWeek(Carbon::TUESDAY)
            ->setTime(self::ROSTER_CHANGE_HOUR, 0, 0);

        if ($dateTime->dayOfWeekIso === Carbon::TUESDAY && $dateTime->lt($tuesday)) {
            $tuesday->subWeek();
        }

        if ($tuesday->gt($dateTime)) {
            $tuesday->subWeek();
        }

        return $tuesday;
    }

    private function calculateRosterByDateTime(User $user, Carbon $targetDate): array
    {
        $rawAnchor = $user->roster_start_date instanceof \DateTimeInterface
            ? $user->roster_start_date->format('Y-m-d')
            : substr((string) $user->roster_start_date, 0, 10);

        $startDate = Carbon::createFromFormat('Y-m-d', $rawAnchor, self::TIMEZONE)
            ->startOfWeek(Carbon::TUESDAY)
            ->setTime(self::ROSTER_CHANGE_HOUR, 0, 0);

        $currentTuesday = $this->getCurrentRosterTuesday($targetDate);

        $daysDiff = (int) $startDate->copy()->startOfDay()->diffInDays($currentTuesday->copy()->startOfDay(), false);
        $weeksDiff = (int) round($daysDiff / 7);
        $shiftCycle = (($weeksDiff % 3) + 3) % 3;
        $shiftType = self::SHIFT_CYCLE[$shiftCycle];

        return $this->getShiftRosterDetail($shiftType);
    }

    private function calculateNormalSchedule(Carbon $evalDate): array
    {
        $dayOfWeek = $evalDate->dayOfWeekIso; // 1 = Senin .. 7 = Minggu
        $holidayName = $this->holidayService->getHolidayName($evalDate);

        if ($holidayName !== null) {
            return [
                'shift_type' => 'libur',
                'shift_name' => 'Hari Libur Nasional',
                'holiday_name' => $holidayName,
                'scheduled_in' => null,
                'scheduled_out' => null,
                'is_day_off' => true,
            ];
        }

        if ($dayOfWeek >= 1 && $dayOfWeek <= 5) {
            return [
                'shift_type' => 'normal',
                'shift_name' => 'Reguler (07:00 - 16:00)',
                'holiday_name' => null,
                'scheduled_in' => '07:00:00',
                'scheduled_out' => '16:00:00',
                'is_day_off' => false,
            ];
        }

        return [
            'shift_type' => 'libur',
            'shift_name' => 'Hari Libur (Akhir Pekan)',
            'holiday_name' => null,
            'scheduled_in' => null,
            'scheduled_out' => null,
            'is_day_off' => true,
        ];
    }

    private function getShiftRosterDetail(string $shiftType): array
    {
        if ($shiftType === 'pagi') {
            return [
                'shift_type' => 'pagi',
                'shift_name' => 'Roster Shift Pagi (07:00 - 19:00)',
                'holiday_name' => null,
                'scheduled_in' => '07:00:00',
                'scheduled_out' => '19:00:00',
                'is_day_off' => false,
            ];
        }

        if ($shiftType === 'malam') {
            return [
                'shift_type' => 'malam',
                'shift_name' => 'Roster Shift Malam (19:00 - 07:00)',
                'holiday_name' => null,
                'scheduled_in' => '19:00:00',
                'scheduled_out' => '07:00:00',
                'is_day_off' => false,
            ];
        }

        return [
            'shift_type' => 'libur',
            'shift_name' => 'Roster Minggu Libur',
            'holiday_name' => null,
            'scheduled_in' => null,
            'scheduled_out' => null,
            'is_day_off' => true,
        ];
    }

    private function isUserOnApprovedLeave(User $user, Carbon $now): bool
    {
        return PengajuanCuti::where('user_id', $user->id)
            ->where('status', PengajuanCuti::STATUS_APPROVED)
            ->whereDate('tanggal_mulai', '<=', $now->toDateString())
            ->whereDate('tanggal_selesai', '>=', $now->toDateString())
            ->exists();
    }

    private function normalizeTime(string $time): string
    {
        return strlen($time) === 5 ? $time . ':00' : $time;
    }
}
