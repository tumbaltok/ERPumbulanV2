<?php

namespace App\Http\Controllers\Cuti;

use App\Http\Controllers\Controller;
use App\Models\JenisCuti;
use App\Models\PengajuanCuti;
use App\Models\Station;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HrdLaporanController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->extractFilters($request);
        $daftarPengajuan = $this->buildFilteredQuery($filters)->get();

        $summary = [
            'total_pengajuan' => $daftarPengajuan->count(),
            'total_approved' => $daftarPengajuan->where('status', PengajuanCuti::STATUS_APPROVED)->count(),
            'total_hari_approved' => (int) $daftarPengajuan->where('status', PengajuanCuti::STATUS_APPROVED)->sum('total_hari'),
            'total_pending' => $daftarPengajuan->where('status', PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD)->count(),
            'total_rejected' => $daftarPengajuan->where('status', PengajuanCuti::STATUS_REJECTED)->count(),
        ];

        $stations = Station::orderBy('name')->get();
        $jenisCutis = JenisCuti::orderBy('id')->get();
        $years = range(2025, max(2027, now()->year + 1));

        return view('hrd.laporan.index', compact(
            'daftarPengajuan',
            'summary',
            'stations',
            'jenisCutis',
            'years',
            'filters'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->extractFilters($request);
        $rows = $this->buildFilteredQuery($filters)->get();

        $filename = 'laporan-cuti-umbulan-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar Microsoft Excel membaca kolom karakter Indonesia dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Nomor Pengajuan',
                'NIP',
                'Nama Karyawan',
                'Jabatan',
                'Lokasi Kerja',
                'Jadwal Kerja',
                'Jenis Cuti',
                'Sub Cuti',
                'Tanggal Mulai',
                'Tanggal Selesai',
                'Total Hari Kerja',
                'Alasan / Keperluan',
                'Status',
                'Validator HRD',
                'Waktu Approval HRD',
                'Catatan HRD',
            ]);

            foreach ($rows as $item) {
                fputcsv($handle, [
                    $this->sanitizeCsvCell($item->nomor_pengajuan),
                    $this->sanitizeCsvCell($item->user?->nip ?? '-'),
                    $this->sanitizeCsvCell($item->user?->name ?? '-'),
                    $this->sanitizeCsvCell($item->user?->display_job_title ?: '-'),
                    $this->sanitizeCsvCell($item->user?->station?->name ?? '-'),
                    $this->sanitizeCsvCell($item->user?->schedule_label ?? '-'),
                    $this->sanitizeCsvCell($item->jenisCuti?->name_cuti ?? '-'),
                    $this->sanitizeCsvCell($item->subCuti?->nama_sub_cuti ?? '-'),
                    $item->tanggal_mulai?->format('Y-m-d') ?? '-',
                    $item->tanggal_selesai?->format('Y-m-d') ?? '-',
                    (string) $item->total_hari,
                    $this->sanitizeCsvCell($item->alasan_cuti ?? '-'),
                    $this->sanitizeCsvCell($item->status_label),
                    $this->sanitizeCsvCell($item->hrdValidator?->name ?? '-'),
                    $item->hrd_approved_at?->format('Y-m-d H:i') ?? '-',
                    $this->sanitizeCsvCell($item->catatan_penolakan ?: ($item->catatan_hrd ?? '-')),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{year: string, status: string, station_id: string, jenis_cuti_id: string, q: string}
     */
    private function extractFilters(Request $request): array
    {
        return [
            'year' => (string) $request->input('year', (string) now()->year),
            'status' => (string) $request->input('status', 'all'),
            'station_id' => (string) $request->input('station_id', 'all'),
            'jenis_cuti_id' => (string) $request->input('jenis_cuti_id', 'all'),
            'q' => trim((string) $request->input('q', '')),
        ];
    }

    /**
     * @param array{year: string, status: string, station_id: string, jenis_cuti_id: string, q: string} $filters
     */
    private function buildFilteredQuery(array $filters): Builder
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
                    ->orWhereHas('user', function ($uq) use ($search): void {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('nip', 'like', "%{$search}%");
                    });
            });
        }

        return $query;
    }

    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
