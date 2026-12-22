@extends('layouts.app')
@section('title', 'Pengaturan Alur Traffic | Administrator')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                <a href="{{ route('dashboard') }}" class="hover:text-sky-600">Dashboard</a>
                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                <span class="text-violet-600 font-bold">Pengaturan Alur Traffic</span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100">Pengaturan Alur Traffic Approval &amp; Pencairan</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                Halaman khusus Role 4 (Administrator) untuk mengarahkan tujuan antrean &amp; notifikasi CUTI, CAR (Tahap 1 &amp; Finance), serta MPR (Procurement). Role 4 tetap memiliki akses penuh pada seluruh tahap.
            </p>
        </div>

        <a href="{{ route('admin.accounts.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:border-amber-300 text-xs font-bold text-slate-700 dark:text-slate-200 shadow-xs shrink-0">
            <i class="fa-solid fa-user-shield text-amber-500"></i>
            <span>Settingan Akun Karyawan</span>
        </a>
    </div>

    <form action="{{ route('admin.traffic.update') }}" method="POST"
          data-pin-confirm="true"
          data-pin-title="Konfirmasi Pengaturan Alur Traffic"
          data-pin-subtitle="Masukkan 6 digit PIN keamanan Administrator Anda untuk menyimpan aturan routing alur CUTI, CAR, dan MPR."
          class="space-y-5">
        @csrf
        @method('PUT')

        @foreach($rules as $rule)
            @php
                $badgeStyle = match ($rule->module) {
                    'CUTI' => 'bg-sky-100 text-sky-800 border-sky-200',
                    'CAR' => 'bg-teal-100 text-teal-800 border-teal-200',
                    default => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                };
            @endphp
            <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 dark:border-slate-700 pb-3">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-black border {{ $badgeStyle }}">
                                {{ $rule->module }} • Tahap {{ $rule->stage_order }}
                            </span>
                            <h2 class="text-sm sm:text-base font-black text-slate-800 dark:text-slate-100">
                                {{ $rule->stage_label }}
                            </h2>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $rule->description }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                            Target Role Tujuan <span class="text-rose-500">*</span>
                        </label>
                        <select name="rules[{{ $rule->stage_code }}][target_role_id]" required
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 font-bold">
                            @foreach($reviewerRoles as $role)
                                <option value="{{ $role->id }}" {{ (int) old("rules.{$rule->stage_code}.target_role_id", $rule->target_role_id) === (int) $role->id ? 'selected' : '' }}>
                                    {{ $role->role_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                            Target User / PIC Spesifik (Opsional)
                        </label>
                        <select name="rules[{{ $rule->stage_code }}][target_user_id]"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                            <option value="">-- Semua User Aktif pada Role Terpilih --</option>
                            @foreach($activeUsers as $u)
                                <option value="{{ $u->id }}" {{ (string) old("rules.{$rule->stage_code}.target_user_id", (string) $rule->target_user_id) === (string) $u->id ? 'selected' : '' }}>
                                    {{ $u->name }} ({{ $u->role->role_name ?? '-' }} • {{ $u->display_job_title ?: $u->nik }})
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">
                            Jika dipilih PIC tertentu, antrean &amp; notifikasi tahap ini diarahkan khusus ke user tersebut (Role 4 tetap punya akses penuh).
                        </p>
                    </div>
                </div>
            </div>
        @endforeach

        <div class="flex justify-end">
            <button type="submit"
                    class="px-6 py-3 rounded-2xl bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white text-xs sm:text-sm font-extrabold shadow-lg cursor-pointer flex items-center gap-2">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Simpan Pengaturan Alur Traffic</span>
            </button>
        </div>
    </form>
</div>
@endsection
