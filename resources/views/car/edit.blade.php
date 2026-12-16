@extends('layouts.app')
@section('title', 'Edit CAR - ' . $car->nomor_pengajuan)

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div>
        <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
            <a href="{{ route('car.index') }}" class="hover:text-sky-600">Pengajuan CAR</a>
            <i class="fa-solid fa-chevron-right text-[9px]"></i>
            <a href="{{ route('car.show', $car) }}" class="hover:text-sky-600">{{ $car->nomor_pengajuan }}</a>
            <i class="fa-solid fa-chevron-right text-[9px]"></i>
            <span class="text-teal-600 font-bold">Edit</span>
        </nav>
        <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tight">
            {{ $car->status === 'rejected' ? 'Revisi' : 'Edit' }} Formulir CAR — {{ $car->nomor_pengajuan }}
        </h1>
    </div>

    @include('partials.rejected-revision-alert', ['item' => $car, 'typeLabel' => 'CAR'])

    @include('car._form')
</div>
@endsection
