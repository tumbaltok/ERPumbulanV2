<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Atur PIN Keamanan Awal - PT Meta Adhya Tirta Umbulan</title>
    <link rel="icon" type="image/png" href="{{ asset('images/iconfav.png') }}">
    @include('partials.pwa-head')
    @vite(['resources/css/app.css'])
    <script>
        document.documentElement.classList.remove('dark');
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .wave-bg { background: radial-gradient(circle at 15% 15%, #0369a1 0%, #075985 40%, #082f49 100%); }
        .water-pattern { background-image: radial-gradient(rgba(56, 189, 248, 0.15) 1px, transparent 1px); background-size: 20px 20px; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-3 sm:p-6 md:p-8 overflow-x-hidden">

    <div class="bg-white w-full max-w-5xl rounded-2xl sm:rounded-3xl shadow-2xl overflow-hidden flex flex-col md:flex-row h-auto md:min-h-[580px] border border-slate-100 my-4 md:my-0">
        {{-- Sisi Kiri Branding --}}
        <div class="w-full md:w-5/12 wave-bg text-white p-6 sm:p-8 md:p-10 flex flex-col justify-between relative overflow-hidden shrink-0">
            <div class="absolute inset-0 water-pattern opacity-70 pointer-events-none"></div>
            <div class="absolute -top-24 -left-24 w-72 h-72 bg-cyan-400/20 rounded-full blur-3xl pointer-events-none"></div>

            <div class="z-10 flex items-center space-x-3.5">
                <div class="bg-white/95 p-1 rounded-full border-2 border-cyan-200/60 w-11 h-11 sm:w-12 sm:h-12 flex items-center justify-center shadow-lg overflow-hidden shrink-0">
                    <img src="{{ asset('images/iconfav.png') }}" alt="Logo PT META" class="w-full h-full object-contain rounded-full">
                </div>
                <div>
                    <h2 class="font-extrabold tracking-wide text-xs sm:text-sm text-cyan-200 leading-tight">PT. META ADHYA TIRTA UMBULAN</h2>
                    <p class="text-[9px] sm:text-[10px] text-white/80 uppercase tracking-widest font-semibold">Aktivasi Keamanan Akun</p>
                </div>
            </div>

            <div class="my-auto py-6 z-10 hidden md:flex flex-col gap-3">
                <div class="bg-slate-950/40 backdrop-blur-md border border-white/15 rounded-2xl p-4 space-y-3">
                    <p class="text-[11px] font-bold text-cyan-200 uppercase tracking-wider">Tahap Aktivasi Login Awal</p>
                    <div class="space-y-3 text-xs text-cyan-50/90">
                        <div class="flex items-start gap-2.5">
                            <span class="w-6 h-6 rounded-full bg-sky-500 text-white font-extrabold text-[11px] flex items-center justify-center shrink-0">1</span>
                            <div>
                                <p class="font-bold text-white">Tetapkan PIN 6 Digit (Saat Ini)</p>
                                <p class="text-[11px] text-cyan-100/80">PIN digunakan sebagai kunci konfirmasi setiap transaksi penting &amp; perubahan profil.</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-2.5 opacity-75">
                            <span class="w-6 h-6 rounded-full bg-white/15 border border-white/25 text-white font-bold text-[11px] flex items-center justify-center shrink-0">2</span>
                            <div>
                                <p class="font-bold text-white">Wajib Ganti Kata Sandi Awal</p>
                                <p class="text-[11px] text-cyan-100/80">Memperbarui kata sandi bawaan dengan verifikasi PIN yang baru dibuat.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="z-10 flex items-center justify-between text-[11px] text-cyan-100/75 border-t border-white/10 pt-4">
                <span>&copy; {{ date('Y') }} PT. Meta Adhya Tirta Umbulan</span>
                <span class="flex items-center gap-1"><i class="fa-solid fa-shield-halved text-cyan-300"></i> Wajib 6 Digit</span>
            </div>
        </div>

        {{-- Sisi Kanan Form Set PIN --}}
        <div class="w-full md:w-7/12 p-6 sm:p-8 md:p-12 flex flex-col justify-center bg-white">
            <div class="max-w-md w-full mx-auto space-y-5">
                <div>
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-sky-50 border border-sky-200 text-sky-700 text-[11px] font-bold uppercase tracking-wider mb-3">
                        <i class="fa-solid fa-key"></i>
                        <span>Langkah 1 dari 2 &bull; Set PIN Keamanan</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                        Buat PIN Keamanan Anda
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-600 mt-1.5 leading-relaxed">
                        Halo <strong class="text-slate-800">{{ $user->name }}</strong> (<span class="font-mono font-bold text-sky-700">{{ $user->nik }}</span>), buat <strong>6 digit angka PIN</strong> untuk mengamankan profil serta setiap pengajuan Cuti, CAR, dan MPR.
                    </p>
                </div>

                @if (session('info'))
                    <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-800 text-xs flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-info text-sky-600 mt-0.5 shrink-0"></i>
                        <span>{{ session('info') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-exclamation text-rose-600 mt-0.5 shrink-0"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-start gap-2.5">
                    <i class="fa-solid fa-triangle-exclamation text-amber-600 mt-0.5 shrink-0"></i>
                    <span>
                        <strong>Penting:</strong> PIN hanya diatur satu kali dan <strong>tidak dapat diubah sendiri</strong> di halaman profil. Catat/ingat PIN Anda dengan baik; jika lupa Anda harus menghubungi Admin.
                    </span>
                </div>

                <form method="POST" action="{{ route('security.pin.store') }}" class="space-y-4">
                    @csrf

                    <div class="space-y-1.5">
                        <label for="pin" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">PIN Keamanan Baru (6 Digit Angka)</label>
                        <input type="password"
                               name="pin"
                               id="pin"
                               required
                               inputmode="numeric"
                               pattern="\d{6}"
                               maxlength="6"
                               autocomplete="new-password"
                               placeholder="••••••"
                               oninput="this.value = this.value.replace(/\D+/g, '').slice(0, 6)"
                               class="w-full px-4 py-3 text-center text-xl font-mono font-black tracking-[0.5em] bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:outline-none focus:ring-4 focus:ring-sky-500/15 focus:border-sky-500 focus:bg-white">
                    </div>

                    <div class="space-y-1.5">
                        <label for="pin_confirmation" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Konfirmasi PIN (Ulangi 6 Digit Angka)</label>
                        <input type="password"
                               name="pin_confirmation"
                               id="pin_confirmation"
                               required
                               inputmode="numeric"
                               pattern="\d{6}"
                               maxlength="6"
                               autocomplete="new-password"
                               placeholder="••••••"
                               oninput="this.value = this.value.replace(/\D+/g, '').slice(0, 6)"
                               class="w-full px-4 py-3 text-center text-xl font-mono font-black tracking-[0.5em] bg-slate-50 border border-slate-200 rounded-xl text-slate-900 focus:outline-none focus:ring-4 focus:ring-sky-500/15 focus:border-sky-500 focus:bg-white">
                    </div>

                    <button type="submit"
                            class="w-full py-3.5 px-4 rounded-xl bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-700 hover:to-cyan-700 text-white font-bold text-sm shadow-lg shadow-sky-600/20 flex items-center justify-center gap-2 cursor-pointer">
                        <span>Simpan PIN &amp; Lanjutkan</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </button>
                </form>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <span>Masuk dengan NIK berbeda?</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="font-bold text-rose-600 hover:underline cursor-pointer">
                            <i class="fa-solid fa-right-from-bracket mr-1"></i> Keluar Akun
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @include('partials.pwa-scripts')
</body>
</html>
