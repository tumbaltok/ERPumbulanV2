<?php

namespace App\Services;

use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HolidayService
{
    private const CACHE_TTL_SECONDS = 86400;

    /**
     * Master baseline resmi hari libur nasional & cuti bersama Indonesia.
     *
     * @var array<string, array<string, string>>
     */
    private const OFFICIAL_INDONESIA_HOLIDAYS = [
        '2025' => [
            '2025-01-01' => 'Tahun Baru 2025 Masehi',
            '2025-01-27' => 'Isra Mi\'raj Nabi Muhammad SAW',
            '2025-01-28' => 'Cuti Bersama Tahun Baru Imlek 2576 Kongzili',
            '2025-01-29' => 'Tahun Baru Imlek 2576 Kongzili',
            '2025-03-28' => 'Cuti Bersama Hari Suci Nyepi (Saka 1947)',
            '2025-03-29' => 'Hari Suci Nyepi (Tahun Baru Saka 1947)',
            '2025-03-31' => 'Hari Raya Idul Fitri 1446 Hijriah',
            '2025-04-01' => 'Hari Raya Idul Fitri 1446 Hijriah',
            '2025-04-02' => 'Cuti Bersama Hari Raya Idul Fitri 1446 Hijriah',
            '2025-04-03' => 'Cuti Bersama Hari Raya Idul Fitri 1446 Hijriah',
            '2025-04-04' => 'Cuti Bersama Hari Raya Idul Fitri 1446 Hijriah',
            '2025-04-07' => 'Cuti Bersama Hari Raya Idul Fitri 1446 Hijriah',
            '2025-04-18' => 'Wafat Yesus Kristus',
            '2025-05-01' => 'Hari Buruh Internasional',
            '2025-05-12' => 'Hari Raya Waisak 2569 BE',
            '2025-05-13' => 'Cuti Bersama Hari Raya Waisak 2569 BE',
            '2025-05-29' => 'Kenaikan Yesus Kristus',
            '2025-05-30' => 'Cuti Bersama Kenaikan Yesus Kristus',
            '2025-06-01' => 'Hari Lahir Pancasila',
            '2025-06-06' => 'Hari Raya Idul Adha 1446 Hijriah',
            '2025-06-09' => 'Cuti Bersama Hari Raya Idul Adha 1446 Hijriah',
            '2025-06-27' => '1 Muharram / Tahun Baru Islam 1447 Hijriah',
            '2025-08-17' => 'Hari Kemerdekaan Republik Indonesia ke-80',
            '2025-09-05' => 'Maulid Nabi Muhammad SAW',
            '2025-12-25' => 'Hari Raya Natal',
            '2025-12-26' => 'Cuti Bersama Hari Raya Natal',
        ],
        '2026' => [
            '2026-01-01' => 'Tahun Baru 2026 Masehi',
            '2026-01-16' => 'Isra Mi\'raj Nabi Muhammad SAW',
            '2026-02-16' => 'Cuti Bersama Tahun Baru Imlek 2577 Kongzili',
            '2026-02-17' => 'Tahun Baru Imlek 2577 Kongzili',
            '2026-03-18' => 'Cuti Bersama Hari Suci Nyepi (Saka 1948)',
            '2026-03-19' => 'Hari Suci Nyepi (Tahun Baru Saka 1948)',
            '2026-03-20' => 'Hari Raya Idul Fitri 1447 Hijriah',
            '2026-03-21' => 'Hari Raya Idul Fitri 1447 Hijriah',
            '2026-03-23' => 'Cuti Bersama Hari Raya Idul Fitri 1447 Hijriah',
            '2026-03-24' => 'Cuti Bersama Hari Raya Idul Fitri 1447 Hijriah',
            '2026-04-03' => 'Wafat Yesus Kristus (Jumat Agung)',
            '2026-04-05' => 'Kebangkitan Yesus Kristus (Paskah)',
            '2026-05-01' => 'Hari Buruh Internasional',
            '2026-05-14' => 'Kenaikan Yesus Kristus',
            '2026-05-15' => 'Cuti Bersama Kenaikan Yesus Kristus',
            '2026-05-27' => 'Hari Raya Idul Adha 1447 Hijriah',
            '2026-05-28' => 'Cuti Bersama Hari Raya Idul Adha 1447 Hijriah',
            '2026-05-31' => 'Hari Raya Waisak 2570 BE',
            '2026-06-01' => 'Hari Lahir Pancasila',
            '2026-06-02' => 'Cuti Bersama Hari Raya Waisak 2570 BE',
            '2026-06-16' => 'Tahun Baru Islam 1448 Hijriah (1 Muharram)',
            '2026-08-17' => 'Hari Kemerdekaan Republik Indonesia ke-81',
            '2026-08-25' => 'Maulid Nabi Muhammad SAW',
            '2026-12-24' => 'Cuti Bersama Hari Raya Natal',
            '2026-12-25' => 'Hari Raya Natal',
        ],
        '2027' => [
            '2027-01-01' => 'Tahun Baru 2027 Masehi',
            '2027-01-06' => 'Isra Mi\'raj Nabi Muhammad SAW',
            '2027-02-06' => 'Tahun Baru Imlek 2578 Kongzili',
            '2027-03-09' => 'Hari Raya Idul Fitri 1448 Hijriah',
            '2027-03-10' => 'Hari Raya Idul Fitri 1448 Hijriah',
            '2027-03-26' => 'Wafat Yesus Kristus',
            '2027-04-07' => 'Hari Suci Nyepi (Saka 1949)',
            '2027-05-01' => 'Hari Buruh Internasional',
            '2027-05-06' => 'Kenaikan Yesus Kristus',
            '2027-05-16' => 'Hari Raya Idul Adha 1448 Hijriah',
            '2027-05-20' => 'Hari Raya Waisak 2571 BE',
            '2027-06-01' => 'Hari Lahir Pancasila',
            '2027-06-06' => 'Tahun Baru Islam 1449 Hijriah',
            '2027-08-15' => 'Maulid Nabi Muhammad SAW',
            '2027-08-17' => 'Hari Kemerdekaan Republik Indonesia ke-82',
            '2027-12-25' => 'Hari Raya Natal',
        ],
    ];

    /**
     * Ambil daftar hari libur nasional & cuti bersama untuk tahun tertentu: ['YYYY-MM-DD' => 'Nama Libur'].
     *
     * @return array<string, string>
     */
    public function getNationalHolidays(int|string $year): array
    {
        $yearInt = (int) $year;
        $cacheKey = "national_holidays_id_{$yearInt}";

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($yearInt): array {
            $dbHolidays = Holiday::forYear($yearInt)
                ->orderBy('holiday_date')
                ->get();

            $hasSystemOrSynced = $dbHolidays->contains(
                fn (Holiday $h) => in_array($h->source, ['system_baseline', 'government_sync'], true)
            );

            if (! $hasSystemOrSynced) {
                $this->seedBaselineForYear($yearInt);

                if (
                    config('services.holidays.auto_sync', true)
                    && Cache::add("holidays_auto_sync_cooldown_{$yearInt}", true, now()->addHours(12))
                ) {
                    $this->syncYear($yearInt);
                }

                $dbHolidays = Holiday::forYear($yearInt)
                    ->orderBy('holiday_date')
                    ->get();
            }

            $holidays = [];
            foreach ($dbHolidays as $holiday) {
                $holidays[substr((string) $holiday->holiday_date, 0, 10)] = $holiday->holiday_name;
            }

            ksort($holidays);

            return $holidays;
        });
    }

    /**
     * Daftar 5 hari libur nasional bertanggal tetap Indonesia untuk tahun apa pun.
     *
     * @return array<string, string>
     */
    public function fixedAnnualHolidays(int $year): array
    {
        $independenceLabel = $year > 1945
            ? 'Hari Kemerdekaan Republik Indonesia ke-' . ($year - 1945)
            : 'Hari Kemerdekaan Republik Indonesia';

        return [
            "{$year}-01-01" => "Tahun Baru {$year} Masehi",
            "{$year}-05-01" => 'Hari Buruh Internasional',
            "{$year}-06-01" => 'Hari Lahir Pancasila',
            "{$year}-08-17" => $independenceLabel,
            "{$year}-12-25" => 'Hari Raya Natal',
        ];
    }

    /**
     * Gabungkan baseline lokal tahunan dengan hari libur tetap agar tahun 2028+ tetap terisi meski offline.
     *
     * @return array<string, string>
     */
    public function baselineForYear(int $year): array
    {
        $official = self::OFFICIAL_INDONESIA_HOLIDAYS[(string) $year] ?? [];

        return $official + $this->fixedAnnualHolidays($year);
    }

    public function seedBaselineForYear(int $year): int
    {
        $baseline = $this->baselineForYear($year);
        $count = 0;

        foreach ($baseline as $dateKey => $name) {
            $existing = Holiday::where('holiday_date', $dateKey)->first();
            if ($existing && $existing->source === 'manual_admin') {
                continue;
            }

            Holiday::updateOrCreate(
                ['holiday_date' => $dateKey],
                [
                    'holiday_name' => $name,
                    'holiday_year' => $year,
                    'is_cuti_bersama' => str_contains(strtolower($name), 'cuti bersama'),
                    'source' => 'system_baseline',
                ]
            );
            $count++;
        }

        $this->clearYearCache($year);

        return $count;
    }

    /**
     * Sinkronisasi draf kalender libur nasional dari API pihak ketiga + fallback baseline lokal.
     * Entri dengan source 'manual_admin' tidak akan ditimpa.
     *
     * @return array{year: int, synced_count: int, remote_used: bool}
     */
    public function syncYear(int|string $year, bool $allowRemote = true): array
    {
        $yearInt = (int) $year;
        $syncedCount = 0;
        $remoteUsed = false;
        $fetched = [];

        if ($allowRemote) {
            try {
                $apiUrl = (string) config('services.holidays.api_url', 'https://raw.githubusercontent.com/guangrei/APIHariLibur_V2/master/calendar.min.json');
                $timeout = max(1, (int) config('services.holidays.timeout', 3));
                $response = Http::timeout($timeout)->get($apiUrl);

                if ($response->successful() && is_array($response->json())) {
                    $remoteUsed = true;
                    foreach ($response->json() as $dateKey => $item) {
                        $dateStr = trim((string) $dateKey);
                        if (! $this->isValidDateForYear($dateStr, $yearInt) || ! is_array($item)) {
                            continue;
                        }

                        if (array_key_exists('holiday', $item) && $item['holiday'] === false) {
                            continue;
                        }

                        $name = trim((string) ($item['summary'][0] ?? $item['name'] ?? ''));
                        if ($name === '') {
                            continue;
                        }

                        $fetched[$dateStr] = [
                            'name' => $name,
                            'is_cuti_bersama' => str_contains(strtolower($name), 'cuti bersama'),
                            'source' => 'government_sync',
                        ];
                    }
                }
            } catch (\Throwable $e) {
                Log::info("HolidayService sync fallback ke baseline ({$e->getMessage()}).");
            }
        }

        foreach ($this->baselineForYear($yearInt) as $dateKey => $name) {
            if (! isset($fetched[$dateKey])) {
                $fetched[$dateKey] = [
                    'name' => $name,
                    'is_cuti_bersama' => str_contains(strtolower($name), 'cuti bersama'),
                    'source' => 'system_baseline',
                ];
            }
        }

        foreach ($fetched as $dateKey => $data) {
            $existing = Holiday::where('holiday_date', $dateKey)->first();
            if ($existing && $existing->source === 'manual_admin') {
                continue;
            }

            Holiday::updateOrCreate(
                ['holiday_date' => $dateKey],
                [
                    'holiday_name' => $data['name'],
                    'holiday_year' => $yearInt,
                    'is_cuti_bersama' => $data['is_cuti_bersama'],
                    'source' => $data['source'],
                ]
            );
            $syncedCount++;
        }

        $this->clearYearCache($yearInt);

        return [
            'year' => $yearInt,
            'synced_count' => $syncedCount,
            'remote_used' => $remoteUsed,
        ];
    }

    private function isValidDateForYear(string $dateKey, int $year): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateKey, $matches) !== 1) {
            return false;
        }

        return (int) $matches[1] === $year
            && checkdate((int) $matches[2], (int) $matches[3], $year);
    }

    public function clearYearCache(int|string $year): void
    {
        Cache::forget('national_holidays_id_' . (int) $year);
    }

    public function isNationalHoliday(string|Carbon $date): bool
    {
        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);
        $holidays = $this->getNationalHolidays($carbon->year);

        return isset($holidays[$carbon->format('Y-m-d')]);
    }

    public function getHolidayName(string|Carbon $date): ?string
    {
        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);
        $holidays = $this->getNationalHolidays($carbon->year);

        return $holidays[$carbon->format('Y-m-d')] ?? null;
    }
}
