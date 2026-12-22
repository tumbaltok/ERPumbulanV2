<div class="lg:col-span-5 space-y-6">
    @if($item->canUploadScan() && (int) $item->user_id === (int) auth()->id())
        <div id="upload-scan" class="scroll-mt-24 bg-white dark:bg-slate-800 rounded-3xl border-2 {{ $item->status === 'rejected' ? 'border-rose-300 dark:border-rose-800' : 'border-sky-200 dark:border-sky-800/70' }} p-6 shadow-xl shadow-sky-100/50 dark:shadow-none space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl {{ $item->status === 'rejected' ? 'bg-rose-600' : 'bg-sky-600' }} text-white flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-file-arrow-up"></i>
                </div>
                <div>
                    <h3 class="text-sm font-black text-slate-800 dark:text-slate-100">
                        {{ $item->status === 'rejected' ? "Upload Ulang Scan {$typeCode} & Ajukan Kembali" : "Upload Scan {$typeCode} Disetujui Pimpinan" }}
                    </h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        {{ $item->status === 'rejected'
                            ? 'Bila isi pengajuan perlu diubah, klik Edit Formulir terlebih dahulu; bila hanya berkas scan yang diperbaiki, unggah ulang lalu ajukan kembali.'
                            : 'Cetak form terlebih dahulu, mintakan tanda tangan pimpinan terkait, lalu unggah hasil scan untuk diproses ke alur persetujuan.' }}
                    </p>
                </div>
            </div>

            <form action="{{ $uploadRoute }}" method="POST" enctype="multipart/form-data"
                  data-pin-confirm="true"
                  data-pin-title="Konfirmasi Pengiriman {{ $typeCode }}"
                  data-pin-subtitle="Masukkan 6 digit PIN keamanan akun Anda untuk mengunggah scan dan mengajukan {{ $typeCode }}."
                  class="space-y-4">
                @csrf
                <div>
                    <label for="scan_dokumen" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-2">
                        Berkas Scan Formulir {{ $typeCode }} (PDF, JPG, JPEG, PNG — Maks 5MB) <span class="text-rose-500">*</span>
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
                    <span>{{ $item->status === 'rejected' ? 'Ajukan Ulang' : ($typeCode === 'CAR' ? 'Kirim untuk Validasi' : 'Kirim ke Procurement') }}</span>
                </button>
            </form>

            @if($item->canEdit())
                <form action="{{ $destroyRoute }}" method="POST"
                      data-pin-confirm="true"
                      data-pin-tone="danger"
                      data-pin-title="Konfirmasi Batalkan Pengajuan {{ $typeCode }}"
                      data-pin-subtitle="Pengajuan {{ $typeCode }} ini akan dibatalkan dan dihapus permanen. Masukkan 6 digit PIN keamanan untuk melanjutkan."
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

    @if($item->scan_dokumen_path)
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 shadow-sm space-y-3">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-200 flex items-center gap-2">
                <i class="fa-solid fa-file-shield text-sky-600"></i>
                <span>Berkas Scan Bertanda Tangan Pimpinan</span>
            </h3>
            <p class="text-xs text-slate-500">
                File: <strong class="text-slate-700 dark:text-slate-200">{{ $item->scan_dokumen_original_name ?? basename($item->scan_dokumen_path) }}</strong>
            </p>
            <div class="flex flex-wrap gap-2">
                <a href="{{ $downloadScanRoute }}" target="_blank"
                   class="px-3.5 py-2 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 font-bold text-xs border border-sky-200 inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-eye"></i> Preview Dokumen
                </a>
                <a href="{{ $downloadScanForceRoute }}"
                   class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-200 inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-download"></i> Unduh
                </a>
            </div>
        </div>
    @endif

    @if(($typeCode ?? '') === 'CAR' && $item->bukti_transfer_path)
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-emerald-200 dark:border-emerald-800 p-6 shadow-sm space-y-3">
            <h3 class="text-xs font-black uppercase tracking-wider text-emerald-700 dark:text-emerald-300 flex items-center gap-2">
                <i class="fa-solid fa-money-bill-transfer"></i>
                <span>Bukti Pencairan / Transfer Finance</span>
            </h3>
            <p class="text-xs text-slate-500">
                File: <strong class="text-slate-700 dark:text-slate-200">{{ $item->bukti_transfer_original_name ?? basename($item->bukti_transfer_path) }}</strong>
            </p>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('car.bukti-transfer', $item->id) }}" target="_blank"
                   class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-xs border border-emerald-200 inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-eye"></i> Preview Bukti
                </a>
                <a href="{{ route('car.bukti-transfer', ['car' => $item->id, 'download' => 1]) }}"
                   class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-200 inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-download"></i> Unduh Bukti
                </a>
            </div>
        </div>
    @endif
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
