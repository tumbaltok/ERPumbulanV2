@extends('layouts.app')
@section('title', 'Daftar Pengajuan MPR Saya')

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
                <span class="text-indigo-600 dark:text-indigo-400 font-bold">Pengajuan MPR Saya</span>
            </nav>
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-gradient-to-r from-indigo-600 to-sky-600 flex items-center justify-center text-white shadow-md shrink-0">
                    <i class="fa-solid fa-boxes-packing text-lg"></i>
                </div>
                <div>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tight">Daftar & Status Pengajuan MPR</h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Buat Material/Service Procurement Request, cetak form untuk TTD pimpinan terkait, lalu unggah scan untuk diproses Procurement.</p>
                </div>
            </div>
        </div>

        <a href="{{ route('mpr.create') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-sky-600 hover:from-indigo-700 hover:to-sky-700 text-white text-xs font-bold shadow-md">
            <i class="fa-solid fa-plus"></i>
            <span>Ajukan MPR Baru</span>
        </a>
    </div>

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
            <p class="text-[11px] font-bold text-slate-400 uppercase">Proses Procurement</p>
            <h3 class="text-2xl font-black text-indigo-600 mt-1">{{ $summary['menunggu_hrd'] }}</h3>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
            <p class="text-[11px] font-bold text-slate-400 uppercase">Sudah di-PO / Selesai</p>
            <h3 class="text-2xl font-black text-emerald-600 mt-1">{{ $summary['approved'] }}</h3>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/90 dark:border-slate-700/70 shadow-xl shadow-slate-200/40 dark:shadow-slate-950/40 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                @php
                    $tabs = [
                        'all' => 'Semua',
                        'menunggu_upload_ttd' => 'Perlu Upload TTD',
                        'menunggu_approval_procurement' => 'Menunggu Procurement',
                        'diproses_procurement' => 'Diproses',
                        'sudah_po' => 'Sudah di-PO',
                        'selesai' => 'Selesai',
                        'rejected' => 'Ditolak',
                    ];
                @endphp
                @foreach($tabs as $key => $label)
                    <a href="{{ route('mpr.index', ['status' => $key]) }}"
                       class="px-3 py-1.5 rounded-xl font-bold transition-all {{ $statusFilter === $key ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-sky-50' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/90 dark:bg-slate-900/60 text-slate-500 dark:text-slate-400 text-[11px] font-bold uppercase tracking-wider border-b border-slate-100 dark:border-slate-700">
                        <th class="px-6 py-4">Nomor & Tanggal</th>
                        <th class="px-6 py-4">Departemen, Lokasi & Keperluan</th>
                        <th class="px-6 py-4 text-center">Prioritas</th>
                        <th class="px-6 py-4 text-center">Status</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700 text-xs">
                    @forelse($daftarMpr as $item)
                        <tr class="hover:bg-sky-50/40 dark:hover:bg-slate-700/40 transition-colors">
                            <td class="px-6 py-4 align-middle whitespace-nowrap">
                                <a href="{{ route('mpr.show', $item) }}" class="font-mono font-bold text-slate-800 dark:text-slate-100 hover:text-indigo-600 hover:underline block">{{ $item->nomor_pengajuan }}</a>
                                <span class="text-[11px] text-slate-500">
                                    {{ $item->tanggal_pengajuan->format('d M Y') }} • {{ $item->details->count() }} Item
                                </span>
                            </td>
                            <td class="px-6 py-4 align-middle">
                                <div class="font-bold text-slate-800 dark:text-slate-100">{{ $item->department }} → {{ $item->delivery_point }}</div>
                                <p class="text-[11px] text-slate-500 mt-0.5 max-w-md truncate">{{ $item->keperluan_urgensi }}</p>
                            </td>
                            <td class="px-6 py-4 align-middle text-center whitespace-nowrap">
                                <span class="inline-block px-2.5 py-0.5 rounded-lg border text-[10px] font-black uppercase {{ $item->priorityBadgeClass() }}">
                                    {{ $item->priority ?? 'Normal' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 align-middle text-center whitespace-nowrap">
                                @include('cuti.partials.status-badge', ['status' => $item->status, 'uploadLabel' => 'Menunggu Upload TTD Pimpinan', 'pendingLabel' => 'Menunggu Review Procurement'])
                                @if($item->po_number)
                                    <span class="block text-[10px] font-mono font-bold text-teal-600 mt-1">PO: {{ $item->po_number }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 align-middle text-center whitespace-nowrap">
                                @include('partials.pengajuan-actions', [
                                    'item' => $item,
                                    'showRoute' => route('mpr.show', $item),
                                    'cetakRoute' => route('mpr.cetak', $item),
                                    'uploadButtonGradient' => 'from-indigo-600 to-sky-600',
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-14 text-center text-slate-400">
                                <i class="fa-solid fa-boxes-packing text-3xl mb-2 block text-slate-300"></i>
                                Belum ada pengajuan MPR. Klik <strong>Ajukan MPR Baru</strong> untuk membuat permohonan pertama.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
