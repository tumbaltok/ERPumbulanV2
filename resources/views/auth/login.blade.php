<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Portal Masuk Karyawan - PT Meta Adhya Tirta Umbulan</title>
    <link rel="icon" type="image/png" href="{{ asset('images/iconfav.png') }}">
    @vite(['resources/css/app.css'])
    <script>
        document.documentElement.classList.remove('dark');
        if (!localStorage.getItem('theme')) {
            localStorage.setItem('theme', 'light');
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .wave-bg {
            background: radial-gradient(circle at 15% 15%, #0369a1 0%, #075985 40%, #082f49 100%);
        }
        .water-pattern {
            background-image: radial-gradient(rgba(56, 189, 248, 0.15) 1px, transparent 1px);
            background-size: 20px 20px;
        }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-3 sm:p-6 md:p-8 overflow-x-hidden">

    <div class="bg-white w-full max-w-5xl rounded-2xl sm:rounded-3xl shadow-2xl overflow-hidden flex flex-col md:flex-row h-auto md:min-h-[620px] border border-slate-100 my-4 md:my-0">

        {{-- Sisi Kiri: Branding Korporat PT. META ADHYA TIRTA UMBULAN --}}
        <div class="w-full md:w-1/2 wave-bg text-white p-5 sm:p-7 md:p-10 flex flex-col justify-between relative overflow-hidden shrink-0">
            <div class="absolute inset-0 water-pattern opacity-70 pointer-events-none"></div>
            <div class="absolute -top-24 -left-24 w-72 h-72 bg-cyan-400/20 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -right-24 w-72 h-72 bg-sky-500/20 rounded-full blur-3xl pointer-events-none"></div>

            <div class="absolute bottom-0 left-0 right-0 opacity-15 pointer-events-none">
                <svg viewBox="0 0 1440 320" xmlns="http://www.w3.org/2000/svg">
                    <path fill="#ffffff" fill-opacity="1" d="M0,96L48,112C96,128,192,160,288,186.7C384,213,480,235,576,213.3C672,192,768,128,864,117.3C960,107,1056,149,1152,154.7C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
                </svg>
            </div>

            {{-- Brand Logo Header --}}
            <div class="z-10 flex items-center space-x-3.5">
                <div class="bg-white/95 p-1 rounded-full border-2 border-cyan-200/60 w-11 h-11 sm:w-12 sm:h-12 flex items-center justify-center shadow-lg shadow-slate-950/25 overflow-hidden shrink-0">
                    <img src="{{ asset('images/iconfav.png') }}" alt="Logo PT META" class="w-full h-full object-contain rounded-full">
                </div>
                <div>
                    <h2 class="font-extrabold tracking-wide text-xs sm:text-sm text-cyan-200 leading-tight">PT. META ADHYA TIRTA UMBULAN</h2>
                    <p class="text-[9px] sm:text-[10px] text-white/80 uppercase tracking-widest font-semibold flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        Portal Layanan Karyawan ERP
                    </p>
                </div>
            </div>

            {{-- Panel Informasi Portal --}}
            <div class="my-auto py-6 z-10 hidden md:flex flex-col items-start w-full">
                <div class="w-full bg-slate-950/45 backdrop-blur-md border border-white/20 rounded-2xl p-4 sm:p-5 shadow-2xl shadow-sky-950/50 mb-5 relative overflow-hidden">
                    <div class="flex items-center justify-between pb-3 border-b border-white/10 mb-3.5">
                        <div class="flex items-center gap-2">
                            <span class="relative flex h-2.5 w-2.5">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-400"></span>
                            </span>
                            <span class="text-[11px] font-bold text-cyan-200 tracking-wider uppercase font-mono">PORTAL KEPEGAWAIAN • AKTIF</span>
                        </div>
                        <div id="liveClock" class="text-[11px] font-mono text-cyan-300 font-semibold bg-white/10 px-2.5 py-0.5 rounded-lg border border-white/10">
                            {{ date('H:i:s') }} WIB
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 text-center mb-3.5">
                        <div class="p-2.5 rounded-xl bg-white/5 border border-white/10">
                            <span class="text-[9px] text-cyan-200/80 uppercase tracking-wider block font-semibold">Pengajuan</span>
                            <span class="text-xs sm:text-sm font-black text-cyan-200 font-mono">Terpadu</span>
                            <span class="text-[9px] text-white/60 block">Cuti & Ijin</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-white/5 border border-white/10">
                            <span class="text-[9px] text-cyan-200/80 uppercase tracking-wider block font-semibold">Formulir</span>
                            <span class="text-xs sm:text-sm font-black text-white font-mono">Cetak PDF</span>
                            <span class="text-[9px] text-white/60 block">TTD Atasan</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-white/5 border border-white/10">
                            <span class="text-[9px] text-cyan-200/80 uppercase tracking-wider block font-semibold">Validasi</span>
                            <span class="text-xs sm:text-sm font-black text-emerald-300 font-mono">Staff HRD</span>
                            <span class="text-[9px] text-white/60 block">Saldo Aman</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-[10px] text-cyan-100/90 bg-white/5 px-3 py-1.5 rounded-lg border border-white/5 font-mono">
                        <span class="flex items-center gap-1.5">
                            <i class="fa-solid fa-shield-halved text-cyan-300"></i> Autentikasi Terenkripsi
                        </span>
                        <span class="text-emerald-300 font-semibold flex items-center gap-1">
                            <i class="fa-solid fa-circle-check text-[9px]"></i> Sistem Online
                        </span>
                    </div>
                </div>

                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/10 backdrop-blur-md border border-white/15 text-[10px] font-bold tracking-wider text-cyan-200 uppercase mb-2.5">
                    <i class="fa-solid fa-id-badge text-cyan-300 text-xs"></i>
                    <span>Sistem Informasi & Layanan Karyawan</span>
                </div>

                <h1 class="text-2xl font-extrabold leading-tight text-white mb-2 tracking-tight">
                    Pusat Layanan Terpadu Cuti & Ijin
                </h1>

                <p class="text-cyan-100/85 text-xs sm:text-sm font-light leading-relaxed mb-4">
                    Portal internal pengelolaan permohonan cuti/ijin karyawan, pencetakan formulir resmi bertanda tangan atasan, hingga verifikasi & pemotongan saldo cuti oleh Staff HRD.
                </p>

                <div class="grid grid-cols-1 gap-2 w-full text-xs">
                    <div class="flex items-center gap-2.5 bg-white/5 backdrop-blur-sm px-3 py-2 rounded-xl border border-white/10">
                        <i class="fa-solid fa-print text-cyan-300 text-xs shrink-0"></i>
                        <span class="text-[11px] font-medium text-cyan-100">Cetak Formulir Resmi & Unggah Scan Bertanda Tangan Atasan</span>
                    </div>
                    <div class="flex items-center gap-2.5 bg-white/5 backdrop-blur-sm px-3 py-2 rounded-xl border border-white/10">
                        <i class="fa-solid fa-clipboard-check text-cyan-300 text-xs shrink-0"></i>
                        <span class="text-[11px] font-medium text-cyan-100">Verifikasi Transaksional HRD & Sinkronisasi Kuota Cuti</span>
                    </div>
                </div>
            </div>

            <div class="z-10 text-[10px] sm:text-xs text-white/60 hidden md:flex items-center justify-between border-t border-white/15 pt-3">
                <span>&copy; {{ date('Y') }} PT Meta Adhya Tirta Umbulan</span>
                <span class="flex items-center gap-1 text-[9px] text-cyan-200/90 font-medium">
                    <i class="fa-solid fa-shield-halved text-cyan-300"></i> Sistem Resmi Internal
                </span>
            </div>
        </div>

        {{-- Sisi Kanan: Formulir Masuk --}}
        <div class="w-full md:w-1/2 p-5 sm:p-8 md:p-10 flex flex-col justify-between bg-white">
            @if (session('success'))
                <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-start space-x-3 shadow-xs">
                    <i class="fa-solid fa-circle-check text-emerald-500 text-lg mt-0.5 shrink-0"></i>
                    <div>
                        <h4 class="font-bold mb-0.5 text-emerald-900">Berhasil!</h4>
                        <p class="text-emerald-700">{{ session('success') }}</p>
                    </div>
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm flex items-start space-x-3 shadow-xs">
                    <i class="fa-solid fa-circle-exclamation text-rose-500 text-lg mt-0.5 shrink-0"></i>
                    <div>
                        <h4 class="font-bold mb-0.5 text-rose-900">Terjadi Kesalahan</h4>
                        <p class="text-rose-700">{{ session('error') }}</p>
                    </div>
                </div>
            @endif

            <div class="w-full my-auto">
                <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-5">
                    <div>
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-100 text-sky-700 text-[11px] font-bold tracking-wide uppercase mb-1">
                            <i class="fa-solid fa-arrow-right-to-bracket text-[10px]"></i> Portal Otentikasi
                        </div>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-800 tracking-tight">Selamat Datang</h2>
                        <p class="text-slate-500 text-xs sm:text-sm mt-0.5">Silakan masuk menggunakan email & kata sandi Anda.</p>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="mb-5 p-4 rounded-xl border flex items-center space-x-3 bg-rose-50 border-rose-200 text-rose-800">
                        <i class="fa-solid fa-circle-exclamation text-rose-500 text-lg shrink-0"></i>
                        <div class="text-xs sm:text-sm font-medium">
                            {{ $errors->first() }}
                        </div>
                    </div>
                @endif

                <form id="loginForm" class="space-y-4" method="POST" action="{{ route('login.post') }}">
                    @csrf

                    <div class="space-y-1.5">
                        <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Alamat Email</label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 group-focus-within:text-sky-600 transition-colors">
                                <i class="fa-solid fa-envelope text-xs"></i>
                            </div>
                            <input type="email" id="email" name="email" required value="{{ old('email') }}"
                                class="block w-full pl-10 pr-4 py-3 bg-slate-50/90 border border-slate-200/90 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm transition-all focus:outline-none focus:ring-4 focus:ring-sky-500/15 focus:border-sky-500 focus:bg-white shadow-2xs"
                                placeholder="Contoh: nama@perusahaan.com">
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Kata Sandi</label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 group-focus-within:text-sky-600 transition-colors">
                                <i class="fa-solid fa-lock text-xs"></i>
                            </div>
                            <input type="password" id="password" name="password" required
                                class="block w-full pl-10 pr-10 py-3 bg-slate-50/90 border border-slate-200/90 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm transition-all focus:outline-none focus:ring-4 focus:ring-sky-500/15 focus:border-sky-500 focus:bg-white shadow-2xs"
                                placeholder="Masukkan kata sandi Anda">
                            <button type="button" onclick="togglePasswordVisibility()" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-sky-600 cursor-pointer" title="Tampilkan / Sembunyikan Kata Sandi">
                                <i id="password-toggle-icon" class="fa-solid fa-eye text-xs"></i>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label for="remember" class="inline-flex items-center gap-2 text-xs sm:text-sm text-slate-600 select-none cursor-pointer">
                            <input id="remember" name="remember" type="checkbox"
                                class="h-4 w-4 text-sky-600 focus:ring-sky-500 border-slate-300 rounded cursor-pointer">
                            <span>Ingat saya di perangkat ini</span>
                        </label>
                    </div>

                    <button type="submit"
                        class="w-full mt-2 bg-gradient-to-r from-sky-600 via-sky-600 to-cyan-600 hover:from-sky-700 hover:to-cyan-700 text-white font-bold py-3.5 px-6 rounded-xl shadow-lg shadow-sky-600/25 hover:shadow-xl transition-all active:scale-[0.99] flex items-center justify-center space-x-2 cursor-pointer">
                        <span>Masuk ke Dashboard</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </button>
                </form>

                <div class="mt-4 text-center text-xs sm:text-sm text-slate-500">
                    Belum memiliki akun kepegawaian?
                    <a href="{{ route('register') }}" class="font-bold text-sky-600 hover:text-sky-700 hover:underline">Daftar Akun Baru</a>
                </div>

                @php
                    $showDemoLogin = ! app()->isProduction()
                        && \App\Models\User::whereIn('email', ['yoga@umbulan.local', 'hrd@umbulan.local'])->exists();
                @endphp

                @if($showDemoLogin)
                    {{-- Panduan Akun Pengujian Cepat (hanya tampil di non-production bila akun demo tersedia) --}}
                    <div class="mt-5 p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-[11px] text-slate-600 space-y-1.5">
                        <div class="font-bold text-slate-700 flex items-center justify-between">
                            <span><i class="fa-solid fa-key text-sky-600 mr-1"></i> Akun Demo Pengujian (Password: <code class="px-1 py-0.5 bg-white border border-slate-200 rounded">password</code>)</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                            <button type="button" onclick="fillDemoLogin('yoga@umbulan.local')" class="text-left px-3 py-2 rounded-xl bg-white hover:bg-sky-50 border border-slate-200 hover:border-sky-300 transition-all cursor-pointer">
                                <span class="block font-bold text-slate-800">User / Karyawan (Yoga)</span>
                                <span class="text-[10px] text-slate-500 truncate block">yoga@umbulan.local</span>
                            </button>
                            <button type="button" onclick="fillDemoLogin('hrd@umbulan.local')" class="text-left px-3 py-2 rounded-xl bg-white hover:bg-sky-50 border border-slate-200 hover:border-sky-300 transition-all cursor-pointer">
                                <span class="block font-bold text-slate-800">Staff HRD (Siti Rahmawati)</span>
                                <span class="text-[10px] text-slate-500 truncate block">hrd@umbulan.local</span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            <div class="text-center text-[10px] text-slate-400 mt-6 md:hidden">
                &copy; {{ date('Y') }} PT Meta Adhya Tirta Umbulan.
            </div>
        </div>
    </div>

    <script>
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('password-toggle-icon');
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        @if($showDemoLogin ?? false)
            function fillDemoLogin(email) {
                document.getElementById('email').value = email;
                document.getElementById('password').value = 'password';
            }
        @endif

        function updateLiveClock() {
            const clockEl = document.getElementById('liveClock');
            if (!clockEl) return;
            const now = new Date();
            const pad = (n) => String(n).padStart(2, '0');
            clockEl.textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())} WIB`;
        }
        setInterval(updateLiveClock, 1000);
    </script>
</body>
</html>
