@if($item->status === 'rejected' && $item->catatan_penolakan)
    <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 text-xs flex items-start gap-3">
        <i class="fa-solid fa-triangle-exclamation text-rose-600 dark:text-rose-400 text-base mt-0.5 shrink-0"></i>
        <div>
            <strong class="text-rose-800 dark:text-rose-300 block mb-0.5">
                Alasan Penolakan HRD ({{ $item->hrdValidator->name ?? 'Staff HRD' }}):
            </strong>
            <p class="text-rose-700 dark:text-rose-200">{{ $item->catatan_penolakan }}</p>
            <p class="text-[11px] text-rose-600/90 dark:text-rose-300/80 mt-1">
                Setelah revisi {{ $typeLabel }} disimpan, status pengajuan tetap <strong>Ditolak HRD</strong> agar riwayat penolakan tetap terlihat sampai Anda mencetak ulang formulir dan mengunggah scan melalui <strong>Upload Pengajuan Ulang</strong>.
            </p>
        </div>
    </div>
@endif
