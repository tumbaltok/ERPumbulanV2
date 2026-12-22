@extends('layouts.app')
@section('title', 'Detail Pengajuan MPR ' . $mpr->nomor_pengajuan)

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5 mb-2">
                @include('partials.back-button', [
                    'url' => route('mpr.index'),
                    'title' => 'Kembali ke Pengajuan MPR Saya',
                    'hoverClass' => 'hover:border-indigo-400 hover:text-indigo-600',
                ])
                <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                    <a href="{{ route('mpr.index') }}" class="hover:text-sky-600">Pengajuan MPR Saya</a>
                    <i class="fa-solid fa-chevron-right text-[9px]"></i>
                    <span class="text-indigo-600 font-bold">{{ $mpr->nomor_pengajuan }}</span>
                </nav>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100">{{ $mpr->nomor_pengajuan }}</h1>
                @include('cuti.partials.status-badge', ['status' => $mpr->status, 'uploadLabel' => 'Menunggu Upload TTD Pimpinan', 'pendingLabel' => 'Menunggu Review Procurement'])
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($mpr->canEdit() && (int) $mpr->user_id === (int) auth()->id())
                <a href="{{ route('mpr.edit', $mpr) }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-800 text-xs font-bold shadow-xs">
                    <i class="fa-solid fa-pen-to-square"></i>
                    <span>Edit Formulir</span>
                </a>
            @endif
            <a href="{{ route('mpr.cetak', $mpr) }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 hover:border-indigo-400 text-slate-700 dark:text-slate-200 text-xs font-bold shadow-xs">
                <i class="fa-solid fa-print text-indigo-600"></i>
                <span>Cetak Form (Browser)</span>
            </a>
            <a href="{{ route('mpr.pdf', $mpr) }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-sky-600 hover:from-indigo-700 hover:to-sky-700 text-white text-xs font-bold shadow-md">
                <i class="fa-solid fa-file-pdf"></i>
                <span>Download PDF</span>
            </a>
        </div>
    </div>

    @include('procurement.partials.stepper', ['item' => $mpr, 'typeCode' => 'MPR'])

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 space-y-4 shadow-sm">
                <h2 class="text-sm font-black uppercase tracking-wider text-slate-700 dark:text-slate-200 border-b border-slate-100 dark:border-slate-700 pb-3">
                    Informasi Material/Service Procurement Request (MPR)
                </h2>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <dt class="text-slate-400 font-semibold">Pemohon</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $mpr->user->name }} ({{ $mpr->user->display_job_title ?: '-' }})</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Departemen</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $mpr->department }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Tanggal Pengajuan</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $mpr->tanggal_pengajuan->format('d M Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Prioritas</dt>
                        <dd class="font-bold text-indigo-600 mt-0.5">{{ $mpr->priority ?? 'Normal' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Titik Pengiriman (Delivery Point)</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $mpr->delivery_point }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Latest MPR Date</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $mpr->latest_mpr_date ? $mpr->latest_mpr_date->format('d M Y') : '-' }}</dd>
                    </div>
                    @if($mpr->dokumen_pendukung_path)
                        <div class="sm:col-span-2">
                            <dt class="text-slate-400 font-semibold">Dokumen Pendukung Pra-Cetak</dt>
                            <dd class="mt-1">
                                <a href="{{ route('mpr.download-doc', $mpr) }}" target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-700 font-bold border border-indigo-200">
                                    <i class="fa-solid fa-paperclip"></i>
                                    <span>{{ $mpr->dokumen_pendukung_original_name ?? 'Lihat Lampiran' }}</span>
                                </a>
                            </dd>
                        </div>
                    @endif
                    <div class="sm:col-span-2">
                        <dt class="text-slate-400 font-semibold">Note & Explanation / Keperluan Urgensi</dt>
                        <dd class="font-medium text-slate-700 dark:text-slate-300 mt-1 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200/60 dark:border-slate-700 whitespace-pre-line">{{ $mpr->keperluan_urgensi }}</dd>
                    </div>
                </dl>

                @if($mpr->status === 'rejected' && $mpr->catatan_penolakan)
                    <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 text-xs">
                        <strong class="text-rose-800 dark:text-rose-300 block mb-1">Alasan Penolakan Procurement ({{ $mpr->hrdValidator->name ?? 'Procurement' }}):</strong>
                        <p class="text-rose-700 dark:text-rose-200">{{ $mpr->catatan_penolakan }}</p>
                    </div>
                @endif

                @if(in_array($mpr->status, ['diproses_procurement', 'sudah_po', 'selesai', 'approved'], true))
                    <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-xs space-y-1">
                        <strong class="text-emerald-800 dark:text-emerald-300 block">
                            <i class="fa-solid fa-boxes-packing mr-1"></i>
                            Status Procurement: {{ $mpr->status_label }}
                            @if($mpr->procurementValidator || $mpr->hrdValidator)
                                — oleh {{ $mpr->procurementValidator->name ?? $mpr->hrdValidator->name }}
                            @endif
                        </strong>
                        @if($mpr->po_number)
                            <p class="font-mono font-bold text-teal-700 dark:text-teal-300">
                                Nomor PO: {{ $mpr->po_number }}
                                @if($mpr->po_issued_at)
                                    ({{ $mpr->po_issued_at->format('d M Y H:i') }})
                                @endif
                            </p>
                        @endif
                        @if($mpr->procurement_note || $mpr->catatan_hrd)
                            <p class="text-emerald-700 dark:text-emerald-200">{{ $mpr->procurement_note ?: $mpr->catatan_hrd }}</p>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Rincian Item --}}
            <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 shadow-sm space-y-4">
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Rincian Material / Jasa
                </h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-700 text-slate-500">
                                <th class="py-2.5 px-3">Item</th>
                                <th class="py-2.5 px-3">Spec / Part No.</th>
                                <th class="py-2.5 px-3 text-center">Qty</th>
                                <th class="py-2.5 px-3 text-right">Est. Harga</th>
                                <th class="py-2.5 px-3 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @foreach($mpr->details as $detail)
                                <tr>
                                    <td class="py-2.5 px-3 font-bold text-slate-800 dark:text-slate-100">{{ $detail->nama_barang }}</td>
                                    <td class="py-2.5 px-3 text-slate-500">{{ $detail->keterangan_item ?: '-' }}</td>
                                    <td class="py-2.5 px-3 text-center">{{ $detail->jumlah }} {{ $detail->satuan }}</td>
                                    <td class="py-2.5 px-3 text-right">Rp{{ number_format((float) $detail->estimasi_harga, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold text-indigo-600">Rp{{ number_format((float) $detail->total_harga, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-50 dark:bg-slate-900/70 font-black">
                                <td colspan="4" class="py-3 px-3 text-right">Estimasi Total</td>
                                <td class="py-3 px-3 text-right text-indigo-600">Rp{{ number_format($mpr->grand_total, 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        @include('procurement.partials.workflow-sidebar', [
            'item' => $mpr,
            'typeCode' => 'MPR',
            'uploadRoute' => route('mpr.upload-scan', $mpr),
            'downloadScanRoute' => route('mpr.download-scan', $mpr),
            'downloadScanForceRoute' => route('mpr.download-scan', ['mpr' => $mpr, 'download' => 1]),
            'destroyRoute' => route('mpr.destroy', $mpr),
        ])
    </div>
</div>
@endsection
