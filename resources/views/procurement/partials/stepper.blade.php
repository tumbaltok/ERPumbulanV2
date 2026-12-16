@php
    $needsReuploadAfterRevision = $item->status === 'rejected' && empty($item->scan_dokumen_path);
    $step2Done = in_array($item->status, ['menunggu_approval_hrd', 'approved'], true)
        || ($item->status === 'rejected' && ! $needsReuploadAfterRevision);
    $step3Done = in_array($item->status, ['approved', 'rejected'], true) && ! $needsReuploadAfterRevision;
@endphp
<div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-5 shadow-xs">
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
        <div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
            <span class="font-black text-emerald-700 dark:text-emerald-300 block">1. Formulir {{ $typeCode }} Dibuat</span>
            <span class="text-[11px] text-emerald-600 dark:text-emerald-400">{{ $item->created_at->format('d M Y H:i') }}</span>
        </div>
        <div class="p-3 rounded-2xl {{ $step2Done ? 'bg-emerald-50 border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-800' : 'bg-amber-50 border-amber-200 dark:bg-amber-950/30 dark:border-amber-800' }} border">
            <span class="font-black {{ $step2Done ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }} block">2. Cetak & TTD Pimpinan</span>
            <span class="text-[11px] {{ $step2Done ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-300' }}">
                @if($needsReuploadAfterRevision)
                    Formulir direvisi — cetak ulang &amp; minta TTD
                @elseif($step2Done)
                    Berkas telah disetujui pimpinan &amp; discan
                @else
                    Silakan cetak form untuk TTD pimpinan terkait
                @endif
            </span>
        </div>
        <div class="p-3 rounded-2xl {{ $step2Done ? ($step3Done ? 'bg-emerald-50 border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-800' : 'bg-indigo-50 border-indigo-200 dark:bg-indigo-950/30 dark:border-indigo-800') : 'bg-slate-50 border-slate-200 dark:bg-slate-900 dark:border-slate-700' }} border">
            <span class="font-black {{ $step2Done ? ($step3Done ? 'text-emerald-700 dark:text-emerald-300' : 'text-indigo-700 dark:text-indigo-300') : 'text-slate-500' }} block">3. Upload Scan & Kirim HRD</span>
            <span class="text-[11px] {{ $step2Done ? ($step3Done ? 'text-emerald-600 dark:text-emerald-400' : 'text-indigo-600 dark:text-indigo-400') : 'text-slate-400' }}">
                @if($needsReuploadAfterRevision)
                    Menunggu upload pengajuan ulang scan revisi
                @else
                    {{ $item->submitted_to_hrd_at ? $item->submitted_to_hrd_at->format('d M Y H:i') : 'Menunggu unggahan scan' }}
                @endif
            </span>
        </div>
        <div class="p-3 rounded-2xl {{ $item->status === 'approved' ? 'bg-emerald-50 border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-800' : ($item->status === 'rejected' ? 'bg-rose-50 border-rose-200 dark:bg-rose-950/30 dark:border-rose-800' : 'bg-slate-50 border-slate-200 dark:bg-slate-900 dark:border-slate-700') }} border">
            <span class="font-black {{ $item->status === 'approved' ? 'text-emerald-700 dark:text-emerald-300' : ($item->status === 'rejected' ? 'text-rose-700 dark:text-rose-300' : 'text-slate-500') }} block">4. Review Staff HRD</span>
            <span class="text-[11px] {{ $item->status === 'approved' ? 'text-emerald-600 dark:text-emerald-400' : ($item->status === 'rejected' ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400') }}">
                @if($item->status === 'approved')
                    Disetujui {{ optional($item->hrd_approved_at)->format('d M Y H:i') }}
                @elseif($item->status === 'rejected')
                    Ditolak {{ optional($item->hrd_rejected_at)->format('d M Y H:i') }}
                @else
                    Menunggu review HRD
                @endif
            </span>
        </div>
    </div>
</div>
