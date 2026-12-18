@extends('layouts.app')
@section('title', 'Dashboard Cuti & Kepegawaian')

@section('content')
<div class="space-y-6">
    {{-- Hero Operasional --}}
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-sky-900 via-sky-800 to-cyan-800 dark:from-slate-900 dark:via-sky-950 dark:to-slate-900 text-white p-6 sm:p-7 border border-sky-700/40 shadow-lg">
        <div class="absolute -right-12 -top-12 w-52 h-52 rounded-full bg-cyan-400/15 blur-2xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/15 border border-white/20 text-cyan-100">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>{{ $user->station->name ?? 'PT META Adhya Tirta Umbulan' }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/10 border border-white/15 text-sky-100">
                        <i class="fa-solid fa-briefcase text-[10px] text-cyan-300"></i>
                        <span>{{ $user->display_job_title ?: ($user->role->role_name ?? 'Karyawan') }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-500/20 border border-emerald-300/30 text-emerald-100">
                        <i class="fa-solid fa-user-shield text-[10px]"></i>
                        <span>Role: {{ $user->role->role_name ?? 'Karyawan' }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/15 border border-white/25 text-white">
                        <span class="w-2 h-2 rounded-full {{ $workingStatus['dot_class'] ?? 'bg-slate-300' }}"></span>
                        <span>{{ $workingStatus['status_code'] ?? 'OFF' }} • {{ $workingStatus['shift_name'] ?? '-' }}</span>
                    </span>
                </div>
                <h2 class="text-xl sm:text-2xl font-black tracking-tight text-white">
                    Selamat Datang, {{ $user->name }}
                </h2>
                <p class="text-xs sm:text-sm text-sky-100/85 max-w-2xl leading-relaxed">
                    Ajukan permohonan cuti/ijin, cetak formulir untuk tanda tangan atasan, unggah hasil scan bertanda tangan, dan pantau status verifikasi Staff HRD dalam satu portal terpadu.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('cuti.create') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-sky-900 hover:bg-sky-50 font-extrabold text-xs shadow-md active:scale-95 transition-all">
                    <i class="fa-solid fa-calendar-plus text-sky-600"></i>
                    <span>Ajukan Cuti / Ijin</span>
                </a>
                <a href="{{ route('car.create') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-teal-500 hover:bg-teal-400 text-white font-extrabold text-xs shadow-md active:scale-95 transition-all">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                    <span>Ajukan CAR</span>
                </a>
                <a href="{{ route('mpr.create') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-500 hover:bg-indigo-400 text-white font-extrabold text-xs shadow-md active:scale-95 transition-all">
                    <i class="fa-solid fa-boxes-packing"></i>
                    <span>Ajukan MPR</span>
                </a>
                @if($user->isHrd())
                    <a href="{{ route('hrd.cuti.index') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-900 font-extrabold text-xs shadow-md active:scale-95 transition-all">
                        <i class="fa-solid fa-clipboard-check"></i>
                        <span>Antrean HRD ({{ $hrdPendingCount + $hrdCarPendingCount + $hrdMprPendingCount }})</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Status Operasional & Jadwal Kerja Hari Ini --}}
    <div class="bg-white dark:bg-slate-800/90 rounded-3xl border border-slate-200/80 dark:border-slate-700/70 p-5 shadow-xs space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-start gap-3.5">
                <div class="w-11 h-11 rounded-2xl {{ ($workingStatus['is_on'] ?? false) ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400' : 'bg-slate-100 text-slate-600 dark:bg-slate-900 dark:text-slate-300' }} flex items-center justify-center shrink-0 border border-slate-200/70 dark:border-slate-700">
                    <i class="fa-solid {{ $user->isRoster() ? 'fa-arrows-spin' : 'fa-business-time' }} text-lg"></i>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-sm font-extrabold text-slate-800 dark:text-slate-100">Status & Jadwal Kerja Hari Ini</h3>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold border {{ $workingStatus['badge_class'] ?? '' }}">
                            <span class="w-2 h-2 rounded-full {{ $workingStatus['dot_class'] ?? 'bg-slate-400' }}"></span>
                            <span>{{ $workingStatus['label'] ?? '-' }}</span>
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Pola Jadwal: <strong>{{ $user->schedule_label }}</strong> •
                        Shift Hari Ini: <strong>{{ $todaySchedule['shift_name'] ?? '-' }}</strong>
                        @if(!empty($todaySchedule['scheduled_in']) && !empty($todaySchedule['scheduled_out']))
                            ({{ substr($todaySchedule['scheduled_in'], 0, 5) }} – {{ substr($todaySchedule['scheduled_out'], 0, 5) }} WIB)
                        @endif
                        @if(!empty($todaySchedule['holiday_name']))
                            <span class="text-rose-600 dark:text-rose-400 font-bold">• Libur: {{ $todaySchedule['holiday_name'] }}</span>
                        @endif
                    </p>
                </div>
            </div>
            <a href="{{ route('profile.edit') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-900 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold border border-slate-200 dark:border-slate-700 shrink-0">
                <i class="fa-solid fa-sliders text-sky-600"></i>
                <span>Atur Jadwal Kerja</span>
            </a>
        </div>

        @if($user->isRoster() && !empty($rosterPreview))
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-100 dark:border-slate-700/70">
                @foreach($rosterPreview as $idx => $slot)
                    @php
                        $slotColor = match ($slot['shift_type'] ?? '') {
                            'pagi' => 'bg-amber-50/80 border-amber-200 text-amber-900 dark:bg-amber-950/30 dark:border-amber-800 dark:text-amber-200',
                            'malam' => 'bg-indigo-50/80 border-indigo-200 text-indigo-900 dark:bg-indigo-950/30 dark:border-indigo-800 dark:text-indigo-200',
                            default => 'bg-slate-100/80 border-slate-200 text-slate-700 dark:bg-slate-900/60 dark:border-slate-700 dark:text-slate-300',
                        };
                        $slotTitles = ['Minggu Berjalan', 'Minggu Depan', '2 Minggu Mendatang'];
                    @endphp
                    <div class="p-3 rounded-2xl border {{ $slotColor }} text-xs">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold">{{ $slotTitles[$idx] ?? 'Periode' }}</span>
                            <span class="text-[10px] opacity-80">{{ $slot['periode'] }}</span>
                        </div>
                        <p class="font-extrabold text-sm">{{ $slot['shift_name'] }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Banner Alur Bisnis 5 Langkah --}}
    <div class="bg-white dark:bg-slate-800/90 rounded-3xl border border-slate-200/80 dark:border-slate-700/70 p-5 shadow-xs">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300 flex items-center gap-2">
                <i class="fa-solid fa-route text-sky-600"></i>
                <span>Alur Pengajuan & Persetujuan Cuti / Ijin</span>
            </h3>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-5 gap-3 text-xs">
            <div class="p-3 rounded-2xl bg-sky-50/70 dark:bg-sky-950/30 border border-sky-200/70 dark:border-sky-800/60">
                <span class="inline-flex w-6 h-6 rounded-full bg-sky-600 text-white font-black text-[11px] items-center justify-center mb-1.5">1</span>
                <p class="font-bold text-slate-800 dark:text-slate-100">Input Pengajuan</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Isi jenis cuti, tanggal, & alasan</p>
            </div>
            <div class="p-3 rounded-2xl bg-sky-50/70 dark:bg-sky-950/30 border border-sky-200/70 dark:border-sky-800/60">
                <span class="inline-flex w-6 h-6 rounded-full bg-sky-600 text-white font-black text-[11px] items-center justify-center mb-1.5">2</span>
                <p class="font-bold text-slate-800 dark:text-slate-100">Cetak Form</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Cetak PDF / Print formulir resmi</p>
            </div>
            <div class="p-3 rounded-2xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-800/60">
                <span class="inline-flex w-6 h-6 rounded-full bg-amber-500 text-white font-black text-[11px] items-center justify-center mb-1.5">3</span>
                <p class="font-bold text-slate-800 dark:text-slate-100">TTD Fisik Atasan</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Minta tanda tangan approval atasan</p>
            </div>
            <div class="p-3 rounded-2xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200/70 dark:border-indigo-800/60">
                <span class="inline-flex w-6 h-6 rounded-full bg-indigo-600 text-white font-black text-[11px] items-center justify-center mb-1.5">4</span>
                <p class="font-bold text-slate-800 dark:text-slate-100">Upload & Ajukan HRD</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Unggah scan TTD lalu klik Ajukan</p>
            </div>
            <div class="p-3 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800/60">
                <span class="inline-flex w-6 h-6 rounded-full bg-emerald-600 text-white font-black text-[11px] items-center justify-center mb-1.5">5</span>
                <p class="font-bold text-slate-800 dark:text-slate-100">Verifikasi HRD</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">HRD approve & potong saldo aman</p>
            </div>
        </div>
    </div>

    {{-- Statistik Saldo & Pengajuan --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-800/90 p-5 rounded-2xl border border-slate-200/70 dark:border-slate-700/60 shadow-xs flex items-center space-x-4">
            <div class="p-3 bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 rounded-xl">
                <i class="fa-solid fa-calendar-days text-xl w-6 text-center"></i>
            </div>
            <div>
                <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Total Sisa Cuti</p>
                <h3 class="text-2xl font-black text-slate-800 dark:text-slate-100 mt-0.5">{{ $stats['total_sisa_cuti'] }} Hari</h3>
                <p class="text-[10px] text-slate-500 mt-0.5">
                    Thn Lalu: {{ $stats['sisa_tahun_lalu'] }} H
                    ({{ $stats['carry_over_active'] ? 's.d. ' . $stats['carry_over_max_month_name'] : 'hangus lewat ' . $stats['carry_over_max_month_name'] }})
                    • Thn {{ $stats['tahun_kuota'] }}: {{ $stats['sisa_tahun_berjalan'] }} H
                </p>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800/90 p-5 rounded-2xl border border-slate-200/70 dark:border-slate-700/60 shadow-xs flex items-center space-x-4">
            <div class="p-3 bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 rounded-xl">
                <i class="fa-solid fa-file-arrow-up text-xl w-6 text-center"></i>
            </div>
            <div>
                <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Perlu Upload TTD</p>
                <h3 class="text-2xl font-black text-amber-600 dark:text-amber-400 mt-0.5">{{ $stats['menunggu_upload_ttd'] }}</h3>
                <p class="text-[10px] text-slate-500 mt-0.5">Menunggu scan bertanda tangan</p>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800/90 p-5 rounded-2xl border border-slate-200/70 dark:border-slate-700/60 shadow-xs flex items-center space-x-4">
            <div class="p-3 bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 rounded-xl">
                <i class="fa-solid fa-hourglass-half text-xl w-6 text-center"></i>
            </div>
            <div>
                <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Menunggu HRD</p>
                <h3 class="text-2xl font-black text-indigo-600 dark:text-indigo-400 mt-0.5">{{ $stats['menunggu_approval_hrd'] }}</h3>
                <p class="text-[10px] text-slate-500 mt-0.5">Dalam verifikasi Staff HRD</p>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800/90 p-5 rounded-2xl border border-slate-200/70 dark:border-slate-700/60 shadow-xs flex items-center space-x-4">
            <div class="p-3 bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 rounded-xl">
                <i class="fa-solid fa-circle-check text-xl w-6 text-center"></i>
            </div>
            <div>
                <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Disetujui HRD</p>
                <h3 class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-0.5">{{ $stats['disetujui'] }}</h3>
                <p class="text-[10px] text-slate-500 mt-0.5">Ditolak: {{ $stats['ditolak'] }} Pengajuan</p>
            </div>
        </div>
    </div>

    {{-- Pengajuan Terbaru --}}
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700/70 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700/80 flex items-center justify-between bg-sky-50/50 dark:bg-slate-800">
            <div>
                <h3 class="font-extrabold text-slate-800 dark:text-slate-100 text-sm sm:text-base">Pengajuan Cuti Terbaru Anda</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Ringkasan 5 permohonan cuti/ijin terakhir</p>
            </div>
            <a href="{{ route('cuti.index') }}" class="text-xs font-bold text-sky-600 hover:text-sky-700 flex items-center gap-1">
                <span>Lihat Semua</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50/90 dark:bg-slate-900/60 text-slate-500 dark:text-slate-400 font-bold text-[11px] uppercase tracking-wider border-b border-slate-100 dark:border-slate-700">
                        <th class="px-6 py-3.5">Nomor</th>
                        <th class="px-6 py-3.5">Jenis Cuti</th>
                        <th class="px-6 py-3.5">Tanggal</th>
                        <th class="px-6 py-3.5 text-center">Durasi</th>
                        <th class="px-6 py-3.5 text-center">Status</th>
                        <th class="px-6 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700 text-xs">
                    @forelse($recentPengajuan as $item)
                        <tr class="hover:bg-sky-50/40 dark:hover:bg-slate-700/40 transition-colors">
                            <td class="px-6 py-3.5 font-mono font-bold text-slate-700 dark:text-slate-200">{{ $item->nomor_pengajuan }}</td>
                            <td class="px-6 py-3.5">
                                <span class="font-bold text-slate-800 dark:text-slate-100 block">{{ $item->jenisCuti->name_cuti ?? '-' }}</span>
                                @if($item->subCuti)
                                    <span class="text-[11px] text-sky-600 dark:text-sky-400">{{ $item->subCuti->nama_sub_cuti }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-3.5 text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                {{ $item->tanggal_mulai->format('d M Y') }} – {{ $item->tanggal_selesai->format('d M Y') }}
                            </td>
                            <td class="px-6 py-3.5 text-center font-bold">{{ $item->total_hari }} Hari</td>
                            <td class="px-6 py-3.5 text-center">
                                @include('cuti.partials.status-badge', ['status' => $item->status])
                            </td>
                            <td class="px-6 py-3.5 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('cuti.show', $item) }}" class="px-2.5 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 font-bold border border-sky-200 transition-all">
                                        Detail
                                    </a>
                                    <a href="{{ route('cuti.cetak', $item) }}" target="_blank" class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold border border-slate-200 transition-all">
                                        <i class="fa-solid fa-print"></i> Cetak
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-slate-400">
                                Belum ada pengajuan cuti. Klik <strong>Ajukan Cuti / Ijin</strong> untuk membuat permohonan pertama Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pengajuan CAR & MPR Terbaru --}}
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700/70 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800">
            <div>
                <h3 class="font-extrabold text-slate-800 dark:text-slate-100 text-sm sm:text-base">Pengajuan CAR &amp; MPR Terbaru Anda</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Formulir CAR &amp; MPR siap cetak TTD pimpinan, upload scan, dan review HRD</p>
            </div>
            <div class="flex items-center gap-3 text-xs font-bold">
                <a href="{{ route('car.index') }}" class="text-teal-600 hover:underline">Daftar CAR</a>
                <span class="text-slate-300">|</span>
                <a href="{{ route('mpr.index') }}" class="text-indigo-600 hover:underline">Daftar MPR</a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50/90 dark:bg-slate-900/60 text-slate-500 dark:text-slate-400 font-bold text-[11px] uppercase tracking-wider border-b border-slate-100 dark:border-slate-700">
                        <th class="px-6 py-3.5">Jenis</th>
                        <th class="px-6 py-3.5">Nomor Dokumen</th>
                        <th class="px-6 py-3.5">Tanggal</th>
                        <th class="px-6 py-3.5 text-center">Status</th>
                        <th class="px-6 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700 text-xs">
                    @forelse($recentProcurements as $proc)
                        @php
                            $isCarRow = $proc->tipe === 'CAR';
                            $showLink = $isCarRow ? route('car.show', $proc->id) : route('mpr.show', $proc->id);
                            $cetakLink = $isCarRow ? route('car.cetak', $proc->id) : route('mpr.cetak', $proc->id);
                        @endphp
                        <tr class="hover:bg-sky-50/40 dark:hover:bg-slate-700/40 transition-colors">
                            <td class="px-6 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-black {{ $isCarRow ? 'bg-teal-100 text-teal-800' : 'bg-indigo-100 text-indigo-800' }}">
                                    {{ $proc->tipe }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 font-mono font-bold text-slate-800 dark:text-slate-100">{{ $proc->nomor_pengajuan }}</td>
                            <td class="px-6 py-3.5 text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $proc->tanggal_pengajuan->format('d M Y') }}</td>
                            <td class="px-6 py-3.5 text-center">
                                @include('cuti.partials.status-badge', ['status' => $proc->status, 'uploadLabel' => 'Menunggu Upload TTD Pimpinan'])
                            </td>
                            <td class="px-6 py-3.5 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ $showLink }}" class="px-2.5 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 font-bold border border-sky-200">
                                        Detail
                                    </a>
                                    <a href="{{ $cetakLink }}" target="_blank" class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold border border-slate-200">
                                        <i class="fa-solid fa-print"></i> Cetak
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-slate-400">
                                Belum ada pengajuan CAR atau MPR. Gunakan tombol <strong>Ajukan CAR</strong> / <strong>Ajukan MPR</strong> di atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
