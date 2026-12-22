@extends('layouts.app')
@section('title', $isCar ? 'Review & Pencairan CAR' : 'Review & Proses PO MPR')

@section('content')
@php
    $routeIndex = $isCar ? 'hrd.car.index' : 'hrd.mpr.index';
    $routeShow = $isCar ? 'hrd.car.show' : 'hrd.mpr.show';
    $routeDownloadScan = $isCar ? 'car.download-scan' : 'mpr.download-scan';
    $accentGradient = $isCar ? 'from-teal-600 to-cyan-600' : 'from-indigo-600 to-sky-600';
@endphp
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                <a href="{{ route('dashboard') }}" class="hover:text-sky-600 flex items-center gap-1.5">
                    <i class="fa-solid fa-house text-[11px]"></i>
                    <span>Dashboard</span>
                </a>
                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                <span class="text-sky-600 dark:text-sky-400 font-bold">{{ $isCar ? 'Review & Pencairan CAR' : 'Review & PO MPR' }}</span>
            </nav>
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-gradient-to-r {{ $accentGradient }} flex items-center justify-center text-white shadow-md shrink-0">
                    <i class="fa-solid {{ $isCar ? 'fa-file-invoice-dollar' : 'fa-boxes-packing' }} text-lg"></i>
                </div>
                <div>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tight">
                        {{ $isCar ? 'Antrean Validasi & Pencairan CAR' : 'Antrean Review & Status PO MPR — Procurement' }}
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                        {{ $isCar
                            ? 'Tahap 1 memberi label Diketahui sebelum diteruskan ke Finance untuk pencairan dana & pengiriman notifikasi.'
                            : 'Review berkas MPR bertanda tangan pimpinan dan perbarui status pengadaan hingga Sudah di-PO / Selesai.' }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    @if($isCar)
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
                <p class="text-[11px] font-bold text-slate-400 uppercase">Validasi Tahap 1</p>
                <h3 class="text-2xl font-black text-indigo-600 mt-1">{{ $stats['stage1_pending'] }}</h3>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
                <p class="text-[11px] font-bold text-slate-400 uppercase">Antrean Finance</p>
                <h3 class="text-2xl font-black text-amber-600 mt-1">{{ $stats['finance_pending'] }}</h3>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
                <p class="text-[11px] font-bold text-slate-400 uppercase">Dana Dicairkan</p>
                <h3 class="text-2xl font-black text-emerald-600 mt-1">{{ $stats['completed'] }}</h3>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
                <p class="text-[11px] font-bold text-slate-400 uppercase">Ditolak</p>
                <h3 class="text-2xl font-black text-rose-600 mt-1">{{ $stats['rejected'] }}</h3>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
                <p class="text-[11px] font-bold text-slate-400 uppercase">Total CAR</p>
                <h3 class="text-2xl font-black text-slate-800 dark:text-slate-100 mt-1">{{ $stats['all'] }}</h3>
            </div>
        </div>
    @else
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
                <p class="text-[11px] font-bold text-slate-400 uppercase">Menunggu Review</p>
                <h3 class="text-2xl font-black text-indigo-600 mt-1">{{ $stats['mpr_pending'] }}</h3>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
                <p class="text-[11px] font-bold text-slate-400 uppercase">Diproses</p>
                <h3 class="text-2xl font-black text-sky-600 mt-1">{{ $stats['in_process'] }}</h3>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
                <p class="text-[11px] font-bold text-slate-400 uppercase">Sudah di-PO</p>
                <h3 class="text-2xl font-black text-teal-600 mt-1">{{ $stats['sudah_po'] }}</h3>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
                <p class="text-[11px] font-bold text-slate-400 uppercase">Selesai</p>
                <h3 class="text-2xl font-black text-emerald-600 mt-1">{{ $stats['selesai'] }}</h3>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
                <p class="text-[11px] font-bold text-slate-400 uppercase">Ditolak</p>
                <h3 class="text-2xl font-black text-rose-600 mt-1">{{ $stats['rejected'] }}</h3>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
                <p class="text-[11px] font-bold text-slate-400 uppercase">Total MPR</p>
                <h3 class="text-2xl font-black text-slate-800 dark:text-slate-100 mt-1">{{ $stats['all'] }}</h3>
            </div>
        </div>
    @endif

    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/90 dark:border-slate-700/70 shadow-xl shadow-slate-200/40 dark:shadow-slate-950/40 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                @php
                    $tabs = $isCar
                        ? [
                            'menunggu_approval_hrd' => 'Validasi Tahap 1 (' . $stats['stage1_pending'] . ')',
                            'menunggu_pencairan_finance' => 'Antrean Finance (' . $stats['finance_pending'] . ')',
                            'dicairkan' => 'Dana Dicairkan',
                            'rejected' => 'Ditolak',
                            'all' => 'Semua',
                        ]
                        : [
                            'menunggu_approval_procurement' => 'Menunggu Review (' . $stats['mpr_pending'] . ')',
                            'diproses_procurement' => 'Diproses',
                            'sudah_po' => 'Sudah di-PO',
                            'selesai' => 'Selesai',
                            'rejected' => 'Ditolak',
                            'all' => 'Semua',
                        ];
                @endphp
                @foreach($tabs as $key => $label)
                    <a href="{{ route($routeIndex, ['status' => $key, 'q' => $search]) }}"
                       class="px-3 py-1.5 rounded-xl font-bold transition-all {{ $statusFilter === $key ? 'bg-sky-600 text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-sky-50' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route($routeIndex) }}" class="flex items-center gap-2">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama / nomor / PO..."
                           class="pl-8 pr-3 py-2 text-xs rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                </div>
                <button type="submit" class="px-3 py-2 rounded-xl bg-sky-600 text-white text-xs font-bold cursor-pointer">Cari</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/90 dark:bg-slate-900/60 text-slate-500 dark:text-slate-400 text-[11px] font-bold uppercase tracking-wider border-b border-slate-100 dark:border-slate-700">
                        <th class="px-6 py-4">Karyawan / Pemohon</th>
                        <th class="px-6 py-4">Nomor &amp; Keperluan</th>
                        <th class="px-6 py-4">{{ $isCar ? 'Total Nilai & Tujuan' : 'Prioritas, Lokasi & PO' }}</th>
                        <th class="px-6 py-4 text-center">Berkas Scan TTD</th>
                        <th class="px-6 py-4 text-center">Status</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700 text-xs">
                    @forelse($daftarPengajuan as $item)
                        <tr class="hover:bg-sky-50/40 dark:hover:bg-slate-700/40 transition-colors">
                            <td class="px-6 py-4 align-middle">
                                <div class="font-bold text-slate-800 dark:text-slate-100">{{ $item->user->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $item->user->display_job_title ?: '-' }} • {{ $item->user->station->name ?? '-' }}</div>
                            </td>
                            <td class="px-6 py-4 align-middle">
                                <span class="font-mono font-bold text-slate-700 dark:text-slate-200 block">{{ $item->nomor_pengajuan }}</span>
                                <span class="text-[11px] text-slate-500 block max-w-xs truncate">
                                    {{ $isCar ? $item->alasan_pembelian : $item->keperluan_urgensi }}
                                </span>
                                <span class="text-[10px] text-slate-400">{{ $item->tanggal_pengajuan->format('d M Y') }} • {{ $item->details->count() }} Item</span>
                            </td>
                            <td class="px-6 py-4 align-middle whitespace-nowrap">
                                @if($isCar)
                                    <span class="font-black text-emerald-600">Rp{{ number_format($item->grand_total, 0, ',', '.') }}</span>
                                    <span class="block text-[10px] text-slate-400 truncate max-w-[180px]">{{ $item->receiving_account }}</span>
                                    @if($item->knownBy)
                                        <span class="block text-[10px] text-sky-600 font-semibold mt-0.5">Diketahui: {{ $item->knownBy->name }}</span>
                                    @endif
                                    @if($item->assignedFinance)
                                        <span class="block text-[10px] text-amber-600 font-semibold">PIC Finance: {{ $item->assignedFinance->name }}</span>
                                    @endif
                                @else
                                    <span class="font-bold text-indigo-600 block">{{ $item->priority ?? 'Normal' }}</span>
                                    <span class="text-[11px] text-slate-500 block">{{ $item->delivery_point }}</span>
                                    @if($item->po_number)
                                        <span class="inline-block mt-0.5 px-2 py-0.5 rounded bg-teal-50 text-teal-700 border border-teal-200 font-mono text-[10px] font-bold">PO: {{ $item->po_number }}</span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-6 py-4 align-middle text-center whitespace-nowrap">
                                @if($item->scan_dokumen_path)
                                    <a href="{{ route($routeDownloadScan, $item->id) }}" target="_blank"
                                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 border border-sky-200 font-bold hover:bg-sky-100">
                                        <i class="fa-solid fa-file-circle-check"></i> Lihat Form
                                    </a>
                                @else
                                    <span class="text-rose-500 font-bold">Belum Ada</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 align-middle text-center whitespace-nowrap">
                                @include('cuti.partials.status-badge', [
                                    'status' => $item->status,
                                    'uploadLabel' => 'Menunggu Upload TTD Pimpinan',
                                    'pendingLabel' => $isCar ? 'Menunggu Validasi Tahap 1' : 'Menunggu Review Procurement',
                                ])
                            </td>
                            <td class="px-6 py-4 align-middle text-center whitespace-nowrap">
                                <a href="{{ route($routeShow, $item->id) }}"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl {{ $item->canBeReviewedByHrd() ? 'bg-gradient-to-r from-sky-600 to-cyan-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 border border-slate-200' }} font-bold">
                                    <i class="fa-solid {{ $item->canBeReviewedByHrd() ? 'fa-magnifying-glass-chart' : 'fa-eye' }}"></i>
                                    <span>{{ $item->canBeReviewedByHrd() ? 'Periksa & Proses' : 'Lihat Detail' }}</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-14 text-center text-slate-400">
                                Tidak ada antrean pengajuan {{ $tipe }} pada status ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
