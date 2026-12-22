<?php

namespace App\Http\Controllers\Cuti;

use App\Http\Controllers\Controller;
use App\Models\JenisCuti;
use App\Models\PengajuanCuti;
use App\Models\Procurement;
use App\Models\Station;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HrdLaporanController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        $allowedModules = $user->allowedReportModules();
        $filters = $this->extractFilters($request, $allowedModules);
        $activeModules = $this->resolveActiveModules($filters['module'], $allowedModules);

        $daftarCuti = in_array('CUTI', $activeModules, true)
            ? $this->buildCutiQuery($filters)->get()
            : collect();

        $daftarCar = in_array('CAR', $activeModules, true)
            ? $this->buildProcurementQuery(Procurement::TYPE_CAR, $filters)->get()
            : collect();

        $daftarMpr = in_array('MPR', $activeModules, true)
            ? $this->buildProcurementQuery(Procurement::TYPE_MPR, $filters)->get()
            : collect();

        $summary = [
            'total_cuti' => $daftarCuti->count(),
            'total_car' => $daftarCar->count(),
            'total_mpr' => $daftarMpr->count(),
            'total_hari_cuti_approved' => (int) $daftarCuti->where('status', PengajuanCuti::STATUS_APPROVED)->sum('total_hari'),
            'total_nilai_car_dicairkan' => (float) $daftarCar->whereIn('status', [Procurement::STATUS_DICAIRKAN, Procurement::STATUS_APPROVED])->sum('grand_total'),
            'total_mpr_po' => $daftarMpr->whereIn('status', [Procurement::STATUS_SUDAH_PO, Procurement::STATUS_SELESAI])->count(),
        ];

        $stations = Station::orderBy('name')->get();
        $jenisCutis = JenisCuti::orderBy('id')->get();
        $years = range(2025, max(2027, now()->year + 1));

        return view('hrd.laporan.index', compact(
            'allowedModules',
            'activeModules',
            'daftarCuti',
            'daftarCar',
            'daftarMpr',
            'summary',
            'stations',
            'jenisCutis',
            'years',
            'filters'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $allowedModules = $user->allowedReportModules();
        $filters = $this->extractFilters($request, $allowedModules);
        $activeModules = $this->resolveActiveModules($filters['module'], $allowedModules);

        $rows = $this->collectUnifiedRows($activeModules, $filters);

        $suffix = strtolower($filters['module']);
        $filename = "laporan-erp-{$suffix}-".now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar Microsoft Excel membaca kolom karakter Indonesia dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Modul',
                'Nomor Pengajuan',
                'NIK',
                'Nama Karyawan',
                'Jabatan',
                'Lokasi Kerja',
                'Tanggal / Periode',
                'Kategori / Priority / Department',
                'Keterangan / Alasan',
                'Nilai / Durasi',
                'Status',
                'Validator Tahap 1 / HRD',
                'Finance Pencair / Validator Procurement',
                'Nomor PO / Rekening Tujuan',
                'Catatan',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, array_map(
                    fn (string $cell) => $this->sanitizeCsvCell($cell),
                    $row
                ));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<int, string>  $allowedModules
     * @return array{module: string, year: string, status: string, station_id: string, jenis_cuti_id: string, q: string}
     */
    private function extractFilters(Request $request, array $allowedModules): array
    {
        $defaultModule = count($allowedModules) > 1 ? 'ALL' : ($allowedModules[0] ?? 'CUTI');
        $requestedModule = strtoupper(trim((string) $request->input('module', $defaultModule)));

        if ($requestedModule === '') {
            $requestedModule = $defaultModule;
        }

        if ($requestedModule !== 'ALL' && ! in_array($requestedModule, $allowedModules, true)) {
            abort(403, "Role Anda tidak memiliki izin melihat laporan modul {$requestedModule}.");
        }

        return [
            'module' => $requestedModule,
            'year' => (string) $request->input('year', (string) now()->year),
            'status' => (string) $request->input('status', 'all'),
            'station_id' => (string) $request->input('station_id', 'all'),
            'jenis_cuti_id' => (string) $request->input('jenis_cuti_id', 'all'),
            'q' => trim((string) $request->input('q', '')),
        ];
    }

    /**
     * @param  array<int, string>  $allowedModules
     * @return array<int, string>
     */
    private function resolveActiveModules(string $requestedModule, array $allowedModules): array
    {
        if ($requestedModule === 'ALL') {
            return $allowedModules;
        }

        return [$requestedModule];
    }

    /**
     * @param  array{module: string, year: string, status: string, station_id: string, jenis_cuti_id: string, q: string}  $filters
     */
    private function buildCutiQuery(array $filters): Builder
    {
        $query = PengajuanCuti::with([
            'user.role',
            'user.station',
            'jenisCuti',
            'subCuti',
            'hrdValidator',
        ])->latest();

        if ($filters['year'] !== 'all' && ctype_digit($filters['year'])) {
            $query->whereYear('tanggal_mulai', (int) $filters['year']);
        }

        if ($filters['status'] !== 'all' && $filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if ($filters['station_id'] !== 'all' && ctype_digit($filters['station_id'])) {
            $query->whereHas('user', fn ($q) => $q->where('station_id', (int) $filters['station_id']));
        }

        if ($filters['jenis_cuti_id'] !== 'all' && ctype_digit($filters['jenis_cuti_id'])) {
            $query->where('jenis_cuti_id', (int) $filters['jenis_cuti_id']);
        }

        if ($filters['q'] !== '') {
            $search = $filters['q'];
            $query->where(function ($q) use ($search): void {
                $q->where('nomor_pengajuan', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq->searchIdentity($search));
            });
        }

        return $query;
    }

    /**
     * @param  array{module: string, year: string, status: string, station_id: string, jenis_cuti_id: string, q: string}  $filters
     */
    private function buildProcurementQuery(string $tipe, array $filters): Builder
    {
        $query = Procurement::withoutGlobalScopes()
            ->with([
                'user.role',
                'user.station',
                'details',
                'hrdValidator',
                'knownBy',
                'financeValidator',
                'procurementValidator',
            ])
            ->where('tipe', $tipe)
            ->latest();

        if ($filters['year'] !== 'all' && ctype_digit($filters['year'])) {
            $query->whereYear('tanggal_pengajuan', (int) $filters['year']);
        }

        if ($filters['status'] !== 'all' && $filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if ($filters['station_id'] !== 'all' && ctype_digit($filters['station_id'])) {
            $query->whereHas('user', fn ($q) => $q->where('station_id', (int) $filters['station_id']));
        }

        if ($filters['q'] !== '') {
            $search = $filters['q'];
            $query->where(function ($q) use ($search): void {
                $q->where('nomor_pengajuan', 'like', "%{$search}%")
                    ->orWhere('po_number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq->searchIdentity($search));
            });
        }

        return $query;
    }

    /**
     * @param  array<int, string>  $activeModules
     * @param  array{module: string, year: string, status: string, station_id: string, jenis_cuti_id: string, q: string}  $filters
     * @return Collection<int, array<int, string>>
     */
    private function collectUnifiedRows(array $activeModules, array $filters): Collection
    {
        $rows = collect();

        if (in_array('CUTI', $activeModules, true)) {
            foreach ($this->buildCutiQuery($filters)->get() as $item) {
                $kategori = ($item->jenisCuti?->name_cuti ?? '-')
                    .($item->subCuti ? ' - '.$item->subCuti->nama_sub_cuti : '');

                $rows->push([
                    'CUTI',
                    (string) $item->nomor_pengajuan,
                    (string) ($item->user?->nik ?? '-'),
                    (string) ($item->user?->name ?? '-'),
                    (string) ($item->user?->display_job_title ?: '-'),
                    (string) ($item->user?->station?->name ?? '-'),
                    ($item->tanggal_mulai?->format('Y-m-d') ?? '-').' s/d '.($item->tanggal_selesai?->format('Y-m-d') ?? '-'),
                    $kategori,
                    (string) ($item->alasan_cuti ?? '-'),
                    "{$item->total_hari} Hari",
                    (string) $item->status_label,
                    (string) ($item->hrdValidator?->name ?? '-'),
                    '-',
                    '-',
                    (string) ($item->catatan_penolakan ?: ($item->catatan_hrd ?? '-')),
                ]);
            }
        }

        if (in_array('CAR', $activeModules, true)) {
            foreach ($this->buildProcurementQuery(Procurement::TYPE_CAR, $filters)->get() as $car) {
                $rows->push([
                    'CAR',
                    (string) $car->nomor_pengajuan,
                    (string) ($car->user?->nik ?? '-'),
                    (string) ($car->user?->name ?? '-'),
                    (string) ($car->user?->display_job_title ?: '-'),
                    (string) ($car->user?->station?->name ?? '-'),
                    $car->tanggal_pengajuan?->format('Y-m-d') ?? '-',
                    (string) ($car->priority ?? 'Normal'),
                    (string) ($car->alasan_pembelian ?? '-'),
                    'Rp '.number_format($car->grand_total, 0, ',', '.'),
                    (string) $car->status_label,
                    (string) ($car->knownBy?->name ?? ($car->hrdValidator?->name ?? '-')),
                    (string) ($car->financeValidator?->name ?? '-'),
                    (string) ($car->receiving_account ?? '-'),
                    (string) ($car->catatan_penolakan ?: ($car->finance_note ?: ($car->known_note ?? '-'))),
                ]);
            }
        }

        if (in_array('MPR', $activeModules, true)) {
            foreach ($this->buildProcurementQuery(Procurement::TYPE_MPR, $filters)->get() as $mpr) {
                $rows->push([
                    'MPR',
                    (string) $mpr->nomor_pengajuan,
                    (string) ($mpr->user?->nik ?? '-'),
                    (string) ($mpr->user?->name ?? '-'),
                    (string) ($mpr->user?->display_job_title ?: '-'),
                    (string) ($mpr->user?->station?->name ?? '-'),
                    $mpr->tanggal_pengajuan?->format('Y-m-d') ?? '-',
                    trim(($mpr->priority ?? 'Normal').' / '.($mpr->department ?? '-')),
                    (string) ($mpr->keperluan_urgensi ?? '-'),
                    'Rp '.number_format($mpr->grand_total, 0, ',', '.'),
                    (string) $mpr->status_label,
                    '-',
                    (string) ($mpr->procurementValidator?->name ?? ($mpr->hrdValidator?->name ?? '-')),
                    (string) ($mpr->po_number ?: '-'),
                    (string) ($mpr->catatan_penolakan ?: ($mpr->procurement_note ?? '-')),
                ]);
            }
        }

        return $rows;
    }

    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
