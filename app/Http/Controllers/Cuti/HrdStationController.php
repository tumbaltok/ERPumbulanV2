<?php

namespace App\Http\Controllers\Cuti;

use App\Http\Controllers\Controller;
use App\Models\Station;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HrdStationController extends Controller
{
    /**
     * @var array<string, string>
     */
    public const STATION_TYPES = [
        'kantor' => 'Kantor',
        'stasiun' => 'Stasiun',
    ];

    public function index(): View
    {
        $stations = Station::withCount('users')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        $summary = [
            'total' => $stations->count(),
            'kantor' => $stations->where('type', 'kantor')->count(),
            'stasiun' => $stations->where('type', 'stasiun')->count(),
            'assigned_users' => (int) $stations->sum('users_count'),
        ];

        $typeOptions = self::STATION_TYPES;

        return view('hrd.stations.index', compact('stations', 'summary', 'typeOptions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'kode_stasiun' => strtoupper(trim((string) $request->input('kode_stasiun'))),
            'name' => trim((string) $request->input('name')),
            'address' => $request->filled('address') ? trim((string) $request->input('address')) : null,
        ]);

        $validated = $request->validate([
            'kode_stasiun' => ['required', 'string', 'max:30', Rule::unique('stations', 'kode_stasiun')],
            'name' => ['required', 'string', 'max:150', Rule::unique('stations', 'name')],
            'type' => ['required', Rule::in(array_keys(self::STATION_TYPES))],
            'address' => ['nullable', 'string', 'max:255'],
        ], [
            'kode_stasiun.required' => 'Kode lokasi / cabang wajib diisi.',
            'kode_stasiun.unique' => 'Kode lokasi / cabang sudah terdaftar.',
            'name.required' => 'Nama lokasi / penempatan kerja wajib diisi.',
            'name.unique' => 'Nama penempatan kerja tersebut sudah ada.',
            'type.in' => 'Kategori penempatan kerja tidak valid.',
        ]);

        $station = Station::create($validated);

        return redirect()
            ->route('hrd.stations.index')
            ->with('success', "Penempatan kerja \"{$station->name}\" berhasil ditambahkan dan otomatis tampil pada halaman Register.");
    }

    public function update(Request $request, Station $station): RedirectResponse
    {
        $request->merge([
            'kode_stasiun' => strtoupper(trim((string) $request->input('kode_stasiun'))),
            'name' => trim((string) $request->input('name')),
            'address' => $request->filled('address') ? trim((string) $request->input('address')) : null,
        ]);

        $validated = $request->validate([
            'kode_stasiun' => ['required', 'string', 'max:30', Rule::unique('stations', 'kode_stasiun')->ignore($station->id)],
            'name' => ['required', 'string', 'max:150', Rule::unique('stations', 'name')->ignore($station->id)],
            'type' => ['required', Rule::in(array_keys(self::STATION_TYPES))],
            'address' => ['nullable', 'string', 'max:255'],
        ], [
            'kode_stasiun.required' => 'Kode lokasi / cabang wajib diisi.',
            'kode_stasiun.unique' => 'Kode lokasi / cabang sudah digunakan oleh penempatan lain.',
            'name.required' => 'Nama lokasi / penempatan kerja wajib diisi.',
            'name.unique' => 'Nama penempatan kerja sudah digunakan.',
        ]);

        $station->update($validated);

        return redirect()
            ->route('hrd.stations.index')
            ->with('success', "Data penempatan kerja \"{$station->name}\" berhasil diperbarui di seluruh sistem & form Register.");
    }

    public function destroy(Station $station): RedirectResponse
    {
        $usersCount = $station->users()->count();

        if ($usersCount > 0) {
            return redirect()
                ->route('hrd.stations.index')
                ->with('error', "Lokasi \"{$station->name}\" tidak dapat dihapus karena masih digunakan oleh {$usersCount} karyawan. Pindahkan penempatan karyawan terlebih dahulu melalui menu Karyawan.");
        }

        $name = $station->name;
        $station->delete();

        return redirect()
            ->route('hrd.stations.index')
            ->with('success', "Penempatan kerja \"{$name}\" berhasil dihapus dan dikeluarkan dari daftar Register.");
    }
}
