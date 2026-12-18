@extends('layouts.app')
@section('title', "Verifikasi HRD {$item->tipe} - {$item->nomor_pengajuan}")

@section('content')
@php
    $routeIndex = $isCar ? 'hrd.car.index' : 'hrd.mpr.index';
    $routeCetak = $isCar ? 'car.cetak' : 'mpr.cetak';
    $routeApprove = $isCar ? 'hrd.car.approve' : 'hrd.mpr.approve';
    $routeReject = $isCar ? 'hrd.car.reject' : 'hrd.mpr.reject';
    $routeDownloadScan = $isCar ? 'car.download-scan' : 'mpr.download-scan';
@endphp
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5 mb-2">
                @include('partials.back-button', [
                    'url' => route($routeIndex),
                    'title' => "Kembali ke Antrean {$item->tipe} HRD",
                ])
                <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                    <a href="{{ route($routeIndex) }}" class="hover:text-sky-600">Antrean {{ $item->tipe }} HRD</a>
                    <i class="fa-solid fa-chevron-right text-[9px]"></i>
                    <span class="text-sky-600 font-bold">{{ $item->nomor_pengajuan }}</span>
                </nav>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100">
                    Verifikasi {{ $item->tipe }} {{ $item->user->name }}
                </h1>
                @include('cuti.partials.status-badge', ['status' => $item->status, 'uploadLabel' => 'Menunggu Upload TTD Pimpinan'])
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route($routeCetak, $item->id) }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200">
                <i class="fa-solid fa-print text-sky-600"></i>
                <span>Lihat Form Cetak</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 shadow-sm space-y-4">
                <h2 class="text-sm font-black uppercase tracking-wider text-slate-700 dark:text-slate-200 border-b border-slate-100 dark:border-slate-700 pb-3">
                    Profil Pemohon &amp; Detail {{ $item->tipe }}
                </h2>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <dt class="text-slate-400 font-semibold">Nama Karyawan</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $item->user->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">NIP / Jabatan</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $item->user->nip ?? '-' }} • {{ $item->user->display_job_title ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Lokasi Kerja (Station)</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $item->user->station->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Tanggal &amp; Priority</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $item->tanggal_pengajuan->format('d M Y') }} • {{ $item->priority ?? 'Normal' }}</dd>
                    </div>

                    @if($isCar)
                        <div class="sm:col-span-2">
                            <dt class="text-slate-400 font-semibold">Receiving Account</dt>
                            <dd class="font-bold text-teal-600 mt-0.5">{{ $item->receiving_account }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-slate-400 font-semibold">Alasan Pembelian &amp; Catatan</dt>
                            <dd class="mt-1 p-3 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200/70 dark:border-slate-700 font-medium text-slate-700 dark:text-slate-300">
                                {{ $item->alasan_pembelian }}
                                @if($item->note_explanation)
                                    <div class="mt-1 text-slate-500">Note: {{ $item->note_explanation }}</div>
                                @endif
                            </dd>
                        </div>
                    @else
                        <div>
                            <dt class="text-slate-400 font-semibold">Departemen</dt>
                            <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $item->department }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-400 font-semibold">Delivery Point</dt>
                            <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $item->delivery_point }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-slate-400 font-semibold">Catatan Urgensi / Keperluan</dt>
                            <dd class="mt-1 p-3 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200/70 dark:border-slate-700 font-medium text-slate-700 dark:text-slate-300 whitespace-pre-line">{{ $item->keperluan_urgensi }}</dd>
                        </div>
                    @endif
                </dl>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-700 overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-900 text-slate-500 border-b border-slate-200 dark:border-slate-700">
                                <th class="py-2 px-2.5">Item</th>
                                <th class="py-2 px-2.5 text-center">Qty</th>
                                <th class="py-2 px-2.5 text-right">Harga</th>
                                <th class="py-2 px-2.5 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                            @foreach($item->details as $detail)
                                <tr>
                                    <td class="py-2 px-2.5 font-semibold">
                                        {{ $detail->nama_barang }}
                                        @if($detail->keterangan_item)
                                            <span class="block text-[10px] text-slate-400">{{ $detail->keterangan_item }}</span>
                                        @endif
                                    </td>
                                    <td class="py-2 px-2.5 text-center">{{ $detail->jumlah }} {{ $detail->satuan }}</td>
                                    <td class="py-2 px-2.5 text-right">Rp{{ number_format((float) $detail->estimasi_harga, 0, ',', '.') }}</td>
                                    <td class="py-2 px-2.5 text-right font-bold">Rp{{ number_format((float) $detail->total_harga, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-50 dark:bg-slate-900/70 font-black">
                                <td colspan="3" class="py-2.5 px-2.5 text-right">Total Nilai {{ $item->tipe }}</td>
                                <td class="py-2.5 px-2.5 text-right text-emerald-600">Rp{{ number_format($item->grand_total, 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Preview Berkas Scan Bertanda Tangan Pimpinan Terkait --}}
            <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-700 pb-3">
                    <div>
                        <h2 class="text-sm font-black uppercase tracking-wider text-slate-700 dark:text-slate-200">
                            Preview Hasil Scan Berkas Bertanda Tangan Pimpinan
                        </h2>
                        <p class="text-[11px] text-slate-500">
                            {{ $item->scan_dokumen_original_name ?? basename((string) $item->scan_dokumen_path) }}
                        </p>
                    </div>
                    @if($item->scan_dokumen_path)
                        <div class="flex items-center gap-2">
                            <a href="{{ route($routeDownloadScan, $item->id) }}" target="_blank"
                               class="px-3 py-1.5 rounded-xl bg-sky-50 text-sky-700 border border-sky-200 text-xs font-bold">
                                <i class="fa-solid fa-up-right-from-square mr-1"></i> Tab Baru
                            </a>
                            <a href="{{ route($routeDownloadScan, [$isCar ? 'car' : 'mpr' => $item->id, 'download' => 1]) }}"
                               class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold">
                                <i class="fa-solid fa-download mr-1"></i> Unduh
                            </a>
                        </div>
                    @endif
                </div>

                @if($item->scan_dokumen_path)
                    @php
                        $ext = strtolower(pathinfo($item->scan_dokumen_path, PATHINFO_EXTENSION));
                    @endphp
                    @if(in_array($ext, ['jpg', 'jpeg', 'png'], true))
                        <div class="rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700 bg-slate-50 p-2 text-center">
                            <img src="{{ route($routeDownloadScan, $item->id) }}" alt="Scan Berkas {{ $item->tipe }}" class="max-h-[480px] mx-auto rounded-xl object-contain">
                        </div>
                    @elseif($ext === 'pdf')
                        <div class="rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700 bg-slate-50">
                            <iframe src="{{ route($routeDownloadScan, $item->id) }}" class="w-full h-[480px]" title="Preview PDF Scan {{ $item->tipe }}"></iframe>
                        </div>
                    @endif
                @else
                    <div class="p-8 text-center text-rose-500 text-xs font-bold bg-rose-50 rounded-2xl border border-rose-200">
                        Berkas hasil scan belum diunggah oleh pemohon.
                    </div>
                @endif
            </div>
        </div>

        <div class="lg:col-span-5 space-y-6">
            @if($item->canBeReviewedByHrd())
                <div class="bg-white dark:bg-slate-800 rounded-3xl border-2 border-emerald-200 dark:border-emerald-800/60 p-6 shadow-md space-y-4">
                    <h3 class="text-sm font-black text-emerald-700 dark:text-emerald-300 flex items-center gap-2">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Setujui Pengajuan {{ $item->tipe }} (Approve)</span>
                    </h3>
                    <form action="{{ route($routeApprove, $item->id) }}" method="POST"
                          data-pin-confirm="true"
                          data-pin-title="Konfirmasi Persetujuan (Approve) {{ $item->tipe }}"
                          data-pin-subtitle="Masukkan 6 digit PIN keamanan akun HRD Anda untuk menyetujui berkas {{ $item->tipe }} {{ $item->nomor_pengajuan }}."
                          class="space-y-4">
                        @csrf
                        <label class="flex items-start gap-2.5 p-3 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 cursor-pointer text-xs">
                            <input type="checkbox" name="verifikasi_ttd_pimpinan" value="1" required class="mt-0.5 h-4 w-4 text-emerald-600 rounded">
                            <span class="font-semibold text-emerald-900 dark:text-emerald-200">
                                Saya telah memverifikasi bahwa berkas scan {{ $item->tipe }} ini telah <strong>ditandatangani / disetujui oleh pimpinan terkait</strong>.
                            </span>
                        </label>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">Catatan HRD / SDM (Opsional)</label>
                            <textarea name="catatan_hrd" rows="2" placeholder="Catatan verifikasi HRD (opsional)..."
                                      class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs"></textarea>
                        </div>

                        <button type="submit"
                                class="w-full py-3 px-4 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-extrabold text-xs sm:text-sm shadow-md cursor-pointer">
                            <i class="fa-solid fa-check mr-1.5"></i>
                            Setujui &amp; Sahkan Berkas {{ $item->tipe }}
                        </button>
                    </form>
                </div>

                <div class="bg-white dark:bg-slate-800 rounded-3xl border border-rose-200 dark:border-rose-800/60 p-6 shadow-sm space-y-4">
                    <h3 class="text-sm font-black text-rose-700 dark:text-rose-300 flex items-center gap-2">
                        <i class="fa-solid fa-circle-xmark"></i>
                        <span>Tolak Pengajuan (Reject)</span>
                    </h3>
                    <form action="{{ route($routeReject, $item->id) }}" method="POST"
                          data-pin-confirm="true"
                          data-pin-tone="danger"
                          data-pin-title="Konfirmasi Penolakan (Reject) {{ $item->tipe }}"
                          data-pin-subtitle="Masukkan 6 digit PIN keamanan akun HRD Anda untuk menolak berkas {{ $item->tipe }} {{ $item->nomor_pengajuan }}."
                          class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                Alasan Penolakan <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="catatan_penolakan" rows="3" required
                                      placeholder="Contoh: Berkas belum ditandatangani pimpinan terkait / scan tidak terbaca..."
                                      class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs"></textarea>
                        </div>
                        <button type="submit"
                                class="w-full py-3 px-4 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs sm:text-sm shadow-sm cursor-pointer">
                            <i class="fa-solid fa-xmark mr-1.5"></i> Tolak Pengajuan {{ $item->tipe }}
                        </button>
                    </form>
                </div>
            @else
                <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200 dark:border-slate-700 p-6 shadow-sm text-xs space-y-2">
                    <h3 class="font-black text-slate-800 dark:text-slate-100 uppercase">Status Keputusan HRD</h3>
                    @include('cuti.partials.status-badge', ['status' => $item->status, 'uploadLabel' => 'Menunggu Upload TTD Pimpinan'])
                    @if($item->hrdValidator)
                        <p class="text-slate-500 pt-1">Validator: <strong>{{ $item->hrdValidator->name }}</strong></p>
                    @endif
                    @if($item->catatan_hrd)
                        <p class="text-emerald-700 bg-emerald-50 p-3 rounded-xl border border-emerald-200">{{ $item->catatan_hrd }}</p>
                    @endif
                    @if($item->catatan_penolakan)
                        <p class="text-rose-700 bg-rose-50 p-3 rounded-xl border border-rose-200">{{ $item->catatan_penolakan }}</p>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
