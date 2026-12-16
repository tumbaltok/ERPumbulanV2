@extends('layouts.app')
@section('title', 'Ajukan MPR Baru')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div>
        <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
            <a href="{{ route('dashboard') }}" class="hover:text-sky-600 flex items-center gap-1.5">
                <i class="fa-solid fa-house text-[11px]"></i>
                <span>Dashboard</span>
            </a>
            <i class="fa-solid fa-chevron-right text-[9px]"></i>
            <a href="{{ route('mpr.index') }}" class="hover:text-sky-600">Pengajuan MPR</a>
            <i class="fa-solid fa-chevron-right text-[9px]"></i>
            <span class="text-indigo-600 dark:text-indigo-400 font-bold">Buat MPR Baru</span>
        </nav>
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-gradient-to-r from-indigo-600 to-sky-600 flex items-center justify-center text-white shadow-md shrink-0">
                <i class="fa-solid fa-boxes-packing text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tight">Pengajuan MPR (Material/Service Procurement Request)</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Buat pengajuan MPR lalu cetak untuk persetujuan fisik pimpinan terkait sebelum diunggah ke HRD.</p>
            </div>
        </div>
    </div>

    @include('mpr._form')
</div>
@endsection
