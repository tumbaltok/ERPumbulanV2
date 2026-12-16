@extends('layouts.app')
@section('title', 'Edit MPR - ' . $mpr->nomor_pengajuan)

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div>
        <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
            <a href="{{ route('mpr.index') }}" class="hover:text-sky-600">Pengajuan MPR</a>
            <i class="fa-solid fa-chevron-right text-[9px]"></i>
            <a href="{{ route('mpr.show', $mpr) }}" class="hover:text-sky-600">{{ $mpr->nomor_pengajuan }}</a>
            <i class="fa-solid fa-chevron-right text-[9px]"></i>
            <span class="text-indigo-600 font-bold">Edit</span>
        </nav>
        <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tight">
            {{ $mpr->status === 'rejected' ? 'Revisi' : 'Edit' }} Formulir MPR — {{ $mpr->nomor_pengajuan }}
        </h1>
    </div>

    @include('partials.rejected-revision-alert', ['item' => $mpr, 'typeLabel' => 'MPR'])

    @include('mpr._form')
</div>
@endsection
