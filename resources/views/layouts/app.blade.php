<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal ERP') | PT Meta Adhya Tirta Umbulan</title>
    <link rel="icon" type="image/png" href="{{ asset('images/iconfav.png') }}">
    @include('partials.pwa-head')
    <script>
        (function () {
            var savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
                if (!savedTheme) localStorage.setItem('theme', 'light');
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .sidebar-scroll { scrollbar-width: thin; scrollbar-color: rgba(148, 163, 184, 0.45) transparent; }
        .sidebar-scroll::-webkit-scrollbar { width: 5px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.45); border-radius: 9999px; }
        .sidebar-scroll::-webkit-scrollbar-thumb:hover { background: rgba(14, 165, 233, 0.65); }
        .sidebar-dropdown-panel {
            display: grid;
            grid-template-rows: 0fr;
            opacity: 0;
            transform: translateY(-6px);
            visibility: hidden;
            pointer-events: none;
            transition:
                grid-template-rows 0.36s cubic-bezier(0.22, 1, 0.36, 1),
                opacity 0.26s ease,
                transform 0.36s cubic-bezier(0.22, 1, 0.36, 1),
                visibility 0s linear 0.36s;
        }
        .sidebar-dropdown-panel.is-open {
            grid-template-rows: 1fr;
            opacity: 1;
            transform: translateY(0);
            visibility: visible;
            pointer-events: auto;
            transition:
                grid-template-rows 0.36s cubic-bezier(0.22, 1, 0.36, 1),
                opacity 0.28s ease 0.04s,
                transform 0.36s cubic-bezier(0.22, 1, 0.36, 1),
                visibility 0s linear 0s;
        }
        .sidebar-dropdown-inner {
            overflow: hidden;
            min-height: 0;
        }
    </style>
    @stack('styles')
</head>
<body class="bg-slate-50 dark:bg-slate-950 h-screen overflow-hidden text-slate-800 dark:text-slate-100 flex transition-colors duration-200">
    @php
        $authUser = Auth::user();
        $canSubmitCuti = $authUser?->canSubmitCuti() ?? false;
        $canSubmitCar = $authUser?->canSubmitCar() ?? false;
        $canSubmitMpr = $authUser?->canSubmitMpr() ?? false;

        $canReviewCuti = $authUser?->canReviewCuti() ?? false;
        $canReviewCarStage1 = $authUser?->canReviewCarStage1() ?? false;
        $canDisburseCar = $authUser?->canDisburseCar() ?? false;
        $canAccessCarReview = $authUser?->canAccessCarReview() ?? false;
        $canReviewMpr = $authUser?->canReviewMpr() ?? false;
        $canManageSchedule = $authUser?->canManageSchedule() ?? false;
        $canManageAccounts = $authUser?->canManageAccounts() ?? false;
        $canManageTraffic = $authUser?->canManageTraffic() ?? false;
        $canViewReports = $authUser?->canViewReports() ?? false;
        $hasAnyReviewMenu = $authUser?->hasAnyReviewMenu() ?? false;
        $hasAnyAdminMenu = $authUser?->hasAnyAdminMenu() ?? false;

        $hrdPendingBadge = $canReviewCuti
            ? \App\Models\PengajuanCuti::where('status', \App\Models\PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD)->count()
            : 0;
        $myUploadPendingBadge = ($authUser && $canSubmitCuti)
            ? \App\Models\PengajuanCuti::where('user_id', $authUser->id)
                ->whereIn('status', [\App\Models\PengajuanCuti::STATUS_DRAFT, \App\Models\PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD])
                ->count()
            : 0;

        $hrdCarPendingBadge = 0;
        if ($canReviewCarStage1) {
            $hrdCarPendingBadge += \App\Models\PengajuanCar::where('status', \App\Models\Procurement::STATUS_MENUNGGU_APPROVAL_HRD)->count();
        }
        if ($canDisburseCar) {
            $hrdCarPendingBadge += \App\Models\PengajuanCar::where('status', \App\Models\Procurement::STATUS_MENUNGGU_PENCAIRAN_FINANCE)->count();
        }

        $hrdMprPendingBadge = $canReviewMpr
            ? \App\Models\PengajuanMpr::whereIn('status', [
                \App\Models\Procurement::STATUS_MENUNGGU_APPROVAL_PROCUREMENT,
                \App\Models\Procurement::STATUS_MENUNGGU_APPROVAL_HRD,
            ])->count()
            : 0;

        $myCarPendingBadge = ($authUser && $canSubmitCar)
            ? \App\Models\PengajuanCar::where('user_id', $authUser->id)
                ->whereIn('status', [\App\Models\Procurement::STATUS_DRAFT, \App\Models\Procurement::STATUS_MENUNGGU_UPLOAD_TTD])
                ->count()
            : 0;
        $myMprPendingBadge = ($authUser && $canSubmitMpr)
            ? \App\Models\PengajuanMpr::where('user_id', $authUser->id)
                ->whereIn('status', [\App\Models\Procurement::STATUS_DRAFT, \App\Models\Procurement::STATUS_MENUNGGU_UPLOAD_TTD])
                ->count()
            : 0;
        $unreadNotifications = $authUser
            ? $authUser->unreadNotifications()->latest()->take(8)->get()
            : collect();
        $unreadNotificationCount = $authUser
            ? $authUser->unreadNotifications()->count()
            : 0;
    @endphp

    {{-- Sidebar Navigasi Utama --}}
    <aside id="sidebarApp" class="fixed inset-y-0 left-0 z-40 w-72 h-screen max-h-screen bg-white dark:bg-slate-900 border-r border-slate-200/90 dark:border-slate-800 flex flex-col justify-between overflow-hidden transform -translate-x-full md:translate-x-0 md:static transition-transform duration-300 shrink-0 shadow-2xl md:shadow-none">
        <div class="flex flex-col flex-1 min-h-0 overflow-hidden">
            {{-- Header Sidebar --}}
            <div class="px-5 py-3.5 border-b border-slate-200/80 dark:border-slate-800 flex items-center justify-between h-18 shrink-0">
                <a href="{{ route('dashboard') }}" class="flex items-center space-x-3 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-white via-sky-50 to-cyan-50 dark:from-slate-800 dark:to-slate-900 p-1 shadow-sm border border-slate-200 dark:border-slate-700 shrink-0 overflow-hidden">
                        <img src="{{ asset('images/iconfav.png') }}" alt="Logo META" class="w-full h-full object-contain rounded-full">
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-extrabold tracking-wide text-[11px] text-slate-800 dark:text-white leading-tight">
                            META Adhya Tirta Umbulan
                        </h2>
                        <span class="text-[9px] font-bold tracking-widest text-sky-600 dark:text-sky-400 uppercase block mt-0.5">
                            ERP
                        </span>
                    </div>
                </a>
                <button type="button" onclick="toggleSidebar(false)" class="md:hidden text-slate-400 hover:text-rose-600 p-2 rounded-xl hover:bg-rose-50 cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            {{-- Navigasi (Scrollable di dalam sidebar agar seluruh menu & footer selalu terjangkau) --}}
            <nav id="sidebarNav" class="p-3 space-y-1 flex-1 min-h-0 overflow-y-auto sidebar-scroll">
                <div class="px-2 pt-1 pb-1">
                    <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase flex items-center gap-2">
                        <span>Menu Utama</span>
                        <span class="flex-1 h-px bg-slate-200 dark:bg-slate-800"></span>
                    </span>
                </div>

                @php $isDashboard = request()->routeIs('dashboard'); @endphp
                <a href="{{ route('dashboard') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-[13px] transition-all {{ $isDashboard ? 'bg-sky-500/10 text-sky-700 dark:text-sky-200 font-bold border border-sky-300/80 dark:border-sky-500/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/90 dark:hover:bg-slate-800/70 font-medium' }}">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isDashboard ? 'bg-gradient-to-br from-sky-500 to-cyan-600 text-white shadow-md shadow-sky-500/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                            <i class="fa-solid fa-gauge-high text-sm"></i>
                        </div>
                        <span>Dashboard</span>
                    </div>
                </a>

                @if($canSubmitCuti)
                    <div class="px-2 pt-3 pb-1">
                        <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase flex items-center gap-2">
                            <span>Fasilitas Cuti</span>
                            <span class="flex-1 h-px bg-slate-200 dark:bg-slate-800"></span>
                        </span>
                    </div>

                    @php $isCutiCreate = request()->routeIs('cuti.create'); @endphp
                    <a href="{{ route('cuti.create') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-[13px] transition-all {{ $isCutiCreate ? 'bg-sky-500/10 text-sky-700 dark:text-sky-200 font-bold border border-sky-300/80 dark:border-sky-500/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/90 dark:hover:bg-slate-800/70 font-medium' }}">
                        <div class="flex items-center space-x-3">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isCutiCreate ? 'bg-gradient-to-br from-sky-500 to-cyan-600 text-white shadow-md shadow-sky-500/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                                <i class="fa-solid fa-calendar-plus text-sm"></i>
                            </div>
                            <span>Ajukan Cuti / Ijin</span>
                        </div>
                    </a>

                    @php $isCutiList = request()->routeIs('cuti.index') || request()->routeIs('cuti.show') || request()->routeIs('cuti.edit'); @endphp
                    <a href="{{ route('cuti.index') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-[13px] transition-all {{ $isCutiList ? 'bg-sky-500/10 text-sky-700 dark:text-sky-200 font-bold border border-sky-300/80 dark:border-sky-500/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/90 dark:hover:bg-slate-800/70 font-medium' }}">
                        <div class="flex items-center space-x-3">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isCutiList ? 'bg-gradient-to-br from-sky-500 to-cyan-600 text-white shadow-md shadow-sky-500/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                                <i class="fa-solid fa-folder-open text-sm"></i>
                            </div>
                            <span>Pengajuan Saya</span>
                        </div>
                        @if($myUploadPendingBadge > 0)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-white">{{ $myUploadPendingBadge }}</span>
                        @endif
                    </a>
                @endif

                @if($canSubmitCar)
                    <div class="px-2 pt-3 pb-1">
                        <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase flex items-center gap-2">
                            <span>Pengajuan CAR</span>
                            <span class="flex-1 h-px bg-slate-200 dark:bg-slate-800"></span>
                        </span>
                    </div>

                    @php $isCarCreate = request()->routeIs('car.create'); @endphp
                    <a href="{{ route('car.create') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-[13px] transition-all {{ $isCarCreate ? 'bg-teal-500/10 text-teal-700 dark:text-teal-200 font-bold border border-teal-300/80 dark:border-teal-500/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/90 dark:hover:bg-slate-800/70 font-medium' }}">
                        <div class="flex items-center space-x-3">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isCarCreate ? 'bg-gradient-to-br from-teal-500 to-cyan-600 text-white shadow-md shadow-teal-500/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                                <i class="fa-solid fa-file-invoice-dollar text-sm"></i>
                            </div>
                            <span>Ajukan CAR</span>
                        </div>
                    </a>

                    @php $isCarList = request()->routeIs('car.index') || request()->routeIs('car.show') || request()->routeIs('car.edit'); @endphp
                    <a href="{{ route('car.index') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-[13px] transition-all {{ $isCarList ? 'bg-teal-500/10 text-teal-700 dark:text-teal-200 font-bold border border-teal-300/80 dark:border-teal-500/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/90 dark:hover:bg-slate-800/70 font-medium' }}">
                        <div class="flex items-center space-x-3">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isCarList ? 'bg-gradient-to-br from-teal-500 to-cyan-600 text-white shadow-md shadow-teal-500/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                                <i class="fa-solid fa-receipt text-sm"></i>
                            </div>
                            <span>Pengajuan CAR Saya</span>
                        </div>
                        @if($myCarPendingBadge > 0)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-white">{{ $myCarPendingBadge }}</span>
                        @endif
                    </a>
                @endif

                @if($canSubmitMpr)
                    <div class="px-2 pt-3 pb-1">
                        <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase flex items-center gap-2">
                            <span>Pengajuan MPR</span>
                            <span class="flex-1 h-px bg-slate-200 dark:bg-slate-800"></span>
                        </span>
                    </div>

                    @php $isMprCreate = request()->routeIs('mpr.create'); @endphp
                    <a href="{{ route('mpr.create') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-[13px] transition-all {{ $isMprCreate ? 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-200 font-bold border border-indigo-300/80 dark:border-indigo-500/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/90 dark:hover:bg-slate-800/70 font-medium' }}">
                        <div class="flex items-center space-x-3">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isMprCreate ? 'bg-gradient-to-br from-indigo-500 to-sky-600 text-white shadow-md shadow-indigo-500/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                                <i class="fa-solid fa-boxes-packing text-sm"></i>
                            </div>
                            <span>Ajukan MPR</span>
                        </div>
                    </a>

                    @php $isMprList = request()->routeIs('mpr.index') || request()->routeIs('mpr.show') || request()->routeIs('mpr.edit'); @endphp
                    <a href="{{ route('mpr.index') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-[13px] transition-all {{ $isMprList ? 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-200 font-bold border border-indigo-300/80 dark:border-indigo-500/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/90 dark:hover:bg-slate-800/70 font-medium' }}">
                        <div class="flex items-center space-x-3">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isMprList ? 'bg-gradient-to-br from-indigo-500 to-sky-600 text-white shadow-md shadow-indigo-500/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                                <i class="fa-solid fa-clipboard-list text-sm"></i>
                            </div>
                            <span>Pengajuan MPR Saya</span>
                        </div>
                        @if($myMprPendingBadge > 0)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-white">{{ $myMprPendingBadge }}</span>
                        @endif
                    </a>
                @endif

                @if($hasAnyAdminMenu)
                    <div class="px-2 pt-3 pb-1">
                        <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase flex items-center gap-2">
                            <span>Manajemen &amp; Admin</span>
                            <span class="flex-1 h-px bg-slate-200 dark:bg-slate-800"></span>
                        </span>
                    </div>

                    @if($hasAnyReviewMenu)
                        @php
                            $isHrdCuti = request()->routeIs('hrd.cuti.*');
                            $isHrdCar = request()->routeIs('hrd.car.*');
                            $isHrdMpr = request()->routeIs('hrd.mpr.*');
                            $isHrdReviewAny = $isHrdCuti || $isHrdCar || $isHrdMpr;
                            $totalHrdReviewPending = $hrdPendingBadge + $hrdCarPendingBadge + $hrdMprPendingBadge;
                        @endphp
                        <div>
                            <button type="button"
                                    onclick="toggleHrdReviewDropdown()"
                                    id="hrdReviewDropdownBtn"
                                    aria-expanded="{{ $isHrdReviewAny ? 'true' : 'false' }}"
                                    class="w-full flex items-center justify-between px-3 py-2.5 rounded-2xl text-[13px] transition-all cursor-pointer {{ $isHrdReviewAny ? 'bg-sky-500/10 text-sky-700 dark:text-sky-200 font-bold border border-sky-300/80 dark:border-sky-500/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/90 dark:hover:bg-slate-800/70 font-medium' }}">
                                <div class="flex items-center space-x-3">
                                    <div class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isHrdReviewAny ? 'bg-gradient-to-br from-sky-500 to-cyan-600 text-white shadow-md shadow-sky-500/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                                        <i class="fa-solid fa-clipboard-check text-sm"></i>
                                    </div>
                                    <span>Review &amp; Approval</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    @if($totalHrdReviewPending > 0)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500 text-white animate-pulse">{{ $totalHrdReviewPending }}</span>
                                    @endif
                                    <i id="hrdReviewChevron" class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-300 ease-out {{ $isHrdReviewAny ? 'rotate-180' : '' }}"></i>
                                </div>
                            </button>

                            <div id="hrdReviewSubmenu"
                                 aria-hidden="{{ $isHrdReviewAny ? 'false' : 'true' }}"
                                 class="sidebar-dropdown-panel {{ $isHrdReviewAny ? 'is-open' : '' }}"
                                 @unless($isHrdReviewAny) inert @endunless>
                                <div class="sidebar-dropdown-inner">
                                    <div class="pt-1.5 ml-4 pl-3 border-l-2 border-slate-200 dark:border-slate-700 space-y-1">
                                        @if($canReviewCuti)
                                            <a href="{{ route('hrd.cuti.index') }}"
                                               class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ $isHrdCuti ? 'bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 font-bold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/70 font-medium' }}">
                                                <span class="flex items-center gap-2">
                                                    <i class="fa-solid fa-calendar-check w-4 text-center text-sky-600 dark:text-sky-400"></i>
                                                    <span>CUTI</span>
                                                </span>
                                                @if($hrdPendingBadge > 0)
                                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-500 text-white">{{ $hrdPendingBadge }}</span>
                                                @endif
                                            </a>
                                        @endif

                                        @if($canAccessCarReview)
                                            <a href="{{ route('hrd.car.index') }}"
                                               class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ $isHrdCar ? 'bg-teal-50 dark:bg-teal-950/50 text-teal-700 dark:text-teal-300 font-bold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/70 font-medium' }}">
                                                <span class="flex items-center gap-2">
                                                    <i class="fa-solid fa-file-invoice-dollar w-4 text-center text-teal-600 dark:text-teal-400"></i>
                                                    <span>CAR</span>
                                                </span>
                                                @if($hrdCarPendingBadge > 0)
                                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-500 text-white">{{ $hrdCarPendingBadge }}</span>
                                                @endif
                                            </a>
                                        @endif

                                        @if($canReviewMpr)
                                            <a href="{{ route('hrd.mpr.index') }}"
                                               class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all {{ $isHrdMpr ? 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/70 font-medium' }}">
                                                <span class="flex items-center gap-2">
                                                    <i class="fa-solid fa-boxes-packing w-4 text-center text-indigo-600 dark:text-indigo-400"></i>
                                                    <span>MPR</span>
                                                </span>
                                                @if($hrdMprPendingBadge > 0)
                                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-500 text-white">{{ $hrdMprPendingBadge }}</span>
                                                @endif
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($canManageAccounts)
                        @php $isAdminAccounts = request()->routeIs('admin.accounts.*'); @endphp
                        <a href="{{ route('admin.accounts.index') }}"
                           class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-[13px] transition-all {{ $isAdminAccounts ? 'bg-amber-500/10 text-amber-700 dark:text-amber-200 font-bold border border-amber-300/80 dark:border-amber-500/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/90 dark:hover:bg-slate-800/70 font-medium' }}">
                            <div class="flex items-center space-x-3">
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isAdminAccounts ? 'bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-md shadow-amber-500/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                                    <i class="fa-solid fa-user-shield text-sm"></i>
                                </div>
                                <span>Settingan Akun Karyawan</span>
                            </div>
                        </a>
                    @endif

                    @if($canManageSchedule)
                        @php $isHrdKaryawan = request()->routeIs('hrd.karyawan.*'); @endphp
                        <a href="{{ route('hrd.karyawan.index') }}"
                           class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-[13px] transition-all {{ $isHrdKaryawan ? 'bg-sky-500/10 text-sky-700 dark:text-sky-200 font-bold border border-sky-300/80 dark:border-sky-500/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/90 dark:hover:bg-slate-800/70 font-medium' }}">
                            <div class="flex items-center space-x-3">
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isHrdKaryawan ? 'bg-gradient-to-br from-sky-500 to-cyan-600 text-white shadow-md shadow-sky-500/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                                    <i class="fa-solid fa-users-gear text-sm"></i>
                                </div>
                                <span>Jadwal &amp; Kuota Karyawan</span>
                            </div>
                        </a>

                        @php $isHrdStations = request()->routeIs('hrd.stations.*'); @endphp
                        <a href="{{ route('hrd.stations.index') }}"
                           class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-[13px] transition-all {{ $isHrdStations ? 'bg-sky-500/10 text-sky-700 dark:text-sky-200 font-bold border border-sky-300/80 dark:border-sky-500/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/90 dark:hover:bg-slate-800/70 font-medium' }}">
                            <div class="flex items-center space-x-3">
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isHrdStations ? 'bg-gradient-to-br from-sky-500 to-cyan-600 text-white shadow-md shadow-sky-500/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                                    <i class="fa-solid fa-map-location-dot text-sm"></i>
                                </div>
                                <span>Tempat / Lokasi Kerja</span>
                            </div>
                        </a>

                        @php $isHrdHolidays = request()->routeIs('hrd.holidays.*'); @endphp
                        <a href="{{ route('hrd.holidays.index') }}"
                           class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-[13px] transition-all {{ $isHrdHolidays ? 'bg-sky-500/10 text-sky-700 dark:text-sky-200 font-bold border border-sky-300/80 dark:border-sky-500/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/90 dark:hover:bg-slate-800/70 font-medium' }}">
                            <div class="flex items-center space-x-3">
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isHrdHolidays ? 'bg-gradient-to-br from-sky-500 to-cyan-600 text-white shadow-md shadow-sky-500/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                                    <i class="fa-solid fa-calendar-xmark text-sm"></i>
                                </div>
                                <span>Hari Libur Nasional</span>
                            </div>
                        </a>
                    @endif

                    @if($canViewReports)
                        @php $isHrdLaporan = request()->routeIs('hrd.laporan.*'); @endphp
                        <a href="{{ route('hrd.laporan.index') }}"
                           class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-[13px] transition-all {{ $isHrdLaporan ? 'bg-sky-500/10 text-sky-700 dark:text-sky-200 font-bold border border-sky-300/80 dark:border-sky-500/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/90 dark:hover:bg-slate-800/70 font-medium' }}">
                            <div class="flex items-center space-x-3">
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isHrdLaporan ? 'bg-gradient-to-br from-sky-500 to-cyan-600 text-white shadow-md shadow-sky-500/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                                    <i class="fa-solid fa-file-csv text-sm"></i>
                                </div>
                                <span>Laporan &amp; Export CSV</span>
                            </div>
                        </a>
                    @endif

                    @if($canManageTraffic)
                        @php $isAdminTraffic = request()->routeIs('admin.traffic.*'); @endphp
                        <a href="{{ route('admin.traffic.index') }}"
                           class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-[13px] transition-all {{ $isAdminTraffic ? 'bg-violet-500/10 text-violet-700 dark:text-violet-200 font-bold border border-violet-300/80 dark:border-violet-500/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/90 dark:hover:bg-slate-800/70 font-medium' }}">
                            <div class="flex items-center space-x-3">
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isAdminTraffic ? 'bg-gradient-to-br from-violet-500 to-indigo-600 text-white shadow-md shadow-violet-500/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                                    <i class="fa-solid fa-diagram-project text-sm"></i>
                                </div>
                                <span>Pengaturan Alur Traffic</span>
                            </div>
                        </a>
                    @endif
                @endif

                <div class="px-2 pt-3 pb-1">
                    <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase flex items-center gap-2">
                        <span>Akun</span>
                        <span class="flex-1 h-px bg-slate-200 dark:bg-slate-800"></span>
                    </span>
                </div>

                @php $isProfile = request()->routeIs('profile.*'); @endphp
                <a href="{{ route('profile.edit') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-[13px] transition-all {{ $isProfile ? 'bg-sky-500/10 text-sky-700 dark:text-sky-200 font-bold border border-sky-300/80 dark:border-sky-500/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/90 dark:hover:bg-slate-800/70 font-medium' }}">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isProfile ? 'bg-gradient-to-br from-sky-500 to-cyan-600 text-white shadow-md shadow-sky-500/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                            <i class="fa-solid fa-user-gear text-sm"></i>
                        </div>
                        <span>Profil Saya</span>
                    </div>
                </a>
            </nav>
        </div>

        {{-- Footer Sidebar --}}
        <div class="p-3.5 border-t border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 shrink-0">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"
                        class="w-full flex items-center space-x-3 px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/15 transition-colors cursor-pointer">
                    <div class="w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200/80 dark:border-rose-500/20 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-arrow-right-from-bracket text-sm"></i>
                    </div>
                    <span>Keluar Aplikasi</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Backdrop Mobile --}}
    <div id="sidebarBackdrop" onclick="toggleSidebar(false)" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-30 hidden md:hidden"></div>

    {{-- Shell Utama --}}
    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-y-auto bg-slate-50/90 dark:bg-slate-950 transition-colors">
        {{-- Top Navbar Frosted Glass --}}
        <header class="bg-white/85 dark:bg-slate-900/85 backdrop-blur-xl border-b border-slate-200/80 dark:border-slate-800 px-4 sm:px-6 py-3 flex justify-between items-center gap-3 sticky top-0 z-20">
            <div class="flex items-center space-x-3 min-w-0">
                <button type="button" onclick="toggleSidebar(true)" class="md:hidden text-slate-600 dark:text-slate-300 hover:text-sky-600 p-2 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 cursor-pointer">
                    <i class="fa-solid fa-bars-staggered text-base"></i>
                </button>
            </div>

            <div class="hidden lg:flex flex-col items-center justify-center text-center px-4 py-1.5 bg-slate-50 dark:bg-slate-800/90 border border-slate-200/80 dark:border-slate-700/80 rounded-2xl">
                <div class="flex items-center space-x-2 text-sky-600 dark:text-sky-400 font-mono tabular-nums font-black text-sm tracking-wider">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span>
                    <span id="headerDigitalClock">{{ now()->format('H:i:s') }} WIB</span>
                </div>
                <span id="headerDateDisplay" class="text-[10px] text-slate-500 dark:text-slate-400 font-semibold">
                    {{ now()->translatedFormat('l, d F Y') }}
                </span>
            </div>

            <div class="flex items-center space-x-2.5 shrink-0 relative">
                <button type="button"
                        onclick="window.triggerPwaInstall && window.triggerPwaInstall()"
                        class="hidden js-pwa-install-btn items-center gap-1.5 px-3 py-2 rounded-2xl bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 hover:bg-sky-100 border border-sky-200 dark:border-sky-800 text-xs font-bold transition-all cursor-pointer"
                        title="Pasang Aplikasi ke Perangkat">
                    <i class="fa-solid fa-download text-xs"></i>
                    <span class="hidden sm:inline">Install App</span>
                </button>

                {{-- Notifikasi Bell --}}
                <div class="relative" id="notificationWrapper">
                    <button type="button" onclick="toggleNotificationDropdown()" id="notificationBtn"
                            class="relative w-10 h-10 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-sky-50 hover:text-sky-600 border border-slate-200 dark:border-slate-700 flex items-center justify-center transition-all cursor-pointer"
                            title="Notifikasi">
                        <i class="fa-solid fa-bell text-sm"></i>
                        @if($unreadNotificationCount > 0)
                            <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-black flex items-center justify-center shadow-sm">
                                {{ $unreadNotificationCount > 9 ? '9+' : $unreadNotificationCount }}
                            </span>
                        @endif
                    </button>

                    <div id="notificationDropdown"
                         class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl overflow-hidden z-50">
                        <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-slate-50/80 dark:bg-slate-800/70">
                            <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100">Notifikasi ({{ $unreadNotificationCount }})</span>
                            @if($unreadNotificationCount > 0)
                                <form action="{{ route('notifications.read_all') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-[11px] font-bold text-sky-600 hover:underline cursor-pointer">
                                        Tandai Semua Dibaca
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div class="max-h-80 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($unreadNotifications as $notif)
                                <form action="{{ route('notifications.read', $notif->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-4 py-3 hover:bg-sky-50/60 dark:hover:bg-slate-800/70 transition-colors cursor-pointer block">
                                        <div class="flex items-start justify-between gap-2">
                                            <span class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ $notif->data['title'] ?? 'Pembaruan Cuti' }}</span>
                                            <span class="text-[10px] text-slate-400 shrink-0">{{ $notif->created_at->diffForHumans() }}</span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 line-clamp-2">{{ $notif->data['message'] ?? '' }}</p>
                                    </button>
                                </form>
                            @empty
                                <div class="px-4 py-8 text-center text-xs text-slate-400">
                                    <i class="fa-regular fa-bell-slash text-lg mb-1.5 block"></i>
                                    Tidak ada notifikasi baru.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <button type="button" onclick="toggleThemeMode()" id="themeToggleBtn"
                        class="w-10 h-10 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-sky-50 hover:text-sky-600 border border-slate-200 dark:border-slate-700 flex items-center justify-center transition-all cursor-pointer"
                        title="Ubah Tema">
                    <i id="themeToggleIcon" class="fa-solid fa-sun text-amber-500 text-sm"></i>
                </button>

                <div class="relative" id="profileMenuWrapper">
                    <button type="button" onclick="toggleProfileDropdown()" id="profileMenuBtn"
                            class="flex items-center gap-2.5 pl-3.5 pr-2 py-1.5 rounded-2xl bg-slate-100/80 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:border-sky-300 transition-all cursor-pointer">
                        <div class="hidden sm:block text-right">
                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 leading-tight max-w-[160px] truncate">{{ $authUser->name }}</p>
                        </div>
                        <x-user-avatar :user="$authUser" size="sm" />
                    </button>

                    <div id="profileMenuDropdown"
                         class="hidden absolute right-0 mt-2 w-56 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl overflow-hidden z-50 py-1.5 text-xs">
                        <div class="px-4 py-2 border-b border-slate-100 dark:border-slate-800">
                            <p class="font-bold text-slate-800 dark:text-slate-100 truncate">{{ $authUser->name }}</p>
                        </div>
                        <a href="{{ route('profile.edit') }}"
                           class="flex items-center gap-2.5 px-4 py-2.5 text-slate-700 dark:text-slate-200 hover:bg-sky-50 dark:hover:bg-slate-800 font-semibold">
                            <i class="fa-solid fa-user-gear text-sky-600 w-4 text-center"></i>
                            <span>Profil &amp; Foto Saya</span>
                        </a>
                        <form action="{{ route('logout') }}" method="POST" class="border-t border-slate-100 dark:border-slate-800 mt-1 pt-1">
                            @csrf
                            <button type="submit"
                                    class="w-full flex items-center gap-2.5 px-4 py-2.5 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 font-bold text-left cursor-pointer">
                                <i class="fa-solid fa-arrow-right-from-bracket w-4 text-center"></i>
                                <span>Keluar Aplikasi</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- Konten --}}
        <main id="mainContent" class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto space-y-6">
            @if (session('success'))
                <div class="p-4 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/70 text-emerald-800 dark:text-emerald-200 rounded-2xl text-xs sm:text-sm font-semibold flex items-start gap-3 shadow-xs">
                    <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div class="flex-1 pt-1">{{ session('success') }}</div>
                </div>
            @endif

            @if (session('error'))
                <div class="p-4 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/70 text-rose-800 dark:text-rose-200 rounded-2xl text-xs sm:text-sm font-semibold flex items-start gap-3 shadow-xs">
                    <div class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-circle-exclamation"></i>
                    </div>
                    <div class="flex-1 pt-1">{{ session('error') }}</div>
                </div>
            @endif

            @if (session('info'))
                <div class="p-4 bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800/70 text-sky-800 dark:text-sky-200 rounded-2xl text-xs sm:text-sm font-semibold flex items-start gap-3 shadow-xs">
                    <div class="w-8 h-8 rounded-xl bg-sky-500 text-white flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-circle-info"></i>
                    </div>
                    <div class="flex-1 pt-1">{{ session('info') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/70 text-rose-800 dark:text-rose-200 rounded-2xl text-xs sm:text-sm shadow-xs">
                    <div class="font-bold mb-1 flex items-center gap-2">
                        <i class="fa-solid fa-triangle-exclamation text-rose-500"></i>
                        <span>Terjadi Kesalahan Validasi:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        function toggleSidebar(open) {
            const sidebar = document.getElementById('sidebarApp');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (!sidebar || !backdrop) return;
            if (open) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }

        function syncThemeIcon() {
            const isDark = document.documentElement.classList.contains('dark');
            const icon = document.getElementById('themeToggleIcon');
            if (icon) {
                icon.className = isDark ? 'fa-solid fa-moon text-sky-300 text-sm' : 'fa-solid fa-sun text-amber-500 text-sm';
            }
        }

        function toggleThemeMode() {
            const html = document.documentElement;
            const willDark = !html.classList.contains('dark');
            html.classList.toggle('dark', willDark);
            localStorage.setItem('theme', willDark ? 'dark' : 'light');
            syncThemeIcon();
        }

        function updateHeaderClock() {
            const clockEl = document.getElementById('headerDigitalClock');
            if (!clockEl) return;
            const now = new Date();
            const pad = (n) => String(n).padStart(2, '0');
            clockEl.textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())} WIB`;
        }

        function toggleHrdReviewDropdown() {
            const submenu = document.getElementById('hrdReviewSubmenu');
            const chevron = document.getElementById('hrdReviewChevron');
            const btn = document.getElementById('hrdReviewDropdownBtn');
            if (!submenu) return;
            const willOpen = !submenu.classList.contains('is-open');
            submenu.classList.toggle('is-open', willOpen);
            submenu.setAttribute('aria-hidden', willOpen ? 'false' : 'true');
            submenu.inert = !willOpen;
            if (chevron) chevron.classList.toggle('rotate-180', willOpen);
            if (btn) btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        }

        function toggleNotificationDropdown() {
            const dropdown = document.getElementById('notificationDropdown');
            const profileDropdown = document.getElementById('profileMenuDropdown');
            if (profileDropdown) profileDropdown.classList.add('hidden');
            if (dropdown) dropdown.classList.toggle('hidden');
        }

        function toggleProfileDropdown() {
            const dropdown = document.getElementById('profileMenuDropdown');
            const notifDropdown = document.getElementById('notificationDropdown');
            if (notifDropdown) notifDropdown.classList.add('hidden');
            if (dropdown) dropdown.classList.toggle('hidden');
        }

        document.addEventListener('click', function (e) {
            const wrapper = document.getElementById('notificationWrapper');
            const dropdown = document.getElementById('notificationDropdown');
            if (wrapper && dropdown && !wrapper.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
            const profileWrapper = document.getElementById('profileMenuWrapper');
            const profileDropdown = document.getElementById('profileMenuDropdown');
            if (profileWrapper && profileDropdown && !profileWrapper.contains(e.target)) {
                profileDropdown.classList.add('hidden');
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            const activeItem = document.querySelector('#sidebarNav a.font-bold');
            if (activeItem && typeof activeItem.scrollIntoView === 'function') {
                activeItem.scrollIntoView({ block: 'nearest' });
            }
        });

        syncThemeIcon();
        setInterval(updateHeaderClock, 1000);
    </script>
    @stack('scripts')
    @include('partials.pin-confirm-modal')
    @include('partials.pwa-scripts')
</body>
</html>
