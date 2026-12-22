@extends('layouts.app')
@section('title', 'Dashboard Cuti & Kepegawaian')

@section('content')
<div class="space-y-6">
    {{-- Hero Operasional --}}
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-sky-900 via-sky-800 to-cyan-800 dark:from-slate-900 dark:via-sky-950 dark:to-slate-900 text-white p-6 sm:p-7 border border-sky-700/40 shadow-lg">
        <div class="absolute -right-12 -top-12 w-52 h-52 rounded-full bg-cyan-400/15 blur-2xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="space-y-2">
                <h2 class="text-xl sm:text-2xl font-black tracking-tight text-white">
                    Selamat Datang, {{ $user->name }}
                </h2>
                <p class="text-xs sm:text-sm text-sky-100/85 max-w-2xl leading-relaxed">
                    Ajukan permohonan sesuai hak akses Anda, cetak formulir untuk tanda tangan pimpinan terkait, unggah hasil scan, dan pantau progres pemrosesan dalam satu portal terpadu.
                </p>
            </div>

            @php
                $totalQueueBadge = $hrdPendingCount + $hrdCarPendingCount + $hrdMprPendingCount;
                $queueRoute = $user->canReviewCuti()
                    ? route('hrd.cuti.index')
                    : ($user->canAccessCarReview() ? route('hrd.car.index') : route('hrd.mpr.index'));
            @endphp
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                @if($user->canSubmitCuti())
                    <a href="{{ route('cuti.create') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-sky-900 hover:bg-sky-50 font-extrabold text-xs shadow-md active:scale-95 transition-all">
                        <i class="fa-solid fa-calendar-plus text-sky-600"></i>
                        <span>Ajukan Cuti / Ijin</span>
                    </a>
                @endif
                @if($user->canSubmitCar())
                    <a href="{{ route('car.create') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-teal-500 hover:bg-teal-400 text-white font-extrabold text-xs shadow-md active:scale-95 transition-all">
                        <i class="fa-solid fa-file-invoice-dollar"></i>
                        <span>Ajukan CAR</span>
                    </a>
                @endif
                @if($user->canSubmitMpr())
                    <a href="{{ route('mpr.create') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-500 hover:bg-indigo-400 text-white font-extrabold text-xs shadow-md active:scale-95 transition-all">
                        <i class="fa-solid fa-boxes-packing"></i>
                        <span>Ajukan MPR</span>
                    </a>
                @endif
                @if($user->hasAnyReviewMenu())
                    <a href="{{ $queueRoute }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-900 font-extrabold text-xs shadow-md active:scale-95 transition-all">
                        <i class="fa-solid fa-clipboard-check"></i>
                        <span>Antrean Review ({{ $totalQueueBadge }})</span>
                    </a>
                @endif
            </div>
        </div>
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

    @if($user->canSubmitCar())
        {{-- Pengajuan CAR Terbaru --}}
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700/70 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700/80 flex items-center justify-between gap-2 bg-teal-50/50 dark:bg-slate-800">
                <div>
                    <h3 class="font-extrabold text-slate-800 dark:text-slate-100 text-sm sm:text-base">Pengajuan CAR Terbaru Anda</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Ringkasan 5 pengajuan Cash Advance Request (CAR) terakhir hingga pencairan Finance</p>
                </div>
                <a href="{{ route('car.index') }}" class="text-xs font-bold text-teal-600 hover:text-teal-700 flex items-center gap-1 shrink-0">
                    <span>Lihat Semua</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50/90 dark:bg-slate-900/60 text-slate-500 dark:text-slate-400 font-bold text-[11px] uppercase tracking-wider border-b border-slate-100 dark:border-slate-700">
                            <th class="px-6 py-3.5">Nomor &amp; Tanggal</th>
                            <th class="px-6 py-3.5">Keperluan &amp; Receiving Account</th>
                            <th class="px-6 py-3.5 text-right">Grand Total</th>
                            <th class="px-6 py-3.5 text-center">Status</th>
                            <th class="px-6 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700 text-xs">
                        @forelse($recentCars as $car)
                            <tr class="hover:bg-teal-50/30 dark:hover:bg-slate-700/40 transition-colors">
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <a href="{{ route('car.show', $car) }}" class="font-mono font-bold text-slate-800 dark:text-slate-100 hover:text-teal-600 hover:underline block">{{ $car->nomor_pengajuan }}</a>
                                    <span class="text-[11px] text-slate-500">{{ $car->tanggal_pengajuan->format('d M Y') }} • {{ $car->details->count() }} Item</span>
                                </td>
                                <td class="px-6 py-3.5">
                                    <div class="font-bold text-slate-800 dark:text-slate-100 max-w-md truncate">{{ $car->alasan_pembelian }}</div>
                                    <span class="inline-block text-[10px] font-semibold bg-slate-100 dark:bg-slate-900 text-slate-600 dark:text-slate-300 px-2 py-0.5 rounded-md border border-slate-200 dark:border-slate-700 mt-1">
                                        <i class="fa-solid fa-wallet mr-1 text-teal-600"></i>{{ $car->receiving_account }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-right whitespace-nowrap">
                                    <span class="font-black text-emerald-600 dark:text-emerald-400">
                                        Rp{{ number_format($car->grand_total, 0, ',', '.') }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-center whitespace-nowrap">
                                    @include('cuti.partials.status-badge', ['status' => $car->status, 'uploadLabel' => 'Menunggu Upload TTD Pimpinan', 'pendingLabel' => 'Menunggu Validasi Tahap 1'])
                                </td>
                                <td class="px-6 py-3.5 text-center whitespace-nowrap">
                                    @include('partials.pengajuan-actions', [
                                        'item' => $car,
                                        'showRoute' => route('car.show', $car),
                                        'cetakRoute' => route('car.cetak', $car),
                                        'uploadButtonGradient' => 'from-teal-600 to-cyan-600',
                                    ])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-slate-400">
                                    Belum ada pengajuan CAR. Gunakan tombol <strong>Ajukan CAR</strong> di atas untuk membuat permohonan pertama Anda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if($user->canSubmitMpr())
        {{-- Pengajuan MPR Terbaru --}}
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700/70 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700/80 flex items-center justify-between gap-2 bg-indigo-50/50 dark:bg-slate-800">
                <div>
                    <h3 class="font-extrabold text-slate-800 dark:text-slate-100 text-sm sm:text-base">Pengajuan MPR Terbaru Anda</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Ringkasan 5 pengajuan Material Purchase Request (MPR) terakhir hingga proses PO Procurement</p>
                </div>
                <a href="{{ route('mpr.index') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-700 flex items-center gap-1 shrink-0">
                    <span>Lihat Semua</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50/90 dark:bg-slate-900/60 text-slate-500 dark:text-slate-400 font-bold text-[11px] uppercase tracking-wider border-b border-slate-100 dark:border-slate-700">
                            <th class="px-6 py-3.5">Nomor &amp; Tanggal</th>
                            <th class="px-6 py-3.5">Departemen, Lokasi &amp; Keperluan</th>
                            <th class="px-6 py-3.5 text-center">Prioritas</th>
                            <th class="px-6 py-3.5 text-center">Status</th>
                            <th class="px-6 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700 text-xs">
                        @forelse($recentMprs as $mpr)
                            <tr class="hover:bg-indigo-50/30 dark:hover:bg-slate-700/40 transition-colors">
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <a href="{{ route('mpr.show', $mpr) }}" class="font-mono font-bold text-slate-800 dark:text-slate-100 hover:text-indigo-600 hover:underline block">{{ $mpr->nomor_pengajuan }}</a>
                                    <span class="text-[11px] text-slate-500">{{ $mpr->tanggal_pengajuan->format('d M Y') }} • {{ $mpr->details->count() }} Item</span>
                                </td>
                                <td class="px-6 py-3.5">
                                    <div class="font-bold text-slate-800 dark:text-slate-100">{{ $mpr->department }} → {{ $mpr->delivery_point }}</div>
                                    <p class="text-[11px] text-slate-500 mt-0.5 max-w-md truncate">{{ $mpr->keperluan_urgensi }}</p>
                                </td>
                                <td class="px-6 py-3.5 text-center whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-0.5 rounded-lg border text-[10px] font-black uppercase {{ $mpr->priorityBadgeClass() }}">
                                        {{ $mpr->priority ?? 'Normal' }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-center whitespace-nowrap">
                                    @include('cuti.partials.status-badge', ['status' => $mpr->status, 'uploadLabel' => 'Menunggu Upload TTD Pimpinan', 'pendingLabel' => 'Menunggu Review Procurement'])
                                    @if($mpr->po_number)
                                        <span class="block text-[10px] font-mono font-bold text-teal-600 mt-1">PO: {{ $mpr->po_number }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3.5 text-center whitespace-nowrap">
                                    @include('partials.pengajuan-actions', [
                                        'item' => $mpr,
                                        'showRoute' => route('mpr.show', $mpr),
                                        'cetakRoute' => route('mpr.cetak', $mpr),
                                        'uploadButtonGradient' => 'from-indigo-600 to-violet-600',
                                    ])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-slate-400">
                                    Belum ada pengajuan MPR. Gunakan tombol <strong>Ajukan MPR</strong> di atas untuk membuat permohonan pertama Anda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
