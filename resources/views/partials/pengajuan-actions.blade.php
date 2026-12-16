<div class="inline-flex flex-wrap items-center justify-center gap-1.5">
    <a href="{{ $cetakRoute }}" target="_blank"
       class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold border border-slate-200 transition-all inline-flex items-center gap-1">
        <i class="fa-solid fa-print"></i> Cetak Form
    </a>
    @if($item->canUploadScan())
        <a href="{{ $showRoute }}"
           class="px-3 py-1.5 rounded-xl bg-gradient-to-r {{ $item->status === 'rejected' ? 'from-rose-600 to-amber-600' : $uploadButtonGradient }} text-white shadow-xs font-bold transition-all inline-flex items-center gap-1">
            <i class="fa-solid fa-upload"></i> {{ $item->status === 'rejected' ? 'Upload Pengajuan Ulang' : 'Upload Form & Ajukan' }}
        </a>
    @else
        <a href="{{ $showRoute }}"
           class="px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 dark:bg-sky-950/40 dark:hover:bg-sky-900/60 text-sky-700 dark:text-sky-300 font-bold border border-sky-200 dark:border-sky-800 transition-all inline-flex items-center gap-1">
            <i class="fa-solid fa-eye"></i> Detail
        </a>
    @endif
</div>
