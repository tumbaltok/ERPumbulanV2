<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verifikasi Email - PT Meta Adhya Tirta Umbulan</title>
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

    <div class="bg-white w-full max-w-5xl rounded-2xl sm:rounded-3xl shadow-2xl overflow-hidden flex flex-col md:flex-row h-auto md:min-h-[580px] border border-slate-100 my-4 md:my-0">

        {{-- Sisi Kiri: Branding Korporat PT. META ADHYA TIRTA UMBULAN --}}
        <div class="w-full md:w-5/12 wave-bg text-white p-6 sm:p-8 md:p-10 flex flex-col justify-between relative overflow-hidden shrink-0">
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
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-300 animate-pulse"></span>
                        Verifikasi Akun Kepegawaian
                    </p>
                </div>
            </div>

            {{-- Langkah Verifikasi --}}
            <div class="my-auto py-6 z-10 hidden md:flex flex-col gap-3">
                <div class="bg-slate-950/40 backdrop-blur-md border border-white/15 rounded-2xl p-4">
                    <p class="text-[11px] font-bold text-cyan-200 uppercase tracking-wider mb-3">Langkah Aktivasi Akun</p>
                    <div class="space-y-3 text-xs text-cyan-50/90">
                        <div class="flex items-start gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-400/25 border border-emerald-300/40 text-emerald-200 font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">1</span>
                            <span>Cek kotak masuk (Inbox) atau folder Spam/Promosi pada email yang Anda daftarkan.</span>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-cyan-400/25 border border-cyan-300/40 text-cyan-100 font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">2</span>
                            <span>Klik tombol <strong>Verifikasi Alamat Email</strong> di dalam pesan tersebut (berlaku {{ (int) config('auth.verification.expire', 60) }} menit).</span>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-white/15 border border-white/25 text-white font-bold text-[10px] flex items-center justify-center shrink-0 mt-0.5">3</span>
                            <span>Setelah aktif, Anda dapat langsung mengakses pengajuan Cuti/Ijin, CAR, dan MPR.</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="z-10 flex items-center justify-between text-[11px] text-cyan-100/75 border-t border-white/10 pt-4">
                <span>&copy; {{ date('Y') }} PT. Meta Adhya Tirta Umbulan</span>
                <span class="flex items-center gap-1"><i class="fa-solid fa-shield-halved text-cyan-300"></i> SSL Signed</span>
            </div>
        </div>

        {{-- Sisi Kanan: Status & Tombol Kirim Ulang --}}
        <div class="w-full md:w-7/12 p-6 sm:p-8 md:p-12 flex flex-col justify-center bg-white">
            <div class="max-w-md w-full mx-auto">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-sky-50 border border-sky-200 text-sky-700 text-[11px] font-bold uppercase tracking-wider mb-4">
                    <i class="fa-solid fa-envelope-open-text"></i>
                    Konfirmasi Email Diperlukan
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mb-2">
                    Verifikasi Alamat Email Anda
                </h1>
                <p class="text-sm text-slate-600 leading-relaxed mb-5">
                    Terima kasih telah mendaftar, <span class="font-semibold text-slate-800">{{ auth()->user()->name }}</span>.
                    Kami telah mengirimkan tautan verifikasi ke alamat email:
                </p>

                <div class="flex items-center gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200 mb-5">
                    <div class="w-10 h-10 rounded-xl bg-sky-100 text-sky-700 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-at"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Email Terdaftar</p>
                        <p class="text-sm font-bold text-slate-800 truncate">{{ auth()->user()->email }}</p>
                    </div>
                </div>

                @if (session('status') === 'verification-link-sent')
                    <div class="mb-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5 shrink-0"></i>
                        <span>
                            Tautan verifikasi email telah dikirimkan ke <strong>{{ auth()->user()->email }}</strong>. Silakan cek kotak masuk atau folder Spam Anda.
                        </span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm flex items-start gap-2.5">
                        <i class="fa-solid fa-triangle-exclamation text-rose-600 mt-0.5 shrink-0"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('verification.send') }}" id="resendForm" class="space-y-3">
                    @csrf
                    <button
                        type="submit"
                        id="resendBtn"
                        class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-700 hover:to-cyan-700 text-white font-bold text-sm shadow-lg shadow-sky-600/20 transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                    >
                        <i class="fa-solid fa-paper-plane"></i>
                        <span id="resendBtnText">Kirim Ulang Email Verifikasi</span>
                    </button>
                </form>

                <div class="mt-4 pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <p class="text-xs text-slate-500">
                        Salah memasukkan email atau ingin ganti akun?
                    </p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 text-xs font-bold text-rose-600 hover:text-rose-700 hover:underline cursor-pointer"
                        >
                            <i class="fa-solid fa-right-from-bracket"></i>
                            Keluar Akun
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const btn = document.getElementById('resendBtn');
            const btnText = document.getElementById('resendBtnText');
            const form = document.getElementById('resendForm');
            const storageKey = 'verify_cooldown_until_{{ md5((string) auth()->user()->email) }}';
            const justSent = @json(session('status') === 'verification-link-sent');

            if (justSent) {
                sessionStorage.setItem(storageKey, String(Date.now() + 60000));
            }

            function renderCooldown() {
                const until = Number(sessionStorage.getItem(storageKey) || 0);
                const remaining = Math.ceil((until - Date.now()) / 1000);

                if (remaining > 0) {
                    btn.disabled = true;
                    btnText.textContent = 'Kirim Ulang Dalam ' + remaining + ' Detik';
                    return true;
                }

                btn.disabled = false;
                btnText.textContent = 'Kirim Ulang Email Verifikasi';
                return false;
            }

            if (renderCooldown()) {
                const timer = setInterval(function () {
                    if (!renderCooldown()) {
                        clearInterval(timer);
                    }
                }, 1000);
            }

            form.addEventListener('submit', function () {
                btn.disabled = true;
                btnText.textContent = 'Mengirim Email...';
            });
        })();
    </script>
</body>
</html>
