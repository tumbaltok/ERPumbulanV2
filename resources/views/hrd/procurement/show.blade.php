@extends('layouts.app')
@section('title', "Proses {$item->tipe} - {$item->nomor_pengajuan}")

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
                    'title' => "Kembali ke Antrean {$item->tipe}",
                ])
                <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                    <a href="{{ route($routeIndex) }}" class="hover:text-sky-600">Antrean {{ $item->tipe }}</a>
                    <i class="fa-solid fa-chevron-right text-[9px]"></i>
                    <span class="text-sky-600 font-bold">{{ $item->nomor_pengajuan }}</span>
                </nav>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100">
                    Proses {{ $item->tipe }} {{ $item->user->name }}
                </h1>
                @include('cuti.partials.status-badge', [
                    'status' => $item->status,
                    'uploadLabel' => 'Menunggu Upload TTD Pimpinan',
                    'pendingLabel' => $isCar ? 'Menunggu Validasi Tahap 1' : 'Menunggu Review Procurement',
                ])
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

    @include('procurement.partials.stepper', ['item' => $item, 'typeCode' => $item->tipe])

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
                        <dt class="text-slate-400 font-semibold">NIK / Jabatan</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $item->user->nik ?? '-' }} • {{ $item->user->display_job_title ?: '-' }}</dd>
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
            {{-- CAR TAHAP 1: Validasi / Label Diketahui --}}
            @if($canValidateCarStage1)
                <div class="bg-white dark:bg-slate-800 rounded-3xl border-2 border-sky-200 dark:border-sky-800/60 p-6 shadow-md space-y-4">
                    <h3 class="text-sm font-black text-sky-700 dark:text-sky-300 flex items-center gap-2">
                        <i class="fa-solid fa-stamp"></i>
                        <span>Validasi Tahap 1 — Tandai Diketahui</span>
                    </h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        Persetujuan tahap ini memberi label <strong>Diketahui oleh Anda</strong> lalu meneruskan antrean CAR ke bagian <strong>Finance</strong> untuk proses pencairan dana.
                    </p>
                    <form action="{{ route($routeApprove, $item->id) }}" method="POST"
                          data-pin-confirm="true"
                          data-pin-title="Konfirmasi Validasi CAR (Diketahui)"
                          data-pin-subtitle="Masukkan 6 digit PIN keamanan Anda untuk memberi label Diketahui dan meneruskan CAR {{ $item->nomor_pengajuan }} ke Finance."
                          class="space-y-4">
                        @csrf
                        <label class="flex items-start gap-2.5 p-3 rounded-2xl bg-sky-50/70 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800 cursor-pointer text-xs">
                            <input type="checkbox" name="verifikasi_ttd_pimpinan" value="1" required class="mt-0.5 h-4 w-4 text-sky-600 rounded">
                            <span class="font-semibold text-sky-900 dark:text-sky-200">
                                Saya memverifikasi bahwa berkas scan CAR ini telah ditandatangani pimpinan terkait dan <strong>Diketahui</strong> untuk diteruskan ke Finance.
                            </span>
                        </label>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">Catatan Validasi (Opsional)</label>
                            <textarea name="catatan_hrd" rows="2" placeholder="Catatan validasi tahap 1 (opsional)..."
                                      class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs"></textarea>
                        </div>

                        <button type="submit"
                                class="w-full py-3 px-4 rounded-2xl bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-700 hover:to-cyan-700 text-white font-extrabold text-xs sm:text-sm shadow-md cursor-pointer">
                            <i class="fa-solid fa-check-double mr-1.5"></i>
                            Tandai Diketahui &amp; Teruskan ke Finance
                        </button>
                    </form>
                </div>
            @endif

            {{-- CAR TAHAP 2: Pencairan Dana Finance + Upload Bukti Transfer (Opsional) + Kirim Notif --}}
            @if($canDisburseCarStage2)
                <div class="bg-white dark:bg-slate-800 rounded-3xl border-2 border-emerald-200 dark:border-emerald-800/60 p-6 shadow-md space-y-4">
                    <h3 class="text-sm font-black text-emerald-700 dark:text-emerald-300 flex items-center gap-2">
                        <i class="fa-solid fa-money-bill-transfer"></i>
                        <span>Pencairan Dana CAR (Finance)</span>
                    </h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        Unggah scan/bukti transfer dana (opsional) dan kirim notifikasi kepada pemohon bahwa dana CAR telah dikirimkan.
                    </p>
                    <form action="{{ route('hrd.car.disburse', $item->id) }}" method="POST" enctype="multipart/form-data"
                          data-pin-confirm="true"
                          data-pin-title="Konfirmasi Pencairan Dana CAR"
                          data-pin-subtitle="Masukkan 6 digit PIN keamanan Finance Anda untuk mengonfirmasi pencairan dana CAR {{ $item->nomor_pengajuan }}."
                          class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                Scan / Bukti Transfer Dana (Opsional — PDF, JPG, PNG, Maks 5MB)
                            </label>
                            <input type="file" name="bukti_transfer" accept=".pdf,.jpg,.jpeg,.png"
                                   class="block w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 bg-slate-50 dark:bg-slate-900 border border-dashed border-emerald-300 dark:border-emerald-700 rounded-2xl p-2 cursor-pointer">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">Catatan Pencairan / No. Referensi Transfer (Opsional)</label>
                            <textarea name="finance_note" rows="2" placeholder="Contoh: Sudah ditransfer ke rekening tujuan pada tanggal..."
                                      class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs"></textarea>
                        </div>

                        <button type="submit"
                                class="w-full py-3 px-4 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-extrabold text-xs sm:text-sm shadow-md cursor-pointer">
                            <i class="fa-solid fa-paper-plane mr-1.5"></i>
                            Konfirmasi Dana Dicairkan &amp; Kirim Notif
                        </button>
                    </form>
                </div>
            @endif

            {{-- MPR PROCUREMENT: Update Status (Diproses -> Sudah di-PO -> Selesai) --}}
            @if($canUpdateMpr)
                <div class="bg-white dark:bg-slate-800 rounded-3xl border-2 border-indigo-200 dark:border-indigo-800/60 p-6 shadow-md space-y-4">
                    <h3 class="text-sm font-black text-indigo-700 dark:text-indigo-300 flex items-center gap-2">
                        <i class="fa-solid fa-boxes-packing"></i>
                        <span>Proses &amp; Update Status MPR (Procurement)</span>
                    </h3>
                    <form action="{{ route('hrd.mpr.status', $item->id) }}" method="POST"
                          data-pin-confirm="true"
                          data-pin-title="Konfirmasi Perubahan Status MPR"
                          data-pin-subtitle="Masukkan 6 digit PIN keamanan Anda untuk memperbarui status pengadaan MPR {{ $item->nomor_pengajuan }}."
                          class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">Pilih Status Pengadaan</label>
                            <select name="target_status" required
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold">
                                <option value="diproses_procurement" {{ $item->status === 'diproses_procurement' ? 'selected' : '' }}>Diproses Procurement (Diterima)</option>
                                <option value="sudah_po" {{ $item->status === 'sudah_po' || $item->status === 'menunggu_approval_procurement' ? 'selected' : '' }}>Sudah di-PO</option>
                                <option value="selesai" {{ $item->status === 'selesai' ? 'selected' : '' }}>Selesai / Barang Diterima</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">Nomor PO (Opsional)</label>
                            <input type="text" name="po_number" value="{{ old('po_number', $item->po_number) }}"
                                   placeholder="Contoh: PO-2026-0088"
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-mono">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">Catatan Procurement (Opsional)</label>
                            <textarea name="procurement_note" rows="2" placeholder="Catatan progres PO / vendor / pengiriman..."
                                      class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs">{{ old('procurement_note', $item->procurement_note) }}</textarea>
                        </div>

                        <button type="submit"
                                class="w-full py-3 px-4 rounded-2xl bg-gradient-to-r from-indigo-600 to-sky-600 hover:from-indigo-700 hover:to-sky-700 text-white font-extrabold text-xs sm:text-sm shadow-md cursor-pointer">
                            <i class="fa-solid fa-check mr-1.5"></i>
                            Simpan Status MPR &amp; Kirim Notif
                        </button>
                    </form>
                </div>
            @endif

            {{-- Form Tolak (Reject) --}}
            @if($canReject)
                <div class="bg-white dark:bg-slate-800 rounded-3xl border border-rose-200 dark:border-rose-800/60 p-6 shadow-sm space-y-4">
                    <h3 class="text-sm font-black text-rose-700 dark:text-rose-300 flex items-center gap-2">
                        <i class="fa-solid fa-circle-xmark"></i>
                        <span>Tolak Pengajuan (Reject)</span>
                    </h3>
                    <form action="{{ route($routeReject, $item->id) }}" method="POST"
                          data-pin-confirm="true"
                          data-pin-tone="danger"
                          data-pin-title="Konfirmasi Penolakan (Reject) {{ $item->tipe }}"
                          data-pin-subtitle="Masukkan 6 digit PIN keamanan Anda untuk menolak berkas {{ $item->tipe }} {{ $item->nomor_pengajuan }}."
                          class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                Alasan Penolakan <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="catatan_penolakan" rows="3" required
                                      placeholder="Contoh: Berkas belum ditandatangani pimpinan terkait / perlu perbaikan data..."
                                      class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs"></textarea>
                        </div>
                        <button type="submit"
                                class="w-full py-3 px-4 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs sm:text-sm shadow-sm cursor-pointer">
                            <i class="fa-solid fa-xmark mr-1.5"></i> Tolak Pengajuan {{ $item->tipe }}
                        </button>
                    </form>
                </div>
            @endif

            {{-- Ringkasan Status & Riwayat Pemrosesan --}}
            <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200 dark:border-slate-700 p-6 shadow-sm text-xs space-y-3">
                <h3 class="font-black text-slate-800 dark:text-slate-100 uppercase">Riwayat &amp; Status Pemrosesan</h3>
                <div>
                    @include('cuti.partials.status-badge', [
                        'status' => $item->status,
                        'uploadLabel' => 'Menunggu Upload TTD Pimpinan',
                        'pendingLabel' => $isCar ? 'Menunggu Validasi Tahap 1' : 'Menunggu Review Procurement',
                    ])
                </div>

                @if($isCar)
                    @if($item->known_at)
                        <div class="p-3 rounded-xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800 space-y-1">
                            <strong class="text-sky-800 dark:text-sky-300 block">
                                Diketahui oleh: {{ $item->knownBy->name ?? ($item->hrdValidator->name ?? 'Admin') }}
                            </strong>
                            <span class="text-[11px] text-sky-600 block">{{ $item->known_at->format('d M Y H:i') }}</span>
                            @if($item->assignedFinance)
                                <span class="text-[11px] text-amber-700 dark:text-amber-300 block">PIC Finance: <strong>{{ $item->assignedFinance->name }}</strong></span>
                            @endif
                            @if($item->known_note || $item->catatan_hrd)
                                <p class="text-sky-700 dark:text-sky-200 pt-1">{{ $item->known_note ?: $item->catatan_hrd }}</p>
                            @endif
                        </div>
                    @endif

                    @if($item->finance_disbursed_at)
                        <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 space-y-1.5">
                            <strong class="text-emerald-800 dark:text-emerald-300 block">
                                Dicairkan oleh: {{ $item->financeValidator->name ?? 'Finance' }}
                            </strong>
                            <span class="text-[11px] text-emerald-600 block">{{ $item->finance_disbursed_at->format('d M Y H:i') }}</span>
                            @if($item->finance_note)
                                <p class="text-emerald-700 dark:text-emerald-200">{{ $item->finance_note }}</p>
                            @endif
                            @if($item->bukti_transfer_path)
                                <a href="{{ route('car.bukti-transfer', $item->id) }}" target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white text-emerald-700 border border-emerald-300 font-bold mt-1">
                                    <i class="fa-solid fa-file-invoice"></i>
                                    <span>Lihat Bukti Transfer</span>
                                </a>
                            @endif
                        </div>
                    @endif
                @else
                    @if($item->procurementValidator)
                        <p class="text-slate-600 dark:text-slate-300">Petugas Procurement: <strong>{{ $item->procurementValidator->name }}</strong></p>
                    @endif
                    @if($item->po_number)
                        <p class="font-mono font-bold text-teal-700 bg-teal-50 px-3 py-2 rounded-xl border border-teal-200">
                            No. PO: {{ $item->po_number }}
                            @if($item->po_issued_at)
                                ({{ $item->po_issued_at->format('d M Y H:i') }})
                            @endif
                        </p>
                    @endif
                    @if($item->procurement_note)
                        <p class="text-indigo-700 bg-indigo-50 p-3 rounded-xl border border-indigo-200">{{ $item->procurement_note }}</p>
                    @endif
                @endif

                @if($item->catatan_penolakan)
                    <p class="text-rose-700 bg-rose-50 p-3 rounded-xl border border-rose-200">{{ $item->catatan_penolakan }}</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
