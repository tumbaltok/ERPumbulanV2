@php
    $badgeMap = [
        'draft' => ['bg-slate-100 text-slate-700 border-slate-200', 'bg-slate-400', 'Draft'],
        'menunggu_upload_ttd' => ['bg-amber-50 text-amber-700 border-amber-200', 'bg-amber-500 animate-pulse', $uploadLabel ?? 'Menunggu Upload TTD'],
        'menunggu_approval_hrd' => ['bg-indigo-50 text-indigo-700 border-indigo-200', 'bg-indigo-500 animate-pulse', $pendingLabel ?? 'Menunggu Approval HRD'],
        'menunggu_pencairan_finance' => ['bg-amber-50 text-amber-800 border-amber-300', 'bg-amber-500 animate-pulse', 'Diketahui — Antrean Finance'],
        'dicairkan' => ['bg-emerald-50 text-emerald-700 border-emerald-200', 'bg-emerald-500', 'Dana Dicairkan Finance'],
        'menunggu_approval_procurement' => ['bg-indigo-50 text-indigo-700 border-indigo-200', 'bg-indigo-500 animate-pulse', 'Menunggu Review Procurement'],
        'diproses_procurement' => ['bg-sky-50 text-sky-700 border-sky-200', 'bg-sky-500', 'Diproses Procurement'],
        'sudah_po' => ['bg-teal-50 text-teal-700 border-teal-200', 'bg-teal-500', 'Sudah di-PO'],
        'selesai' => ['bg-emerald-50 text-emerald-700 border-emerald-200', 'bg-emerald-500', 'Selesai / Diterima'],
        'approved' => ['bg-emerald-50 text-emerald-700 border-emerald-200', 'bg-emerald-500', 'Disetujui'],
        'rejected' => ['bg-rose-50 text-rose-700 border-rose-200', 'bg-rose-500', 'Ditolak'],
    ];
    [$classes, $dot, $label] = $badgeMap[$status] ?? ['bg-slate-100 text-slate-700 border-slate-200', 'bg-slate-400', ucfirst($status)];
@endphp
<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-bold border {{ $classes }}">
    <span class="w-1.5 h-1.5 rounded-full {{ $dot }}"></span>
    <span>{{ $label }}</span>
</span>
