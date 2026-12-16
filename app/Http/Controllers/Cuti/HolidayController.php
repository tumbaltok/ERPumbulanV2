<?php

namespace App\Http\Controllers\Cuti;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\Services\HolidayService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function __construct(protected HolidayService $holidayService)
    {
    }

    public function index(Request $request): View
    {
        $year = (int) $request->query('year', now()->year);
        if ($year < 2024 || $year > 2035) {
            $year = now()->year;
        }

        // Pastikan tahun terpilih otomatis terisi baseline / auto-sync jika belum pernah disinkronkan
        $this->holidayService->getNationalHolidays($year);

        $holidays = Holiday::forYear($year)
            ->orderBy('holiday_date')
            ->get();

        $availableYears = collect(range(2025, max(2027, now()->year + 1)));

        return view('hrd.holidays.index', compact('holidays', 'year', 'availableYears'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'holiday_date' => ['required', 'date', 'unique:holidays,holiday_date'],
            'holiday_name' => ['required', 'string', 'max:150'],
            'is_cuti_bersama' => ['nullable', 'boolean'],
        ], [
            'holiday_date.unique' => 'Tanggal hari libur tersebut sudah terdaftar.',
        ]);

        $date = Carbon::parse($validated['holiday_date']);

        Holiday::create([
            'holiday_date' => $date->toDateString(),
            'holiday_name' => trim($validated['holiday_name']),
            'holiday_year' => $date->year,
            'is_cuti_bersama' => $request->boolean('is_cuti_bersama'),
            'source' => 'manual_admin',
        ]);

        $this->holidayService->clearYearCache($date->year);

        return redirect()
            ->route('hrd.holidays.index', ['year' => $date->year])
            ->with('success', "Hari libur nasional \"{$validated['holiday_name']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, Holiday $holiday): RedirectResponse
    {
        $validated = $request->validate([
            'holiday_date' => ['required', 'date', Rule::unique('holidays', 'holiday_date')->ignore($holiday->id)],
            'holiday_name' => ['required', 'string', 'max:150'],
            'is_cuti_bersama' => ['nullable', 'boolean'],
        ]);

        $oldYear = (int) $holiday->holiday_year;
        $newDate = Carbon::parse($validated['holiday_date']);

        $holiday->update([
            'holiday_date' => $newDate->toDateString(),
            'holiday_name' => trim($validated['holiday_name']),
            'holiday_year' => $newDate->year,
            'is_cuti_bersama' => $request->boolean('is_cuti_bersama'),
            'source' => 'manual_admin',
        ]);

        $this->holidayService->clearYearCache($oldYear);
        $this->holidayService->clearYearCache($newDate->year);

        return redirect()
            ->route('hrd.holidays.index', ['year' => $newDate->year])
            ->with('success', "Hari libur \"{$validated['holiday_name']}\" berhasil diperbarui.");
    }

    public function destroy(Holiday $holiday): RedirectResponse
    {
        $year = (int) $holiday->holiday_year;
        $name = $holiday->holiday_name;
        $holiday->delete();

        $this->holidayService->clearYearCache($year);

        return redirect()
            ->route('hrd.holidays.index', ['year' => $year])
            ->with('success', "Hari libur \"{$name}\" berhasil dihapus.");
    }

    public function sync(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2024', 'max:2035'],
        ]);

        $result = $this->holidayService->syncYear((int) $validated['year']);

        return redirect()
            ->route('hrd.holidays.index', ['year' => $result['year']])
            ->with('success', "Sinkronisasi kalender libur nasional tahun {$result['year']} selesai ({$result['synced_count']} entri baseline diperbarui).");
    }
}
