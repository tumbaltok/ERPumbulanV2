@extends('layouts.app')
@section('title', 'Laporan & Export CSV ERP')

@section('content')
@php
    $showCuti = in_array('CUTI', $activeModules, true);
    $showCar = in_array('CAR', $activeModules, true);
    $showMpr = in_array('MPR', $activeModules, true);
@endphp
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                <a href="{{ route('dashboard') }}" class="hover:text-sky-600">Dashboard</a>
                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                <span class="text-sky-600 font-bold">Laporan &amp; Export CSV</span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100">
                Laporan &amp; Rekap Transaksi ERP ({{ implode(', ', $allowedModules) }})
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                Rekapitulasi data sesuai hak akses role Anda dan unduh format CSV (Excel).
            </p>
        </div>

        <form action="{{ route('hrd.laporan.export') }}" method="POST"
              data-pin-confirm="true"
              data-pin-title="Konfirmasi Export Data Laporan CSV"
              data-pin-subtitle="Masukkan 6 digit PIN keamanan akun Anda untuk mengunduh rekap data laporan ERP.">
            @csrf
            @foreach(['module', 'q', 'year', 'station_id', 'jenis_cuti_id', 'status'] as $filterKey)
                @if(isset($filters[$filterKey]) && $filters[$filterKey] !== '')
                    <input type="hidden" name="{{ $filterKey }}" value="{{ $filters[$filterKey] }}">
                @endif
            @endforeach
            <button type="submit"
                    class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-md shrink-0 cursor-pointer">
                <i class="fa-solid fa-file-csv text-sm"></i>
                <span>Export CSV</span>
            </button>
        </form>
    </div>

    {{-- Tab Modul Sesuai Hak Akses Role --}}
    @if(count($allowedModules) > 1)
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('hrd.laporan.index', array_merge(request()->except('module'), ['module' => 'ALL'])) }}"
               class="px-4 py-2 rounded-xl font-extrabold transition {{ $filters['module'] === 'ALL' ? 'bg-slate-900 text-white dark:bg-sky-600' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700' }}">
                Semua Modul ({{ implode(' + ', $allowedModules) }})
            </a>
            @foreach($allowedModules as $mod)
                <a href="{{ route('hrd.laporan.index', array_merge(request()->except('module'), ['module' => $mod])) }}"
                   class="px-4 py-2 rounded-xl font-extrabold transition {{ $filters['module'] === $mod ? 'bg-sky-600 text-white' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700' }}">
                    {{ $mod }}
                </a>
            @endforeach
        </div>
    @endif

    {{-- Summary --}}
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
        @if($showCuti)
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-sky-200 dark:border-sky-800">
                <span class="text-[10px] font-bold uppercase text-sky-600">Total CUTI ({{ $summary['total_hari_cuti_approved'] }} Hari Disetujui)</span>
                <p class="text-xl font-black text-slate-800 dark:text-slate-100 mt-1">{{ $summary['total_cuti'] }} Transaksi</p>
            </div>
        @endif
        @if($showCar)
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-teal-200 dark:border-teal-800">
                <span class="text-[10px] font-bold uppercase text-teal-600">Total CAR (Cair: Rp{{ number_format($summary['total_nilai_car_dicairkan'], 0, ',', '.') }})</span>
                <p class="text-xl font-black text-slate-800 dark:text-slate-100 mt-1">{{ $summary['total_car'] }} Transaksi</p>
            </div>
        @endif
        @if($showMpr)
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-indigo-200 dark:border-indigo-800">
                <span class="text-[10px] font-bold uppercase text-indigo-600">Total MPR (PO / Selesai: {{ $summary['total_mpr_po'] }})</span>
                <p class="text-xl font-black text-slate-800 dark:text-slate-100 mt-1">{{ $summary['total_mpr'] }} Transaksi</p>
            </div>
        @endif
    </div>

    {{-- Filter --}}
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-4 shadow-xs">
        <form action="{{ route('hrd.laporan.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs">
            <input type="hidden" name="module" value="{{ $filters['module'] }}">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Nomor / PO / nama / NIK..."
                   class="px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
            <select name="year" class="px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                <option value="all" {{ $filters['year'] === 'all' ? 'selected' : '' }}>Semua Tahun</option>
                @foreach($years as $yr)
                    <option value="{{ $yr }}" {{ $filters['year'] === (string) $yr ? 'selected' : '' }}>Tahun {{ $yr }}</option>
                @endforeach
            </select>
            <select name="status" class="px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>Semua Status</option>
                <option value="menunggu_upload_ttd" {{ $filters['status'] === 'menunggu_upload_ttd' ? 'selected' : '' }}>Menunggu Upload TTD</option>
                <option value="menunggu_approval_hrd" {{ $filters['status'] === 'menunggu_approval_hrd' ? 'selected' : '' }}>Menunggu Approval / Tahap 1</option>
                <option value="menunggu_pencairan_finance" {{ $filters['status'] === 'menunggu_pencairan_finance' ? 'selected' : '' }}>Antrean Finance (CAR)</option>
                <option value="dicairkan" {{ $filters['status'] === 'dicairkan' ? 'selected' : '' }}>Dana Dicairkan (CAR)</option>
                <option value="menunggu_approval_procurement" {{ $filters['status'] === 'menunggu_approval_procurement' ? 'selected' : '' }}>Menunggu Procurement (MPR)</option>
                <option value="diproses_procurement" {{ $filters['status'] === 'diproses_procurement' ? 'selected' : '' }}>Diproses Procurement (MPR)</option>
                <option value="sudah_po" {{ $filters['status'] === 'sudah_po' ? 'selected' : '' }}>Sudah di-PO (MPR)</option>
                <option value="selesai" {{ $filters['status'] === 'selesai' ? 'selected' : '' }}>Selesai (MPR)</option>
                <option value="approved" {{ $filters['status'] === 'approved' ? 'selected' : '' }}>Disetujui (CUTI)</option>
                <option value="rejected" {{ $filters['status'] === 'rejected' ? 'selected' : '' }}>Ditolak</option>
            </select>
            <select name="station_id" class="px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                <option value="all">Semua Lokasi</option>
                @foreach($stations as $st)
                    <option value="{{ $st->id }}" {{ $filters['station_id'] === (string) $st->id ? 'selected' : '' }}>{{ $st->name }}</option>
                @endforeach
            </select>
            @if(in_array('CUTI', $allowedModules, true))
                <select name="jenis_cuti_id" class="px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                    <option value="all">Semua Jenis Cuti</option>
                    @foreach($jenisCutis as $jc)
                        <option value="{{ $jc->id }}" {{ $filters['jenis_cuti_id'] === (string) $jc->id ? 'selected' : '' }}>{{ $jc->name_cuti }}</option>
                    @endforeach
                </select>
            @endif
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold cursor-pointer">
                Terapkan
            </button>
        </form>
    </div>

    {{-- Tabel Rekap CUTI --}}
    @if($showCuti)
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-700 bg-sky-50/60 dark:bg-slate-900/40 flex items-center justify-between">
                <h2 class="text-sm font-black text-sky-800 dark:text-sky-300">Rekap Pengajuan CUTI ({{ $daftarCuti->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-900/60 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100 dark:border-slate-700">
                            <th class="px-5 py-3.5">Nomor &amp; Pemohon</th>
                            <th class="px-5 py-3.5">Kategori Cuti</th>
                            <th class="px-5 py-3.5">Periode</th>
                            <th class="px-5 py-3.5 text-center">Hari</th>
                            <th class="px-5 py-3.5 text-center">Status</th>
                            <th class="px-5 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @forelse($daftarCuti as $item)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <span class="font-mono font-bold block">{{ $item->nomor_pengajuan }}</span>
                                    <span class="font-bold text-sky-700 dark:text-sky-400">{{ $item->user->name ?? '-' }}</span>
                                    <span class="text-slate-400 block">{{ $item->user->station->name ?? '-' }}</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="font-bold block">{{ $item->jenisCuti->name_cuti ?? '-' }}</span>
                                    @if($item->subCuti)
                                        <span class="text-slate-500">{{ $item->subCuti->nama_sub_cuti }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    {{ $item->tanggal_mulai->format('d M Y') }} – {{ $item->tanggal_selesai->format('d M Y') }}
                                </td>
                                <td class="px-5 py-3.5 text-center font-bold">{{ $item->total_hari }} H</td>
                                <td class="px-5 py-3.5 text-center">
                                    @include('cuti.partials.status-badge', ['status' => $item->status])
                                </td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    @if(auth()->user()->canReviewCuti())
                                        <a href="{{ route('hrd.cuti.show', $item) }}" class="px-2.5 py-1.5 rounded-xl bg-sky-50 text-sky-700 font-bold border border-sky-200">Detail</a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-slate-400">Tidak ada data CUTI pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Tabel Rekap CAR --}}
    @if($showCar)
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-700 bg-teal-50/60 dark:bg-slate-900/40 flex items-center justify-between">
                <h2 class="text-sm font-black text-teal-800 dark:text-teal-300">Rekap Pengajuan CAR ({{ $daftarCar->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-900/60 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100 dark:border-slate-700">
                            <th class="px-5 py-3.5">Nomor &amp; Pemohon</th>
                            <th class="px-5 py-3.5">Keperluan &amp; Rekening</th>
                            <th class="px-5 py-3.5 text-right">Nilai Total</th>
                            <th class="px-5 py-3.5">Diketahui / Finance</th>
                            <th class="px-5 py-3.5 text-center">Status</th>
                            <th class="px-5 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @forelse($daftarCar as $car)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <span class="font-mono font-bold block">{{ $car->nomor_pengajuan }}</span>
                                    <span class="font-bold text-teal-700 dark:text-teal-400">{{ $car->user->name ?? '-' }}</span>
                                    <span class="text-slate-400 block">{{ $car->tanggal_pengajuan->format('d M Y') }} • {{ $car->user->station->name ?? '-' }}</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="font-bold block max-w-xs truncate">{{ $car->alasan_pembelian }}</span>
                                    <span class="text-[11px] text-slate-500">{{ $car->receiving_account }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-black text-emerald-600 whitespace-nowrap">
                                    Rp{{ number_format($car->grand_total, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 text-[11px]">
                                    <span class="block">Diketahui: <strong>{{ $car->knownBy->name ?? '-' }}</strong></span>
                                    <span class="block">Finance: <strong>{{ $car->financeValidator->name ?? '-' }}</strong></span>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    @include('cuti.partials.status-badge', ['status' => $car->status, 'pendingLabel' => 'Menunggu Validasi Tahap 1'])
                                </td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    @if(auth()->user()->canAccessCarReview())
                                        <a href="{{ route('hrd.car.show', $car) }}" class="px-2.5 py-1.5 rounded-xl bg-teal-50 text-teal-700 font-bold border border-teal-200">Detail</a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-slate-400">Tidak ada data CAR pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Tabel Rekap MPR --}}
    @if($showMpr)
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-700 bg-indigo-50/60 dark:bg-slate-900/40 flex items-center justify-between">
                <h2 class="text-sm font-black text-indigo-800 dark:text-indigo-300">Rekap Pengajuan MPR ({{ $daftarMpr->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-900/60 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100 dark:border-slate-700">
                            <th class="px-5 py-3.5">Nomor &amp; Pemohon</th>
                            <th class="px-5 py-3.5">Departemen &amp; Delivery</th>
                            <th class="px-5 py-3.5">No. PO &amp; Petugas</th>
                            <th class="px-5 py-3.5 text-center">Status</th>
                            <th class="px-5 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @forelse($daftarMpr as $mpr)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <span class="font-mono font-bold block">{{ $mpr->nomor_pengajuan }}</span>
                                    <span class="font-bold text-indigo-700 dark:text-indigo-400">{{ $mpr->user->name ?? '-' }}</span>
                                    <span class="text-slate-400 block">{{ $mpr->tanggal_pengajuan->format('d M Y') }} • {{ $mpr->priority }}</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="font-bold block">{{ $mpr->department }} → {{ $mpr->delivery_point }}</span>
                                    <span class="text-[11px] text-slate-500 max-w-xs truncate block">{{ $mpr->keperluan_urgensi }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-[11px]">
                                    <span class="font-mono font-bold text-teal-700 block">{{ $mpr->po_number ?: '-' }}</span>
                                    <span class="text-slate-500">{{ $mpr->procurementValidator->name ?? '-' }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    @include('cuti.partials.status-badge', ['status' => $mpr->status, 'pendingLabel' => 'Menunggu Review Procurement'])
                                </td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    @if(auth()->user()->canReviewMpr())
                                        <a href="{{ route('hrd.mpr.show', $mpr) }}" class="px-2.5 py-1.5 rounded-xl bg-indigo-50 text-indigo-700 font-bold border border-indigo-200">Detail</a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-slate-400">Tidak ada data MPR pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
