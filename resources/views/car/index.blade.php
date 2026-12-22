@extends('layouts.app')
@section('title', 'Daftar Pengajuan CAR Saya')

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
                <span class="text-sky-600 dark:text-sky-400 font-bold">Pengajuan CAR Saya</span>
            </nav>
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-gradient-to-r from-teal-600 to-cyan-600 flex items-center justify-center text-white shadow-md shrink-0">
                    <i class="fa-solid fa-file-invoice-dollar text-lg"></i>
                </div>
                <div>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tight">Daftar & Status Pengajuan CAR</h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Buat Cash Advance Request, cetak form untuk TTD pimpinan terkait, unggah scan validasi, lalu pantau pencairan oleh Finance.</p>
                </div>
            </div>
        </div>

        <a href="{{ route('car.create') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-teal-600 to-cyan-600 hover:from-teal-700 hover:to-cyan-700 text-white text-xs font-bold shadow-md">
            <i class="fa-solid fa-plus"></i>
            <span>Ajukan CAR Baru</span>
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
            <p class="text-[11px] font-bold text-slate-400 uppercase">Sedang Diproses</p>
            <h3 class="text-2xl font-black text-indigo-600 mt-1">{{ $summary['menunggu_hrd'] }}</h3>
        </div>
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-slate-200/80 dark:border-slate-700">
            <p class="text-[11px] font-bold text-slate-400 uppercase">Dana Dicairkan</p>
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
                        'menunggu_approval_hrd' => 'Validasi Tahap 1',
                        'menunggu_pencairan_finance' => 'Antrean Finance',
                        'dicairkan' => 'Dana Dicairkan',
                        'rejected' => 'Ditolak',
                    ];
                @endphp
                @foreach($tabs as $key => $label)
                    <a href="{{ route('car.index', ['status' => $key]) }}"
                       class="px-3 py-1.5 rounded-xl font-bold transition-all {{ $statusFilter === $key ? 'bg-teal-600 text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-sky-50' }}">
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
                        <th class="px-6 py-4">Keperluan &amp; Receiving Account</th>
                        <th class="px-6 py-4 text-right">Grand Total</th>
                        <th class="px-6 py-4 text-center">Status</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700 text-xs">
                    @forelse($daftarCar as $item)
                        <tr class="hover:bg-sky-50/40 dark:hover:bg-slate-700/40 transition-colors">
                            <td class="px-6 py-4 align-middle whitespace-nowrap">
                                <a href="{{ route('car.show', $item) }}" class="font-mono font-bold text-slate-800 dark:text-slate-100 hover:text-teal-600 hover:underline block">{{ $item->nomor_pengajuan }}</a>
                                <span class="text-[11px] text-slate-500">
                                    {{ $item->tanggal_pengajuan->format('d M Y') }} • {{ $item->details->count() }} Item
                                </span>
                            </td>
                            <td class="px-6 py-4 align-middle">
                                <div class="font-bold text-slate-800 dark:text-slate-100 max-w-md truncate">{{ $item->alasan_pembelian }}</div>
                                <span class="inline-block text-[10px] font-semibold bg-slate-100 dark:bg-slate-900 text-slate-600 dark:text-slate-300 px-2 py-0.5 rounded-md border border-slate-200 dark:border-slate-700 mt-1">
                                    <i class="fa-solid fa-wallet mr-1 text-teal-600"></i>{{ $item->receiving_account }}
                                </span>
                            </td>
                            <td class="px-6 py-4 align-middle text-right whitespace-nowrap">
                                <span class="font-black text-emerald-600 dark:text-emerald-400">
                                    Rp{{ number_format($item->grand_total, 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="px-6 py-4 align-middle text-center whitespace-nowrap">
                                @include('cuti.partials.status-badge', ['status' => $item->status, 'uploadLabel' => 'Menunggu Upload TTD Pimpinan', 'pendingLabel' => 'Menunggu Validasi Tahap 1'])
                            </td>
                            <td class="px-6 py-4 align-middle text-center whitespace-nowrap">
                                @include('partials.pengajuan-actions', [
                                    'item' => $item,
                                    'showRoute' => route('car.show', $item),
                                    'cetakRoute' => route('car.cetak', $item),
                                    'uploadButtonGradient' => 'from-teal-600 to-cyan-600',
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-14 text-center text-slate-400">
                                <i class="fa-solid fa-file-circle-plus text-3xl mb-2 block text-slate-300"></i>
                                Belum ada pengajuan CAR. Klik <strong>Ajukan CAR Baru</strong> untuk membuat permohonan pertama.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
