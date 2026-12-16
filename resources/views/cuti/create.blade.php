@extends('layouts.app')
@section('title', 'Form Pengajuan Cuti / Ijin')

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
                <span class="text-sky-600 dark:text-sky-400 font-bold">Form Pengajuan Cuti</span>
            </nav>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-gradient-to-r from-sky-600 to-cyan-600 flex items-center justify-center text-white shadow-md shrink-0">
                    <i class="fa-solid fa-calendar-plus text-base"></i>
                </div>
                <div>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tight">
                        Pengajuan Cuti & Ijin Kerja
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                        Lengkapi formulir permohonan awal, lalu cetak untuk tanda tangan approval atasan.
                    </p>
                </div>
            </div>
        </div>

        <a href="{{ route('cuti.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:border-sky-300 text-slate-700 dark:text-slate-200 text-xs font-bold shadow-xs">
            <i class="fa-solid fa-clock-rotate-left text-sky-500"></i>
            <span>Daftar Pengajuan</span>
        </a>
    </div>

    @include('cuti._form', [
        'actionUrl' => route('cuti.store'),
        'pengajuan' => null,
    ])
</div>
@endsection
