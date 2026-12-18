@extends('layouts.app')
@section('title', "Verifikasi & Approval {$tipe} (HRD)")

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
                <span class="text-sky-600 dark:text-sky-400 font-bold">Review {{ $tipe }} HRD</span>
            </nav>
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-gradient-to-r {{ $accentGradient }} flex items-center justify-center text-white shadow-md shrink-0">
                    <i class="fa-solid {{ $isCar ? 'fa-file-invoice-dollar' : 'fa-boxes-packing' }} text-lg"></i>
                </div>
                <div>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tight">
                        Antrean Verifikasi {{ $tipe }} — Staff HRD / SDM
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                        Periksa berkas scan {{ $tipe }} yang telah disetujui pimpinan terkait dan proses verifikasi HRD.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
            <p class="text-[11px] font-bold text-slate-400 uppercase">Menunggu Approval HRD</p>
            <h3 class="text-2xl font-black text-indigo-600 mt-1">{{ $stats['menunggu_approval_hrd'] }}</h3>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
            <p class="text-[11px] font-bold text-slate-400 uppercase">Disetujui</p>
            <h3 class="text-2xl font-black text-emerald-600 mt-1">{{ $stats['approved'] }}</h3>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
            <p class="text-[11px] font-bold text-slate-400 uppercase">Ditolak</p>
            <h3 class="text-2xl font-black text-rose-600 mt-1">{{ $stats['rejected'] }}</h3>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
            <p class="text-[11px] font-bold text-slate-400 uppercase">Total Masuk HRD</p>
            <h3 class="text-2xl font-black text-slate-800 dark:text-slate-100 mt-1">{{ $stats['all'] }}</h3>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/90 dark:border-slate-700/70 shadow-xl shadow-slate-200/40 dark:shadow-slate-950/40 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                @php
                    $tabs = [
                        'menunggu_approval_hrd' => 'Menunggu Approval (' . $stats['menunggu_approval_hrd'] . ')',
                        'approved' => 'Disetujui',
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
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama / nomor..."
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
                        <th class="px-6 py-4">{{ $isCar ? 'Total Nilai CAR' : 'Prioritas & Lokasi' }}</th>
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
                                    <span class="block text-[10px] text-slate-400 truncate max-w-[160px]">{{ $item->receiving_account }}</span>
                                @else
                                    <span class="font-bold text-indigo-600 block">{{ $item->priority ?? 'Normal' }}</span>
                                    <span class="text-[11px] text-slate-500">{{ $item->delivery_point }}</span>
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
                                @include('cuti.partials.status-badge', ['status' => $item->status, 'uploadLabel' => 'Menunggu Upload TTD Pimpinan'])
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
