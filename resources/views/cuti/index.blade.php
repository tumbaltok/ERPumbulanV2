@extends('layouts.app')
@section('title', 'Daftar Pengajuan Cuti Saya')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                <a href="{{ route('dashboard') }}" class="hover:text-sky-600 flex items-center gap-1.5">
                    <i class="fa-solid fa-house text-[11px]"></i>
                    <span>Dashboard</span>
                </a>
                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                <span class="text-sky-600 dark:text-sky-400 font-bold">Pengajuan Cuti Saya</span>
            </nav>
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-gradient-to-r from-sky-600 to-cyan-600 flex items-center justify-center text-white shadow-md shrink-0">
                    <i class="fa-solid fa-folder-open text-lg"></i>
                </div>
                <div>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tight">Daftar & Status Pengajuan Cuti</h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Cetak form, unggah scan tanda tangan atasan, dan pantau approval HRD.</p>
                </div>
            </div>
        </div>

        <a href="{{ route('cuti.create') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-700 hover:to-cyan-700 text-white text-xs font-bold shadow-md">
            <i class="fa-solid fa-plus"></i>
            <span>Ajukan Cuti Baru</span>
        </a>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
            <p class="text-[11px] font-bold text-slate-400 uppercase">Total Pengajuan</p>
            <h3 class="text-2xl font-black text-slate-800 dark:text-slate-100 mt-1">{{ $summary['total'] }}</h3>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
            <p class="text-[11px] font-bold text-slate-400 uppercase">Menunggu Upload TTD</p>
            <h3 class="text-2xl font-black text-amber-600 mt-1">{{ $summary['menunggu_upload'] }}</h3>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
            <p class="text-[11px] font-bold text-slate-400 uppercase">Menunggu HRD</p>
            <h3 class="text-2xl font-black text-indigo-600 mt-1">{{ $summary['menunggu_hrd'] }}</h3>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
            <p class="text-[11px] font-bold text-slate-400 uppercase">Disetujui HRD</p>
            <h3 class="text-2xl font-black text-emerald-600 mt-1">{{ $summary['approved'] }}</h3>
        </div>
    </div>

    {{-- Filter Tabs & Table --}}
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/90 dark:border-slate-700/70 shadow-xl shadow-slate-200/40 dark:shadow-slate-950/40 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                @php
                    $tabs = [
                        'all' => 'Semua',
                        'menunggu_upload_ttd' => 'Perlu Upload TTD',
                        'menunggu_approval_hrd' => 'Menunggu HRD',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                    ];
                @endphp
                @foreach($tabs as $key => $label)
                    <a href="{{ route('cuti.index', ['status' => $key]) }}"
                       class="px-3 py-1.5 rounded-xl font-bold transition-all {{ $statusFilter === $key ? 'bg-sky-600 text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-sky-50' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
            <div class="text-xs font-bold text-slate-500">
                Sisa Cuti Total: <span class="text-sky-600">{{ $user->total_sisa_cuti }} Hari</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/90 dark:bg-slate-900/60 text-slate-500 dark:text-slate-400 text-[11px] font-bold uppercase tracking-wider border-b border-slate-100 dark:border-slate-700">
                        <th class="px-6 py-4">Nomor & Tanggal</th>
                        <th class="px-6 py-4">Jenis Cuti & Keperluan</th>
                        <th class="px-6 py-4 text-center">Durasi</th>
                        <th class="px-6 py-4 text-center">Status</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700 text-xs">
                    @forelse($pengajuanList as $cuti)
                        <tr class="hover:bg-sky-50/40 dark:hover:bg-slate-700/40 transition-colors">
                            <td class="px-6 py-4 align-middle whitespace-nowrap">
                                <span class="font-mono font-bold text-slate-800 dark:text-slate-100 block">{{ $cuti->nomor_pengajuan }}</span>
                                <span class="text-[11px] text-slate-500">
                                    {{ $cuti->tanggal_mulai->format('d M Y') }} – {{ $cuti->tanggal_selesai->format('d M Y') }}
                                </span>
                            </td>
                            <td class="px-6 py-4 align-middle">
                                <div class="font-bold text-slate-800 dark:text-slate-100">{{ $cuti->jenisCuti->name_cuti ?? '-' }}</div>
                                @if($cuti->subCuti)
                                    <span class="inline-block text-[10px] font-semibold bg-sky-50 text-sky-700 px-2 py-0.5 rounded-md border border-sky-200 mt-0.5">
                                        {{ $cuti->subCuti->nama_sub_cuti }}
                                    </span>
                                @endif
                                <p class="text-[11px] text-slate-500 mt-1 max-w-md truncate">{{ $cuti->alasan_cuti }}</p>
                            </td>
                            <td class="px-6 py-4 align-middle text-center whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-xl bg-slate-100 dark:bg-slate-700 font-extrabold text-slate-700 dark:text-slate-200">
                                    {{ $cuti->total_hari }} Hari
                                </span>
                            </td>
                            <td class="px-6 py-4 align-middle text-center whitespace-nowrap">
                                @include('cuti.partials.status-badge', ['status' => $cuti->status])
                            </td>
                            <td class="px-6 py-4 align-middle text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('cuti.cetak', $cuti) }}" target="_blank"
                                       class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold border border-slate-200 transition-all inline-flex items-center gap-1">
                                        <i class="fa-solid fa-print"></i> Cetak Form
                                    </a>
                                    <a href="{{ route('cuti.show', $cuti) }}"
                                       class="px-3 py-1.5 rounded-xl {{ $cuti->canUploadScan() ? 'bg-gradient-to-r from-sky-600 to-cyan-600 text-white shadow-xs' : 'bg-sky-50 text-sky-700 border border-sky-200' }} font-bold transition-all inline-flex items-center gap-1">
                                        @if($cuti->canUploadScan())
                                            <i class="fa-solid fa-upload"></i> Upload Scan & Ajukan
                                        @else
                                            <i class="fa-solid fa-eye"></i> Detail
                                        @endif
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-14 text-center text-slate-400">
                                Belum ada data pengajuan cuti untuk filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
