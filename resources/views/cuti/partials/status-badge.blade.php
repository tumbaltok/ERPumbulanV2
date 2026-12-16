@php
    $badgeMap = [
        'draft' => ['bg-slate-100 text-slate-700 border-slate-200', 'bg-slate-400', 'Draft'],
        'menunggu_upload_ttd' => ['bg-amber-50 text-amber-700 border-amber-200', 'bg-amber-500 animate-pulse', $uploadLabel ?? 'Menunggu Upload TTD'],
        'menunggu_approval_hrd' => ['bg-indigo-50 text-indigo-700 border-indigo-200', 'bg-indigo-500 animate-pulse', 'Menunggu Approval HRD'],
        'approved' => ['bg-emerald-50 text-emerald-700 border-emerald-200', 'bg-emerald-500', 'Disetujui HRD'],
        'rejected' => ['bg-rose-50 text-rose-700 border-rose-200', 'bg-rose-500', 'Ditolak HRD'],
    ];
    [$classes, $dot, $label] = $badgeMap[$status] ?? ['bg-slate-100 text-slate-700 border-slate-200', 'bg-slate-400', ucfirst($status)];
@endphp
<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-bold border {{ $classes }}">
    <span class="w-1.5 h-1.5 rounded-full {{ $dot }}"></span>
    <span>{{ $label }}</span>
</span>
