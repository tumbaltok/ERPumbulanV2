@php
    $isCarStepper = ($typeCode ?? 'CAR') === 'CAR';
    $needsReuploadAfterRevision = $item->status === 'rejected' && empty($item->scan_dokumen_path);
    $step2Done = ! in_array($item->status, ['draft', 'menunggu_upload_ttd'], true)
        && ! $needsReuploadAfterRevision;
@endphp
<div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-5 shadow-xs">
    @if($isCarStepper)
        @php
            $stage1Done = in_array($item->status, ['menunggu_pencairan_finance', 'dicairkan', 'approved'], true);
            $financeDone = in_array($item->status, ['dicairkan', 'approved'], true);
            $isRejected = $item->status === 'rejected' && ! $needsReuploadAfterRevision;
        @endphp
        <div class="grid grid-cols-1 sm:grid-cols-5 gap-3 text-xs">
            <div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
                <span class="font-black text-emerald-700 dark:text-emerald-300 block">1. Form CAR Dibuat</span>
                <span class="text-[11px] text-emerald-600 dark:text-emerald-400">{{ $item->created_at->format('d M Y H:i') }}</span>
            </div>
            <div class="p-3 rounded-2xl {{ $step2Done ? 'bg-emerald-50 border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-800' : 'bg-amber-50 border-amber-200 dark:bg-amber-950/30 dark:border-amber-800' }} border">
                <span class="font-black {{ $step2Done ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }} block">2. Cetak &amp; TTD Pimpinan</span>
                <span class="text-[11px] {{ $step2Done ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-300' }}">
                    {{ $needsReuploadAfterRevision ? 'Revisi — cetak ulang & minta TTD' : ($step2Done ? 'Berkas discan & bertanda tangan' : 'Cetak form untuk TTD pimpinan') }}
                </span>
            </div>
            <div class="p-3 rounded-2xl {{ $step2Done ? 'bg-emerald-50 border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-800' : 'bg-slate-50 border-slate-200 dark:bg-slate-900 dark:border-slate-700' }} border">
                <span class="font-black {{ $step2Done ? 'text-emerald-700 dark:text-emerald-300' : 'text-slate-500' }} block">3. Upload &amp; Kirim</span>
                <span class="text-[11px] {{ $step2Done ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                    {{ $item->submitted_to_hrd_at && $step2Done ? $item->submitted_to_hrd_at->format('d M Y H:i') : 'Menunggu unggahan scan' }}
                </span>
            </div>
            <div class="p-3 rounded-2xl {{ $stage1Done ? 'bg-emerald-50 border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-800' : ($isRejected && ! $item->known_at ? 'bg-rose-50 border-rose-200 dark:bg-rose-950/30 dark:border-rose-800' : ($item->status === 'menunggu_approval_hrd' ? 'bg-indigo-50 border-indigo-200 dark:bg-indigo-950/30 dark:border-indigo-800' : 'bg-slate-50 border-slate-200 dark:bg-slate-900 dark:border-slate-700')) }} border">
                <span class="font-black {{ $stage1Done ? 'text-emerald-700 dark:text-emerald-300' : ($isRejected && ! $item->known_at ? 'text-rose-700 dark:text-rose-300' : ($item->status === 'menunggu_approval_hrd' ? 'text-indigo-700 dark:text-indigo-300' : 'text-slate-500')) }} block">4. Validasi (Diketahui)</span>
                <span class="text-[11px] {{ $stage1Done ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                    @if($stage1Done)
                        Diketahui {{ $item->knownBy->name ?? ($item->hrdValidator->name ?? 'Admin') }}
                    @elseif($isRejected && ! $item->known_at)
                        Ditolak {{ optional($item->hrd_rejected_at)->format('d M Y H:i') }}
                    @elseif($item->status === 'menunggu_approval_hrd')
                        Menunggu validasi tahap 1
                    @else
                        Menunggu tahap sebelumnya
                    @endif
                </span>
            </div>
            <div class="p-3 rounded-2xl {{ $financeDone ? 'bg-emerald-50 border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-800' : ($item->status === 'menunggu_pencairan_finance' ? 'bg-amber-50 border-amber-200 dark:bg-amber-950/30 dark:border-amber-800' : 'bg-slate-50 border-slate-200 dark:bg-slate-900 dark:border-slate-700') }} border">
                <span class="font-black {{ $financeDone ? 'text-emerald-700 dark:text-emerald-300' : ($item->status === 'menunggu_pencairan_finance' ? 'text-amber-700 dark:text-amber-300' : 'text-slate-500') }} block">5. Pencairan Finance</span>
                <span class="text-[11px] {{ $financeDone ? 'text-emerald-600 dark:text-emerald-400' : ($item->status === 'menunggu_pencairan_finance' ? 'text-amber-700 dark:text-amber-300' : 'text-slate-400') }}">
                    @if($financeDone)
                        Cair {{ optional($item->finance_disbursed_at ?? $item->hrd_approved_at)->format('d M Y H:i') }}
                    @elseif($item->status === 'menunggu_pencairan_finance')
                        Antrean pencairan{{ $item->assignedFinance ? ' (' . $item->assignedFinance->name . ')' : '' }}
                    @else
                        Menunggu validasi tahap 1
                    @endif
                </span>
            </div>
        </div>
    @else
        @php
            $mprProcessed = in_array($item->status, ['diproses_procurement', 'sudah_po', 'selesai', 'approved'], true);
            $mprPoDone = in_array($item->status, ['sudah_po', 'selesai'], true);
            $mprDone = $item->status === 'selesai';
            $isRejected = $item->status === 'rejected' && ! $needsReuploadAfterRevision;
        @endphp
        <div class="grid grid-cols-1 sm:grid-cols-5 gap-3 text-xs">
            <div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
                <span class="font-black text-emerald-700 dark:text-emerald-300 block">1. Form MPR Dibuat</span>
                <span class="text-[11px] text-emerald-600 dark:text-emerald-400">{{ $item->created_at->format('d M Y H:i') }}</span>
            </div>
            <div class="p-3 rounded-2xl {{ $step2Done ? 'bg-emerald-50 border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-800' : 'bg-amber-50 border-amber-200 dark:bg-amber-950/30 dark:border-amber-800' }} border">
                <span class="font-black {{ $step2Done ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }} block">2. Cetak &amp; TTD Pimpinan</span>
                <span class="text-[11px] {{ $step2Done ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-300' }}">
                    {{ $needsReuploadAfterRevision ? 'Revisi — cetak ulang & minta TTD' : ($step2Done ? 'Berkas discan & bertanda tangan' : 'Cetak form untuk TTD pimpinan') }}
                </span>
            </div>
            <div class="p-3 rounded-2xl {{ $step2Done ? 'bg-emerald-50 border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-800' : 'bg-slate-50 border-slate-200 dark:bg-slate-900 dark:border-slate-700' }} border">
                <span class="font-black {{ $step2Done ? 'text-emerald-700 dark:text-emerald-300' : 'text-slate-500' }} block">3. Kirim ke Procurement</span>
                <span class="text-[11px] {{ $step2Done ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                    {{ $item->submitted_to_hrd_at && $step2Done ? $item->submitted_to_hrd_at->format('d M Y H:i') : 'Menunggu unggahan scan' }}
                </span>
            </div>
            <div class="p-3 rounded-2xl {{ $mprPoDone ? 'bg-emerald-50 border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-800' : ($mprProcessed ? 'bg-sky-50 border-sky-200 dark:bg-sky-950/30 dark:border-sky-800' : ($isRejected ? 'bg-rose-50 border-rose-200 dark:bg-rose-950/30 dark:border-rose-800' : 'bg-slate-50 border-slate-200 dark:bg-slate-900 dark:border-slate-700')) }} border">
                <span class="font-black {{ $mprPoDone ? 'text-emerald-700 dark:text-emerald-300' : ($mprProcessed ? 'text-sky-700 dark:text-sky-300' : ($isRejected ? 'text-rose-700 dark:text-rose-300' : 'text-slate-500')) }} block">4. Proses / Status PO</span>
                <span class="text-[11px] {{ $mprPoDone ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                    @if($mprPoDone)
                        Sudah di-PO{{ $item->po_number ? ' (' . $item->po_number . ')' : '' }}
                    @elseif($mprProcessed)
                        Sedang diproses Procurement
                    @elseif($isRejected)
                        Ditolak {{ optional($item->hrd_rejected_at)->format('d M Y H:i') }}
                    @else
                        Menunggu review Procurement
                    @endif
                </span>
            </div>
            <div class="p-3 rounded-2xl {{ $mprDone ? 'bg-emerald-50 border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-800' : 'bg-slate-50 border-slate-200 dark:bg-slate-900 dark:border-slate-700' }} border">
                <span class="font-black {{ $mprDone ? 'text-emerald-700 dark:text-emerald-300' : 'text-slate-500' }} block">5. Selesai / Diterima</span>
                <span class="text-[11px] {{ $mprDone ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                    {{ $mprDone ? optional($item->mpr_completed_at)->format('d M Y H:i') : 'Menunggu penyelesaian PO' }}
                </span>
            </div>
        </div>
    @endif
</div>
