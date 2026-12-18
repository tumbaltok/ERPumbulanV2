@extends('layouts.app')
@section('title', 'Laporan & Rekap Cuti Karyawan | HRD')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                <a href="{{ route('dashboard') }}" class="hover:text-sky-600">Dashboard</a>
                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                <span class="text-sky-600 font-bold">Laporan & Export CSV</span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100">Laporan & Rekap Pengajuan Cuti Karyawan</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                Rekapitulasi transaksi cuti/ijin lintas stasiun dan unduh data siap olah format CSV (Excel).
            </p>
        </div>

        <form action="{{ route('hrd.laporan.export') }}" method="POST"
              data-pin-confirm="true"
              data-pin-title="Konfirmasi Export Data Laporan CSV"
              data-pin-subtitle="Masukkan 6 digit PIN keamanan akun HRD Anda untuk mengunduh rekap data pengajuan cuti karyawan.">
            @csrf
            @foreach(request()->only(['q', 'year', 'station_id', 'jenis_cuti_id', 'status']) as $filterKey => $filterVal)
                @if($filterVal !== null && $filterVal !== '')
                    <input type="hidden" name="{{ $filterKey }}" value="{{ $filterVal }}">
                @endif
            @endforeach
            <button type="submit"
                    class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-md shrink-0 cursor-pointer">
                <i class="fa-solid fa-file-csv text-sm"></i>
                <span>Export CSV</span>
            </button>
        </form>
    </div>

    {{-- Summary --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700">
            <span class="text-[10px] font-bold uppercase text-slate-400">Total Transaksi</span>
            <p class="text-xl font-black text-slate-800 dark:text-slate-100 mt-1">{{ $summary['total_pengajuan'] }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-emerald-200 dark:border-emerald-800">
            <span class="text-[10px] font-bold uppercase text-emerald-600">Disetujui HRD</span>
            <p class="text-xl font-black text-emerald-600 mt-1">{{ $summary['total_approved'] }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-sky-200 dark:border-sky-800">
            <span class="text-[10px] font-bold uppercase text-sky-600">Total Hari Disetujui</span>
            <p class="text-xl font-black text-sky-600 mt-1">{{ $summary['total_hari_approved'] }} H</p>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-amber-200 dark:border-amber-800">
            <span class="text-[10px] font-bold uppercase text-amber-600">Menunggu HRD</span>
            <p class="text-xl font-black text-amber-600 mt-1">{{ $summary['total_pending'] }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-rose-200 dark:border-rose-800">
            <span class="text-[10px] font-bold uppercase text-rose-600">Ditolak</span>
            <p class="text-xl font-black text-rose-600 mt-1">{{ $summary['total_rejected'] }}</p>
        </div>
    </div>

    {{-- Filter --}}
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-4 shadow-xs">
        <form action="{{ route('hrd.laporan.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Nomor / nama / NIP..."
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
                <option value="menunggu_approval_hrd" {{ $filters['status'] === 'menunggu_approval_hrd' ? 'selected' : '' }}>Menunggu HRD</option>
                <option value="approved" {{ $filters['status'] === 'approved' ? 'selected' : '' }}>Disetujui HRD</option>
                <option value="rejected" {{ $filters['status'] === 'rejected' ? 'selected' : '' }}>Ditolak</option>
            </select>
            <select name="station_id" class="px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                <option value="all">Semua Lokasi</option>
                @foreach($stations as $st)
                    <option value="{{ $st->id }}" {{ $filters['station_id'] === (string) $st->id ? 'selected' : '' }}>{{ $st->name }}</option>
                @endforeach
            </select>
            <select name="jenis_cuti_id" class="px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                <option value="all">Semua Jenis Cuti</option>
                @foreach($jenisCutis as $jc)
                    <option value="{{ $jc->id }}" {{ $filters['jenis_cuti_id'] === (string) $jc->id ? 'selected' : '' }}>{{ $jc->name_cuti }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold cursor-pointer">
                Terapkan
            </button>
        </form>
    </div>

    {{-- Tabel Rekap --}}
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-900/60 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100 dark:border-slate-700">
                        <th class="px-5 py-4">Nomor & Pemohon</th>
                        <th class="px-5 py-4">Kategori Cuti</th>
                        <th class="px-5 py-4">Periode</th>
                        <th class="px-5 py-4 text-center">Hari</th>
                        <th class="px-5 py-4 text-center">Status</th>
                        <th class="px-5 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                    @forelse($daftarPengajuan as $item)
                        <tr>
                            <td class="px-5 py-4">
                                <span class="font-mono font-bold block">{{ $item->nomor_pengajuan }}</span>
                                <span class="font-bold text-sky-700 dark:text-sky-400">{{ $item->user->name ?? '-' }}</span>
                                <span class="text-slate-400 block">{{ $item->user->station->name ?? '-' }} • {{ $item->user->schedule_label ?? '-' }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <span class="font-bold block">{{ $item->jenisCuti->name_cuti ?? '-' }}</span>
                                <span class="text-slate-500">{{ $item->subCuti->nama_sub_cuti ?? $item->alasan_cuti }}</span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                {{ optional($item->tanggal_mulai)->format('d M Y') }} – {{ optional($item->tanggal_selesai)->format('d M Y') }}
                            </td>
                            <td class="px-5 py-4 text-center font-black">{{ $item->total_hari }}</td>
                            <td class="px-5 py-4 text-center">
                                @include('cuti.partials.status-badge', ['status' => $item->status])
                            </td>
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                <div class="inline-flex gap-1.5">
                                    <a href="{{ route('hrd.cuti.show', $item) }}" class="px-2.5 py-1.5 rounded-lg bg-sky-50 text-sky-700 font-bold border border-sky-200">Detail</a>
                                    <a href="{{ route('cuti.cetak', $item) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-bold border border-slate-200">Form</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400">Belum ada transaksi pengajuan cuti untuk filter yang dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
