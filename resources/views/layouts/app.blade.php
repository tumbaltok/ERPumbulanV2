<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal ERP') | PT Meta Adhya Tirta Umbulan</title>
    <link rel="icon" type="image/png" href="{{ asset('images/iconfav.png') }}">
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
    </style>
    @stack('styles')
</head>
<body class="bg-slate-50 dark:bg-slate-950 min-h-screen text-slate-800 dark:text-slate-100 flex overflow-hidden transition-colors duration-200">
    @php
        $authUser = Auth::user();
        $isHrd = $authUser?->isHrd() ?? false;
        $isAtasan = $authUser?->isAtasan() ?? false;
        $hrdPendingBadge = $isHrd
            ? \App\Models\PengajuanCuti::where('status', \App\Models\PengajuanCuti::STATUS_MENUNGGU_APPROVAL_HRD)->count()
            : 0;
        $myUploadPendingBadge = $authUser
            ? \App\Models\PengajuanCuti::where('user_id', $authUser->id)
                ->whereIn('status', [\App\Models\PengajuanCuti::STATUS_DRAFT, \App\Models\PengajuanCuti::STATUS_MENUNGGU_UPLOAD_TTD])
                ->count()
            : 0;
    @endphp

    {{-- Sidebar Navigasi Utama --}}
    <aside id="sidebarApp" class="fixed inset-y-0 left-0 z-40 w-72 bg-white dark:bg-slate-900 border-r border-slate-200/90 dark:border-slate-800 flex flex-col justify-between transform -translate-x-full md:translate-x-0 md:static transition-transform duration-300 shrink-0 shadow-2xl md:shadow-none">
        <div class="flex flex-col flex-1 min-h-0">
            {{-- Header Sidebar --}}
            <div class="px-5 py-4 border-b border-slate-200/80 dark:border-slate-800 flex items-center justify-between h-20 shrink-0">
                <a href="{{ route('dashboard') }}" class="flex items-center space-x-3 min-w-0">
                    <div class="w-11 h-11 rounded-full bg-gradient-to-br from-white via-sky-50 to-cyan-50 dark:from-slate-800 dark:to-slate-900 p-1 shadow-sm border border-slate-200 dark:border-slate-700 shrink-0 overflow-hidden">
                        <img src="{{ asset('images/iconfav.png') }}" alt="Logo META" class="w-full h-full object-contain rounded-full">
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-extrabold tracking-wide text-xs text-slate-800 dark:text-white leading-tight truncate">
                            META UMBULAN
                        </h2>
                        <span class="text-[9px] font-bold tracking-widest text-sky-600 dark:text-sky-400 uppercase block mt-0.5">
                            ERP CUTI & KEPEGAWAIAN
                        </span>
                    </div>
                </a>
                <button type="button" onclick="toggleSidebar(false)" class="md:hidden text-slate-400 hover:text-rose-600 p-2 rounded-xl hover:bg-rose-50 cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            {{-- Navigasi --}}
            <nav class="p-3.5 space-y-1.5 flex-1 overflow-y-auto">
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

                @php $isCutiList = request()->routeIs('cuti.index') || request()->routeIs('cuti.show'); @endphp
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

                @if($isAtasan || $isHrd)
                    <div class="px-2 pt-3 pb-1">
                        <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase flex items-center gap-2">
                            <span>Manajemen & SDM</span>
                            <span class="flex-1 h-px bg-slate-200 dark:bg-slate-800"></span>
                        </span>
                    </div>
                @endif

                @if($isAtasan || $isHrd)
                    @php $isAtasanPage = request()->routeIs('atasan.*'); @endphp
                    <a href="{{ route('atasan.cuti.index') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-[13px] transition-all {{ $isAtasanPage ? 'bg-sky-500/10 text-sky-700 dark:text-sky-200 font-bold border border-sky-300/80 dark:border-sky-500/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/90 dark:hover:bg-slate-800/70 font-medium' }}">
                        <div class="flex items-center space-x-3">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isAtasanPage ? 'bg-gradient-to-br from-sky-500 to-cyan-600 text-white shadow-md shadow-sky-500/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                                <i class="fa-solid fa-users-viewfinder text-sm"></i>
                            </div>
                            <span>Monitoring Tim</span>
                        </div>
                    </a>
                @endif

                @if($isHrd)
                    @php $isHrdPage = request()->routeIs('hrd.*'); @endphp
                    <a href="{{ route('hrd.cuti.index') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-2xl text-[13px] transition-all {{ $isHrdPage ? 'bg-sky-500/10 text-sky-700 dark:text-sky-200 font-bold border border-sky-300/80 dark:border-sky-500/30' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/90 dark:hover:bg-slate-800/70 font-medium' }}">
                        <div class="flex items-center space-x-3">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center {{ $isHrdPage ? 'bg-gradient-to-br from-sky-500 to-cyan-600 text-white shadow-md shadow-sky-500/25' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                                <i class="fa-solid fa-clipboard-check text-sm"></i>
                            </div>
                            <span>Review & Approval HRD</span>
                        </div>
                        @if($hrdPendingBadge > 0)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500 text-white animate-pulse">{{ $hrdPendingBadge }}</span>
                        @endif
                    </a>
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
                        <span>Profil & TTD</span>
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
    <div class="flex-1 flex flex-col h-screen overflow-y-auto bg-slate-50/90 dark:bg-slate-950 transition-colors">
        {{-- Top Navbar Frosted Glass --}}
        <header class="bg-white/85 dark:bg-slate-900/85 backdrop-blur-xl border-b border-slate-200/80 dark:border-slate-800 px-4 sm:px-6 py-3 flex justify-between items-center gap-3 sticky top-0 z-20">
            <div class="flex items-center space-x-3 min-w-0">
                <button type="button" onclick="toggleSidebar(true)" class="md:hidden text-slate-600 dark:text-slate-300 hover:text-sky-600 p-2 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 cursor-pointer">
                    <i class="fa-solid fa-bars-staggered text-base"></i>
                </button>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider truncate">Penempatan Kerja</p>
                    <h1 class="text-sm sm:text-base font-extrabold text-slate-800 dark:text-slate-100 leading-tight truncate">
                        {{ $authUser->station->name ?? 'PT META Adhya Tirta Umbulan' }}
                    </h1>
                </div>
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

            <div class="flex items-center space-x-2.5 shrink-0">
                <button type="button" onclick="toggleThemeMode()" id="themeToggleBtn"
                        class="w-10 h-10 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-sky-50 hover:text-sky-600 border border-slate-200 dark:border-slate-700 flex items-center justify-center transition-all cursor-pointer"
                        title="Ubah Tema">
                    <i id="themeToggleIcon" class="fa-solid fa-sun text-amber-500 text-sm"></i>
                </button>

                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 pl-2 pr-3 py-1.5 rounded-2xl bg-slate-100/80 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:border-sky-300 transition-all">
                    <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-sky-600 to-cyan-500 text-white font-black text-xs flex items-center justify-center shadow-xs">
                        {{ strtoupper(substr($authUser->name ?? 'U', 0, 2)) }}
                    </div>
                    <div class="hidden sm:block text-left">
                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100 leading-tight max-w-[140px] truncate">{{ $authUser->name }}</p>
                        <p class="text-[10px] font-semibold text-sky-600 dark:text-sky-400 leading-tight">{{ $authUser->role->role_name ?? 'Karyawan' }}</p>
                    </div>
                </a>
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

        syncThemeIcon();
        setInterval(updateHeaderClock, 1000);
    </script>
    @stack('scripts')
</body>
</html>
