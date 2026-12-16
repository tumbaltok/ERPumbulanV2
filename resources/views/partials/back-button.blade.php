<a href="{{ $url }}"
   title="{{ $title ?? 'Kembali ke daftar pengajuan' }}"
   class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 {{ $hoverClass ?? 'hover:border-sky-400 hover:text-sky-600' }} text-slate-600 dark:text-slate-300 text-xs font-bold shadow-xs transition-all shrink-0">
    <i class="fa-solid fa-arrow-left text-[11px]"></i>
    <span>{{ $label ?? 'Kembali' }}</span>
</a>
