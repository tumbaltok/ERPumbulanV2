@extends('layouts.app')
@section('title', 'Detail Pengajuan CAR ' . $car->nomor_pengajuan)

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5 mb-2">
                @include('partials.back-button', [
                    'url' => route('car.index'),
                    'title' => 'Kembali ke Pengajuan CAR Saya',
                    'hoverClass' => 'hover:border-teal-400 hover:text-teal-600',
                ])
                <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                    <a href="{{ route('car.index') }}" class="hover:text-sky-600">Pengajuan CAR Saya</a>
                    <i class="fa-solid fa-chevron-right text-[9px]"></i>
                    <span class="text-teal-600 font-bold">{{ $car->nomor_pengajuan }}</span>
                </nav>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100">{{ $car->nomor_pengajuan }}</h1>
                @include('cuti.partials.status-badge', ['status' => $car->status, 'uploadLabel' => 'Menunggu Upload TTD Pimpinan', 'pendingLabel' => 'Menunggu Validasi Tahap 1'])
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($car->canEdit() && (int) $car->user_id === (int) auth()->id())
                <a href="{{ route('car.edit', $car) }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-800 text-xs font-bold shadow-xs">
                    <i class="fa-solid fa-pen-to-square"></i>
                    <span>Edit Formulir</span>
                </a>
            @endif
            <a href="{{ route('car.cetak', $car) }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 hover:border-teal-400 text-slate-700 dark:text-slate-200 text-xs font-bold shadow-xs">
                <i class="fa-solid fa-print text-teal-600"></i>
                <span>Cetak Form (Browser)</span>
            </a>
            <a href="{{ route('car.pdf', $car) }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-teal-600 to-cyan-600 hover:from-teal-700 hover:to-cyan-700 text-white text-xs font-bold shadow-md">
                <i class="fa-solid fa-file-pdf"></i>
                <span>Download PDF</span>
            </a>
        </div>
    </div>

    @include('procurement.partials.stepper', ['item' => $car, 'typeCode' => 'CAR'])

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 space-y-4 shadow-sm">
                <h2 class="text-sm font-black uppercase tracking-wider text-slate-700 dark:text-slate-200 border-b border-slate-100 dark:border-slate-700 pb-3">
                    Informasi Cash Advance Request (CAR)
                </h2>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <dt class="text-slate-400 font-semibold">Pemohon</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $car->user->name }} ({{ $car->user->display_job_title ?: '-' }})</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Penempatan Kerja</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $car->user->station->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Tanggal Pengajuan</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $car->tanggal_pengajuan->format('d M Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Priority</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $car->priority ?? '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-slate-400 font-semibold">Receiving Account</dt>
                        <dd class="font-bold text-teal-700 dark:text-teal-400 mt-0.5">{{ $car->receiving_account }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-slate-400 font-semibold">Alasan Pembelian / Urgensi</dt>
                        <dd class="font-medium text-slate-700 dark:text-slate-300 mt-1 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200/60 dark:border-slate-700">
                            {{ $car->alasan_pembelian }}
                        </dd>
                    </div>
                    @if($car->note_explanation)
                        <div class="sm:col-span-2">
                            <dt class="text-slate-400 font-semibold">Note & Explanation</dt>
                            <dd class="font-medium text-slate-700 dark:text-slate-300 mt-1 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200/60 dark:border-slate-700">
                                {{ $car->note_explanation }}
                            </dd>
                        </div>
                    @endif
                </dl>

                @if($car->status === 'rejected' && $car->catatan_penolakan)
                    <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 text-xs">
                        <strong class="text-rose-800 dark:text-rose-300 block mb-1">Alasan Penolakan ({{ $car->hrdValidator->name ?? 'Petugas Pemeriksa' }}):</strong>
                        <p class="text-rose-700 dark:text-rose-200">{{ $car->catatan_penolakan }}</p>
                    </div>
                @endif

                @if($car->known_at)
                    <div class="p-4 rounded-2xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800 text-xs space-y-1">
                        <strong class="text-sky-800 dark:text-sky-300 block">
                            <i class="fa-solid fa-stamp mr-1"></i>
                            Diketahui oleh {{ $car->knownBy->name ?? ($car->hrdValidator->name ?? 'Admin HRD') }} pada {{ $car->known_at->format('d M Y H:i') }}
                        </strong>
                        @if($car->assignedFinance)
                            <p class="text-sky-700 dark:text-sky-200">Tujuan Pencairan Finance: <strong>{{ $car->assignedFinance->name }}</strong></p>
                        @endif
                        @if($car->known_note || $car->catatan_hrd)
                            <p class="text-sky-700 dark:text-sky-200">{{ $car->known_note ?: $car->catatan_hrd }}</p>
                        @endif
                    </div>
                @endif

                @if(in_array($car->status, ['dicairkan', 'approved'], true))
                    <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-xs space-y-1">
                        <strong class="text-emerald-800 dark:text-emerald-300 block">
                            <i class="fa-solid fa-circle-check mr-1"></i>
                            Dana CAR Dicairkan oleh {{ $car->financeValidator->name ?? ($car->hrdValidator->name ?? 'Finance') }} pada {{ optional($car->finance_disbursed_at ?? $car->hrd_approved_at)->format('d M Y H:i') }}
                        </strong>
                        <p class="text-emerald-700 dark:text-emerald-200">
                            {{ $car->finance_note ?: ($car->catatan_hrd ?: 'Dana CAR telah diproses dan dikirimkan ke rekening tujuan.') }}
                        </p>
                    </div>
                @endif
            </div>

            {{-- Rincian Item --}}
            <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 shadow-sm space-y-4">
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Rincian Barang & Estimasi Biaya
                </h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-700 text-slate-500">
                                <th class="py-2.5 px-3">Barang</th>
                                <th class="py-2.5 px-3 text-center">Qty</th>
                                <th class="py-2.5 px-3 text-right">Harga</th>
                                <th class="py-2.5 px-3 text-right">Ongkir</th>
                                <th class="py-2.5 px-3 text-right">Subtotal</th>
                                <th class="py-2.5 px-3 text-center">Lampiran</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @foreach($car->details as $detail)
                                <tr>
                                    <td class="py-2.5 px-3 font-bold text-slate-800 dark:text-slate-100">{{ $detail->nama_barang }}</td>
                                    <td class="py-2.5 px-3 text-center">{{ $detail->jumlah }} {{ $detail->satuan }}</td>
                                    <td class="py-2.5 px-3 text-right">Rp{{ number_format((float) $detail->estimasi_harga, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right">Rp{{ number_format((float) $detail->ongkir, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold text-emerald-600">Rp{{ number_format((float) $detail->total_harga, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-center">
                                        @if($detail->dokumen_nota_path)
                                            <a href="{{ route('car.download-item-doc', ['car' => $car, 'detail' => $detail]) }}" target="_blank"
                                               class="text-sky-600 hover:underline font-bold">Lihat</a>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-50 dark:bg-slate-900/70 font-black">
                                <td colspan="4" class="py-3 px-3 text-right">Grand Total</td>
                                <td class="py-3 px-3 text-right text-emerald-600">Rp{{ number_format($car->grand_total, 0, ',', '.') }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        @include('procurement.partials.workflow-sidebar', [
            'item' => $car,
            'typeCode' => 'CAR',
            'uploadRoute' => route('car.upload-scan', $car),
            'downloadScanRoute' => route('car.download-scan', $car),
            'downloadScanForceRoute' => route('car.download-scan', ['car' => $car, 'download' => 1]),
            'destroyRoute' => route('car.destroy', $car),
        ])
    </div>
</div>
@endsection
