@extends('layouts.app')
@section('title', 'Monitoring Pengajuan Cuti Tim')

@section('content')
<div class="space-y-6">
    <div>
        <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
            <a href="{{ route('dashboard') }}" class="hover:text-sky-600">Dashboard</a>
            <i class="fa-solid fa-chevron-right text-[9px]"></i>
            <span class="text-sky-600 font-bold">Monitoring Tim</span>
        </nav>
        <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100">Monitoring Pengajuan Cuti Bawahan</h1>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
            Pantau formulir cuti karyawan yang memerlukan tanda tangan fisik atasan dan status verifikasinya di HRD.
        </p>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-900/60 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100 dark:border-slate-700">
                        <th class="px-6 py-4">Nomor & Karyawan</th>
                        <th class="px-6 py-4">Jenis Cuti</th>
                        <th class="px-6 py-4">Tanggal & Durasi</th>
                        <th class="px-6 py-4 text-center">Status</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                    @forelse($daftarPengajuan as $item)
                        <tr>
                            <td class="px-6 py-4">
                                <span class="font-mono font-bold text-slate-800 dark:text-slate-100 block">{{ $item->nomor_pengajuan }}</span>
                                <span class="font-bold text-sky-700">{{ $item->user->name }}</span>
                                <span class="text-slate-400 block">{{ $item->user->job_title }} • {{ $item->user->station->name ?? '-' }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-bold block">{{ $item->jenisCuti->name_cuti ?? '-' }}</span>
                                <span class="text-slate-500">{{ $item->subCuti->nama_sub_cuti ?? $item->alasan_cuti }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                {{ $item->tanggal_mulai->format('d M Y') }} – {{ $item->tanggal_selesai->format('d M Y') }}
                                <span class="block font-bold text-slate-700 dark:text-slate-200">{{ $item->total_hari }} Hari</span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                @include('cuti.partials.status-badge', ['status' => $item->status])
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <a href="{{ route('cuti.cetak', $item) }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold border border-slate-200">
                                    <i class="fa-solid fa-print"></i> Form
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                                Belum ada pengajuan cuti dari anggota tim Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
