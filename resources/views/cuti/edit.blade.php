@extends('layouts.app')
@section('title', 'Edit Pengajuan Cuti ' . $pengajuan->nomor_pengajuan)

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                <a href="{{ route('cuti.index') }}" class="hover:text-sky-600">Pengajuan Saya</a>
                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                <a href="{{ route('cuti.show', $pengajuan) }}" class="hover:text-sky-600">{{ $pengajuan->nomor_pengajuan }}</a>
                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                <span class="text-sky-600 dark:text-sky-400 font-bold">Ubah Pengajuan</span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tight">
                {{ $pengajuan->status === 'rejected' ? 'Revisi' : 'Edit' }} Formulir Cuti {{ $pengajuan->nomor_pengajuan }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                Perbarui tanggal, kategori, atau alasan sebelum formulir dicetak ulang untuk tanda tangan atasan.
            </p>
        </div>

        <a href="{{ route('cuti.show', $pengajuan) }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:border-sky-300 text-slate-700 dark:text-slate-200 text-xs font-bold shadow-xs">
            <i class="fa-solid fa-arrow-left text-sky-500"></i>
            <span>Kembali ke Detail</span>
        </a>
    </div>

    @include('partials.rejected-revision-alert', ['item' => $pengajuan, 'typeLabel' => 'Cuti'])

    @include('cuti._form', [
        'actionUrl' => route('cuti.update', $pengajuan),
        'pengajuan' => $pengajuan,
    ])
</div>
@endsection
