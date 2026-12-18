@extends('layouts.app')
@section('title', 'Detail Pengajuan Cuti ' . $pengajuan->nomor_pengajuan)

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5 mb-2">
                @include('partials.back-button', [
                    'url' => route('cuti.index'),
                    'title' => 'Kembali ke Pengajuan Saya',
                ])
                <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                    <a href="{{ route('cuti.index') }}" class="hover:text-sky-600">Pengajuan Saya</a>
                    <i class="fa-solid fa-chevron-right text-[9px]"></i>
                    <span class="text-sky-600 font-bold">{{ $pengajuan->nomor_pengajuan }}</span>
                </nav>
            </div>
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100">{{ $pengajuan->nomor_pengajuan }}</h1>
                @include('cuti.partials.status-badge', ['status' => $pengajuan->status])
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($pengajuan->canEdit() && (int) $pengajuan->user_id === (int) auth()->id())
                <a href="{{ route('cuti.edit', $pengajuan) }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-800 text-xs font-bold shadow-xs">
                    <i class="fa-solid fa-pen-to-square"></i>
                    <span>Edit Formulir</span>
                </a>
            @endif
            <a href="{{ route('cuti.cetak', $pengajuan) }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 hover:border-sky-400 text-slate-700 dark:text-slate-200 text-xs font-bold shadow-xs">
                <i class="fa-solid fa-print text-sky-600"></i>
                <span>Cetak Form (Browser)</span>
            </a>
            <a href="{{ route('cuti.pdf', $pengajuan) }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-700 hover:to-cyan-700 text-white text-xs font-bold shadow-md">
                <i class="fa-solid fa-file-pdf"></i>
                <span>Download PDF</span>
            </a>
        </div>
    </div>

    {{-- Stepper Alur End-to-End --}}
    @php
        $needsReuploadAfterRevision = $pengajuan->status === 'rejected' && empty($pengajuan->scan_dokumen_path);
        $step2Done = in_array($pengajuan->status, ['menunggu_approval_hrd', 'approved'], true)
            || ($pengajuan->status === 'rejected' && ! $needsReuploadAfterRevision);
        $step3Done = in_array($pengajuan->status, ['approved', 'rejected'], true) && ! $needsReuploadAfterRevision;
    @endphp
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-5 shadow-xs">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
            <div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
                <span class="font-black text-emerald-700 dark:text-emerald-300 block">1. Pengajuan Dibuat</span>
                <span class="text-[11px] text-emerald-600 dark:text-emerald-400">{{ $pengajuan->created_at->format('d M Y H:i') }}</span>
            </div>
            <div class="p-3 rounded-2xl {{ $step2Done ? 'bg-emerald-50 border-emerald-200' : 'bg-amber-50 border-amber-200' }} border">
                <span class="font-black {{ $step2Done ? 'text-emerald-700' : 'text-amber-700' }} block">2. Cetak & TTD Atasan</span>
                <span class="text-[11px] {{ $step2Done ? 'text-emerald-600' : 'text-amber-700' }}">
                    @if($needsReuploadAfterRevision)
                        Formulir direvisi — cetak ulang &amp; minta TTD
                    @elseif($step2Done)
                        Form telah ditandatangani &amp; discan
                    @else
                        Silakan cetak form untuk TTD fisik atasan
                    @endif
                </span>
            </div>
            <div class="p-3 rounded-2xl {{ $step2Done ? ($step3Done ? 'bg-emerald-50 border-emerald-200' : 'bg-indigo-50 border-indigo-200') : 'bg-slate-50 border-slate-200' }} border">
                <span class="font-black {{ $step2Done ? ($step3Done ? 'text-emerald-700' : 'text-indigo-700') : 'text-slate-500' }} block">3. Upload Scan & Kirim HRD</span>
                <span class="text-[11px] {{ $step2Done ? ($step3Done ? 'text-emerald-600' : 'text-indigo-600') : 'text-slate-400' }}">
                    @if($needsReuploadAfterRevision)
                        Menunggu upload pengajuan ulang scan revisi
                    @else
                        {{ $pengajuan->submitted_to_hrd_at ? $pengajuan->submitted_to_hrd_at->format('d M Y H:i') : 'Menunggu unggahan scan' }}
                    @endif
                </span>
            </div>
            <div class="p-3 rounded-2xl {{ $pengajuan->status === 'approved' ? 'bg-emerald-50 border-emerald-200' : ($pengajuan->status === 'rejected' ? 'bg-rose-50 border-rose-200' : 'bg-slate-50 border-slate-200') }} border">
                <span class="font-black {{ $pengajuan->status === 'approved' ? 'text-emerald-700' : ($pengajuan->status === 'rejected' ? 'text-rose-700' : 'text-slate-500') }} block">4. Keputusan Staff HRD</span>
                <span class="text-[11px] {{ $pengajuan->status === 'approved' ? 'text-emerald-600' : ($pengajuan->status === 'rejected' ? 'text-rose-600' : 'text-slate-400') }}">
                    @if($pengajuan->status === 'approved')
                        Disetujui {{ optional($pengajuan->hrd_approved_at)->format('d M Y H:i') }}
                    @elseif($pengajuan->status === 'rejected')
                        Ditolak {{ optional($pengajuan->hrd_rejected_at)->format('d M Y H:i') }}
                    @else
                        Menunggu review HRD
                    @endif
                </span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Detail Informasi --}}
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 space-y-4 shadow-sm">
                <h2 class="text-sm font-black uppercase tracking-wider text-slate-700 dark:text-slate-200 border-b border-slate-100 dark:border-slate-700 pb-3">
                    Rincian Permohonan Cuti
                </h2>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <dt class="text-slate-400 font-semibold">Pemohon</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $pengajuan->user->name }} ({{ $pengajuan->user->display_job_title ?: '-' }})</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Lokasi Kerja (Station)</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $pengajuan->user->station->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Jenis Cuti</dt>
                        <dd class="font-bold text-sky-600 dark:text-sky-400 mt-0.5">{{ $pengajuan->jenisCuti->name_cuti ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Sub-Kategori</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $pengajuan->subCuti->nama_sub_cuti ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Tanggal Pelaksanaan</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">
                            {{ $pengajuan->tanggal_mulai->format('d M Y') }} s/d {{ $pengajuan->tanggal_selesai->format('d M Y') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Total Hari Cuti</dt>
                        <dd class="font-black text-slate-800 dark:text-slate-100 mt-0.5">{{ $pengajuan->total_hari }} Hari</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Nomor yang Bisa Dihubungi</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $pengajuan->no_telp ?: '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-slate-400 font-semibold">Keperluan / Alasan</dt>
                        <dd class="font-medium text-slate-700 dark:text-slate-300 mt-1 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200/60 dark:border-slate-700">
                            {{ $pengajuan->alasan_cuti }}
                        </dd>
                    </div>
                </dl>

                @if($pengajuan->status === 'rejected' && $pengajuan->catatan_penolakan)
                    <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 text-xs">
                        <strong class="text-rose-800 dark:text-rose-300 block mb-1">Alasan Penolakan HRD ({{ $pengajuan->hrdValidator->name ?? 'Staff HRD' }}):</strong>
                        <p class="text-rose-700 dark:text-rose-200">{{ $pengajuan->catatan_penolakan }}</p>
                    </div>
                @endif

                @if($pengajuan->status === 'approved')
                    <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-xs">
                        <strong class="text-emerald-800 dark:text-emerald-300 block mb-1">
                            Disetujui oleh {{ $pengajuan->hrdValidator->name ?? 'Staff HRD' }} pada {{ optional($pengajuan->hrd_approved_at)->format('d M Y H:i') }}
                        </strong>
                        <p class="text-emerald-700 dark:text-emerald-200">
                            {{ $pengajuan->catatan_hrd ?: 'Formulir scan bertanda tangan atasan telah diverifikasi.' }}
                            @if($pengajuan->is_saldo_deducted)
                                Saldo cuti telah dipotong sebesar {{ $pengajuan->total_hari }} hari.
                            @endif
                        </p>
                    </div>
                @endif
            </div>

            {{-- Ringkasan Catatan SDM --}}
            <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 shadow-sm">
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-3">
                    Ringkasan Saldo Cuti (Bagian SDM)
                </h3>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-center text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200/70 dark:border-slate-700">
                        <span class="text-[10px] text-slate-400 block">Sisa Thn Lalu</span>
                        <span class="font-black text-slate-800 dark:text-slate-100">{{ $ringkasanSaldo['sisa_tahun_lalu'] }} H</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200/70 dark:border-slate-700">
                        <span class="text-[10px] text-slate-400 block">Sisa Thn Kini</span>
                        <span class="font-black text-slate-800 dark:text-slate-100">{{ $ringkasanSaldo['sisa_tahun_berjalan'] }} H</span>
                    </div>
                    <div class="p-3 rounded-xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200/70 dark:border-sky-800">
                        <span class="text-[10px] text-sky-600 block">Total Sisa</span>
                        <span class="font-black text-sky-700 dark:text-sky-300">{{ $ringkasanSaldo['total_sisa_cuti'] }} H</span>
                    </div>
                    <div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-800">
                        <span class="text-[10px] text-amber-600 block">Akan Diambil</span>
                        <span class="font-black text-amber-700 dark:text-amber-300">{{ $ringkasanSaldo['cuti_akan_diambil'] }} H</span>
                    </div>
                    <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800">
                        <span class="text-[10px] text-emerald-600 block">Outstanding</span>
                        <span class="font-black text-emerald-700 dark:text-emerald-300">{{ $ringkasanSaldo['outstanding'] }} H</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Langkah 5-6: Upload Scan & Ajukan ke HRD --}}
        <div class="lg:col-span-5 space-y-6">
            @if($pengajuan->canUploadScan() && (int) $pengajuan->user_id === (int) auth()->id())
                <div id="upload-scan" class="scroll-mt-24 bg-white dark:bg-slate-800 rounded-3xl border-2 {{ $pengajuan->status === 'rejected' ? 'border-rose-300 dark:border-rose-800' : 'border-sky-200 dark:border-sky-800/70' }} p-6 shadow-xl shadow-sky-100/50 dark:shadow-none space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl {{ $pengajuan->status === 'rejected' ? 'bg-rose-600' : 'bg-sky-600' }} text-white flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-file-arrow-up"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-slate-800 dark:text-slate-100">
                                {{ $pengajuan->status === 'rejected' ? 'Upload Ulang Scan & Ajukan Kembali ke HRD' : 'Upload Scan Form Bertanda Tangan' }}
                            </h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $pengajuan->status === 'rejected'
                                    ? 'Bila tanggal/alasan perlu diubah, klik Edit Formulir terlebih dahulu; bila hanya berkas scan yang diperbaiki, unggah ulang lalu ajukan kembali.'
                                    : 'Langkah 5–6: Unggah hasil scan form yang telah ditandatangani atasan, lalu kirim ke HRD.' }}
                            </p>
                        </div>
                    </div>

                    <form action="{{ route('cuti.upload-scan', $pengajuan) }}" method="POST" enctype="multipart/form-data"
                          data-pin-confirm="true"
                          data-pin-title="Konfirmasi Pengiriman ke HRD"
                          data-pin-subtitle="Masukkan 6 digit PIN keamanan akun Anda untuk mengunggah scan dan mengajukan permohonan ini ke HRD."
                          class="space-y-4">
                        @csrf
                        <div>
                            <label for="scan_dokumen" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-2">
                                File Scan Formulir (PDF, JPG, JPEG, PNG — Maks 5MB) <span class="text-rose-500">*</span>
                            </label>
                            <input type="file" name="scan_dokumen" id="scan_dokumen" required accept=".pdf,.jpg,.jpeg,.png"
                                   class="block w-full text-xs text-slate-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-sky-600 file:text-white hover:file:bg-sky-700 bg-slate-50 dark:bg-slate-900 border border-dashed border-sky-300 dark:border-sky-700 rounded-2xl p-2.5 cursor-pointer">
                        </div>

                        <div id="scanClientPreview" class="hidden rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/60 p-3 space-y-2">
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-bold text-slate-700 dark:text-slate-200 truncate" id="scanPreviewFilename"></span>
                                <span class="text-slate-400 shrink-0 ml-2" id="scanPreviewSize"></span>
                            </div>
                            <div id="scanPreviewContent" class="rounded-xl overflow-hidden bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700"></div>
                        </div>

                        <button type="submit"
                                class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-700 hover:to-cyan-700 text-white font-extrabold text-xs sm:text-sm shadow-lg shadow-sky-600/20 flex items-center justify-center gap-2 cursor-pointer">
                            <i class="fa-solid fa-paper-plane"></i>
                            <span>{{ $pengajuan->status === 'rejected' ? 'Ajukan Ulang ke HRD' : 'Ajukan ke HRD' }}</span>
                        </button>
                    </form>

                    @if($pengajuan->canEdit())
                        <form action="{{ route('cuti.destroy', $pengajuan) }}" method="POST"
                              data-pin-confirm="true"
                              data-pin-tone="danger"
                              data-pin-title="Konfirmasi Batalkan Pengajuan Cuti"
                              data-pin-subtitle="Pengajuan cuti ini akan dibatalkan dan dihapus permanen. Masukkan 6 digit PIN keamanan untuk melanjutkan."
                              class="pt-3 border-t border-slate-100 dark:border-slate-700 text-center">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-bold text-rose-600 hover:text-rose-700 cursor-pointer">
                                <i class="fa-solid fa-trash-can mr-1"></i> Batalkan Pengajuan
                            </button>
                        </form>
                    @endif
                </div>
            @endif

            @if($pengajuan->scan_dokumen_path)
                <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 shadow-sm space-y-3">
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-200 flex items-center gap-2">
                        <i class="fa-solid fa-file-shield text-sky-600"></i>
                        <span>Dokumen Scan Bertanda Tangan Atasan</span>
                    </h3>
                    <p class="text-xs text-slate-500">
                        File: <strong class="text-slate-700 dark:text-slate-200">{{ $pengajuan->scan_dokumen_original_name ?? basename($pengajuan->scan_dokumen_path) }}</strong>
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('cuti.download-scan', $pengajuan) }}" target="_blank"
                           class="px-3.5 py-2 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 font-bold text-xs border border-sky-200 inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-eye"></i> Preview Dokumen
                        </a>
                        <a href="{{ route('cuti.download-scan', ['pengajuan' => $pengajuan, 'download' => 1]) }}"
                           class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-200 inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-download"></i> Unduh
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@push('scripts')
<script>
    const scanInput = document.getElementById('scan_dokumen');
    if (scanInput) {
        let activeObjectUrl = null;
        scanInput.addEventListener('change', function () {
            const box = document.getElementById('scanClientPreview');
            const nameEl = document.getElementById('scanPreviewFilename');
            const sizeEl = document.getElementById('scanPreviewSize');
            const contentEl = document.getElementById('scanPreviewContent');

            if (activeObjectUrl) {
                URL.revokeObjectURL(activeObjectUrl);
                activeObjectUrl = null;
            }

            const file = this.files && this.files[0];
            if (!file) {
                box.classList.add('hidden');
                contentEl.innerHTML = '';
                return;
            }

            nameEl.textContent = file.name;
            sizeEl.textContent = (file.size / 1024).toFixed(0) + ' KB';
            activeObjectUrl = URL.createObjectURL(file);
            contentEl.innerHTML = '';

            if (file.type.startsWith('image/')) {
                const img = document.createElement('img');
                img.src = activeObjectUrl;
                img.alt = 'Preview Scan Form';
                img.className = 'w-full max-h-64 object-contain mx-auto';
                contentEl.appendChild(img);
            } else if (file.type === 'application/pdf') {
                const frame = document.createElement('iframe');
                frame.src = activeObjectUrl;
                frame.className = 'w-full h-64 border-0';
                contentEl.appendChild(frame);
            } else {
                const msg = document.createElement('p');
                msg.className = 'p-3 text-xs text-slate-500 text-center';
                msg.textContent = 'File siap diunggah.';
                contentEl.appendChild(msg);
            }

            box.classList.remove('hidden');
        });
    }
</script>
@endpush
@endsection
