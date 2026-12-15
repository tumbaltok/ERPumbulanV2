<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pendaftaran Akun Karyawan - PT Meta Adhya Tirta Umbulan</title>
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
<body class="bg-slate-50 min-h-screen py-6 sm:py-10 px-3 sm:px-6 md:px-8 overflow-x-hidden flex flex-col items-center justify-start">

    <div class="bg-white w-full max-w-6xl rounded-2xl sm:rounded-3xl shadow-2xl flex flex-col lg:flex-row border border-slate-100">

        {{-- Sisi Kiri: Branding & Informasi Kepegawaian --}}
        <div class="lg:w-5/12 wave-bg text-white rounded-t-2xl sm:rounded-t-3xl lg:rounded-tr-none lg:rounded-l-3xl relative shrink-0 overflow-hidden">
            <div class="absolute inset-0 pointer-events-none">
                <div class="absolute inset-0 water-pattern opacity-70"></div>
                <div class="absolute -top-24 -left-24 w-72 h-72 bg-cyan-400/20 rounded-full blur-3xl"></div>
                <div class="absolute -bottom-24 -right-24 w-72 h-72 bg-sky-500/20 rounded-full blur-3xl"></div>
                <div class="absolute bottom-0 left-0 right-0 opacity-15">
                    <svg viewBox="0 0 1440 320" xmlns="http://www.w3.org/2000/svg">
                        <path fill="#ffffff" fill-opacity="1" d="M0,96L48,112C96,128,192,160,288,186.7C384,213,480,235,576,213.3C672,192,768,128,864,117.3C960,107,1056,149,1152,154.7C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
                    </svg>
                </div>
            </div>

            <div class="relative z-10 lg:sticky lg:top-8 p-5 sm:p-7 lg:p-9 flex flex-col space-y-5">
                <div class="flex items-center space-x-3.5">
                    <div class="bg-white/95 p-1 rounded-full border-2 border-cyan-200/60 w-11 h-11 sm:w-12 sm:h-12 flex items-center justify-center shadow-lg shadow-slate-950/25 overflow-hidden shrink-0">
                        <img src="{{ asset('images/iconfav.png') }}" alt="Logo PT META" class="w-full h-full object-contain rounded-full">
                    </div>
                    <div>
                        <h2 class="font-extrabold tracking-wide text-xs sm:text-sm text-cyan-200 leading-tight">PT. META ADHYA TIRTA UMBULAN</h2>
                        <p class="text-[9px] sm:text-[10px] text-white/80 uppercase tracking-widest font-semibold flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            Portal Layanan Karyawan
                        </p>
                    </div>
                </div>

                <div class="hidden lg:flex flex-col space-y-2">
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/10 backdrop-blur-md border border-white/15 text-[10px] font-bold tracking-wider text-cyan-200 uppercase w-fit">
                        <i class="fa-solid fa-id-card-clip text-cyan-300 text-xs"></i>
                        <span>Aktivasi Akun Kepegawaian</span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-extrabold leading-tight text-white tracking-tight">
                        Pendaftaran Akun Karyawan
                    </h1>
                    <p class="text-cyan-100/85 text-xs font-light leading-relaxed">
                        Lengkapi profil kepegawaian Anda untuk mengakses portal mandiri cuti/ijin, pencetakan formulir resmi, serta pelacakan status verifikasi HRD.
                    </p>
                </div>

                <div class="hidden lg:block w-full bg-slate-950/45 backdrop-blur-md border border-white/20 rounded-2xl p-4 shadow-xl">
                    <div class="flex items-center justify-between pb-2.5 border-b border-white/10 mb-3">
                        <div class="flex items-center gap-2">
                            <span class="relative flex h-2.5 w-2.5">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-400"></span>
                            </span>
                            <span class="text-[10px] font-bold text-cyan-200 tracking-wider uppercase font-mono">REGISTRASI AKUN • RESMI</span>
                        </div>
                        <div id="liveClock" class="text-[10px] font-mono text-cyan-300 font-semibold bg-white/10 px-2.5 py-0.5 rounded-lg border border-white/10">
                            {{ date('H:i:s') }} WIB
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 text-center mb-3">
                        <div class="p-2 rounded-xl bg-white/5 border border-white/10">
                            <span class="text-[8px] text-cyan-200/80 uppercase tracking-wider block font-semibold">Profil</span>
                            <span class="text-xs font-black text-cyan-200 font-mono">Lengkap</span>
                            <span class="text-[8px] text-white/60 block">Jabatan & Unit</span>
                        </div>
                        <div class="p-2 rounded-xl bg-white/5 border border-white/10">
                            <span class="text-[8px] text-cyan-200/80 uppercase tracking-wider block font-semibold">Kuota Cuti</span>
                            <span class="text-xs font-black text-white font-mono">Terintegrasi</span>
                            <span class="text-[8px] text-white/60 block">Tahun Lalu & Kini</span>
                        </div>
                        <div class="p-2 rounded-xl bg-white/5 border border-white/10">
                            <span class="text-[8px] text-cyan-200/80 uppercase tracking-wider block font-semibold">Hak Akses</span>
                            <span class="text-xs font-black text-emerald-300 font-mono">Berbasis Role</span>
                            <span class="text-[8px] text-white/60 block">Staf / Atasan / HRD</span>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-white/15 hidden lg:flex items-center justify-between text-[11px] text-cyan-100/70">
                    <span>&copy; {{ date('Y') }} PT Meta Adhya Tirta Umbulan</span>
                    <span class="flex items-center gap-1.5 text-[10px] font-medium text-cyan-200/90">
                        <i class="fa-solid fa-shield-halved text-cyan-300"></i> Terenkripsi
                    </span>
                </div>
            </div>
        </div>

        {{-- Sisi Kanan: Formulir Registrasi --}}
        <div class="w-full lg:w-7/12 p-5 sm:p-10 md:p-12 flex flex-col justify-between bg-white rounded-b-2xl sm:rounded-b-3xl lg:rounded-bl-none lg:rounded-r-3xl">
            <div>
                <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-5">
                    <div>
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-100 text-sky-700 text-[11px] font-bold tracking-wide uppercase mb-1">
                            <i class="fa-solid fa-id-card-clip text-[10px]"></i> Formulir Akun Resmi
                        </div>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-800 tracking-tight">Registrasi Karyawan</h2>
                        <p class="text-slate-500 text-xs sm:text-sm mt-0.5">Lengkapi data profil kepegawaian & saldo cuti awal Anda.</p>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                        <div class="font-bold mb-2 flex items-center">
                            <i class="fa-solid fa-triangle-exclamation mr-2 text-rose-500"></i>
                            Gagal Mendaftar:
                        </div>
                        <ul class="list-disc list-inside space-y-1 text-xs">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="registerForm" class="space-y-5" method="POST" action="{{ route('register.post') }}" enctype="multipart/form-data">
                    @csrf

                    {{-- Seksi 1: Identitas Karyawan --}}
                    <div class="border-b border-slate-100 pb-4">
                        <span class="text-xs font-bold text-sky-600 uppercase tracking-wider block mb-3">
                            <i class="fa-solid fa-user-gear mr-1"></i> Data Utama & Identitas
                        </span>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-user text-xs"></i>
                                    </div>
                                    <input type="text" id="name" name="name" value="{{ old('name') }}" required
                                        class="block w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 focus:bg-white focus:outline-none"
                                        placeholder="Nama lengkap sesuai SK">
                                </div>
                            </div>

                            <div>
                                <label for="email" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Alamat Email <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-envelope text-xs"></i>
                                    </div>
                                    <input type="email" id="email" name="email" value="{{ old('email') }}" required
                                        class="block w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 focus:bg-white focus:outline-none"
                                        placeholder="nama@umbulan.local">
                                </div>
                            </div>

                            <div>
                                <label for="nip" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">NIP / NIK Pegawai</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-id-badge text-xs"></i>
                                    </div>
                                    <input type="text" id="nip" name="nip" value="{{ old('nip') }}"
                                        class="block w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 focus:bg-white focus:outline-none"
                                        placeholder="Opsional (misal: EMP-2026001)">
                                </div>
                            </div>

                            <div>
                                <label for="gender" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Jenis Kelamin <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-venus-mars text-xs"></i>
                                    </div>
                                    <select id="gender" name="gender" required
                                        class="block w-full pl-9 pr-8 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 focus:bg-white focus:outline-none appearance-none cursor-pointer">
                                        <option value="Laki-laki" {{ old('gender', 'Laki-laki') === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                                        <option value="Perempuan" {{ old('gender') === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                                    </select>
                                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-chevron-down text-[10px]"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Seksi 2: Penempatan, Jabatan & Role --}}
                    <div class="border-b border-slate-100 pb-4">
                        <span class="text-xs font-bold text-sky-600 uppercase tracking-wider block mb-3">
                            <i class="fa-solid fa-network-wired mr-1"></i> Penempatan, Jabatan & Hak Akses
                        </span>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="job_title" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Bagian / Jabatan (Job Title) <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-briefcase text-xs"></i>
                                    </div>
                                    <input type="text" id="job_title" name="job_title" value="{{ old('job_title') }}" required
                                        class="block w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 focus:bg-white focus:outline-none"
                                        placeholder="Contoh: Operator Produksi">
                                </div>
                            </div>

                            <div>
                                <label for="station_id" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Lokasi Kerja (Station) <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-location-dot text-xs"></i>
                                    </div>
                                    <select id="station_id" name="station_id" required
                                        class="block w-full pl-9 pr-8 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 focus:bg-white focus:outline-none appearance-none cursor-pointer">
                                        <option value="" disabled {{ old('station_id') ? '' : 'selected' }}>Pilih Lokasi Kerja</option>
                                        @foreach($daftarStasiun as $stasiun)
                                            <option value="{{ $stasiun->id }}" {{ (string) old('station_id') === (string) $stasiun->id ? 'selected' : '' }}>
                                                {{ $stasiun->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-chevron-down text-[10px]"></i>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label for="role_id" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Peran Sistem (Role) <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-user-shield text-xs"></i>
                                    </div>
                                    <select id="role_id" name="role_id" required
                                        class="block w-full pl-9 pr-8 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 focus:bg-white focus:outline-none appearance-none cursor-pointer">
                                        @foreach($daftarRole as $role)
                                            <option value="{{ $role->id }}" {{ (string) old('role_id', $daftarRole->firstWhere('slug', 'karyawan')?->id) === (string) $role->id ? 'selected' : '' }}>
                                                {{ $role->role_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-chevron-down text-[10px]"></i>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label for="atasan_langsung_id" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Atasan Langsung</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-user-tie text-xs"></i>
                                    </div>
                                    <select id="atasan_langsung_id" name="atasan_langsung_id"
                                        class="block w-full pl-9 pr-8 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 focus:bg-white focus:outline-none appearance-none cursor-pointer">
                                        <option value="">-- Pilih Atasan Langsung (Opsional) --</option>
                                        @foreach($daftarAtasan as $atasan)
                                            <option value="{{ $atasan->id }}" {{ (string) old('atasan_langsung_id') === (string) $atasan->id ? 'selected' : '' }}>
                                                {{ $atasan->name }} ({{ $atasan->job_title }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-chevron-down text-[10px]"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Seksi 3: Saldo Cuti & Tanda Tangan --}}
                    <div class="border-b border-slate-100 pb-4">
                        <span class="text-xs font-bold text-sky-600 uppercase tracking-wider block mb-3">
                            <i class="fa-solid fa-calendar-check mr-1"></i> Kuota Cuti Awal & Tanda Tangan
                        </span>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label for="sisa_cuti_tahun_lalu" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Sisa Cuti Thn Lalu</label>
                                <input type="number" min="0" max="30" id="sisa_cuti_tahun_lalu" name="sisa_cuti_tahun_lalu" value="{{ old('sisa_cuti_tahun_lalu', 0) }}"
                                    class="block w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 focus:bg-white focus:outline-none">
                            </div>

                            <div>
                                <label for="kuota_cuti_tahun_berjalan" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Kuota Thn Berjalan</label>
                                <input type="number" min="0" max="30" id="kuota_cuti_tahun_berjalan" name="kuota_cuti_tahun_berjalan" value="{{ old('kuota_cuti_tahun_berjalan', 12) }}"
                                    class="block w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 focus:bg-white focus:outline-none">
                            </div>

                            <div>
                                <label for="tmt_bekerja" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">TMT Bekerja</label>
                                <input type="date" id="tmt_bekerja" name="tmt_bekerja" value="{{ old('tmt_bekerja') }}"
                                    class="block w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 focus:bg-white focus:outline-none">
                            </div>

                            <div class="md:col-span-3">
                                <label for="signature" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Upload Gambar Tanda Tangan (Opsional)
                                </label>
                                <input type="file" id="signature" name="signature" accept=".png,.jpg,.jpeg"
                                    class="block w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100 bg-slate-50 border border-slate-200 rounded-xl p-1.5 cursor-pointer">
                                <p class="text-[11px] text-slate-400 mt-1">Format: PNG/JPG/JPEG maks 2MB. Jika tersedia, akan otomatis tampil di formulir cetak cuti.</p>
                            </div>
                        </div>
                    </div>

                    {{-- Seksi 4: Keamanan Kata Sandi --}}
                    <div>
                        <span class="text-xs font-bold text-sky-600 uppercase tracking-wider block mb-3">
                            <i class="fa-solid fa-shield-halved mr-1"></i> Keamanan Akun
                        </span>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="password" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Kata Sandi <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-lock text-xs"></i>
                                    </div>
                                    <input type="password" id="password" name="password" required onkeyup="checkPasswordStrength()"
                                        class="block w-full pl-9 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 focus:bg-white focus:outline-none"
                                        placeholder="Min. 8 karakter">
                                    <button type="button" tabindex="-1" onclick="togglePwd('password', 'password-icon')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer">
                                        <i id="password-icon" class="fa-solid fa-eye text-xs"></i>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Konfirmasi Kata Sandi <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-lock text-xs"></i>
                                    </div>
                                    <input type="password" id="password_confirmation" name="password_confirmation" required
                                        class="block w-full pl-9 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 placeholder-slate-400 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 focus:bg-white focus:outline-none"
                                        placeholder="Ulangi kata sandi">
                                    <button type="button" tabindex="-1" onclick="togglePwd('password_confirmation', 'confirm-icon')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer">
                                        <i id="confirm-icon" class="fa-solid fa-eye text-xs"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 p-3 bg-slate-50 rounded-xl border border-slate-200/80 text-[11px] space-y-1.5">
                            <div class="flex items-center justify-between text-[11px] font-medium text-slate-500">
                                <span>Kekuatan Kata Sandi:</span>
                                <span id="pwd-status-text" class="font-bold text-slate-400">Belum diisi</span>
                            </div>
                            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden flex gap-1">
                                <div id="pwd-bar-1" class="h-full w-1/4 bg-slate-200 transition-all duration-300"></div>
                                <div id="pwd-bar-2" class="h-full w-1/4 bg-slate-200 transition-all duration-300"></div>
                                <div id="pwd-bar-3" class="h-full w-1/4 bg-slate-200 transition-all duration-300"></div>
                                <div id="pwd-bar-4" class="h-full w-1/4 bg-slate-200 transition-all duration-300"></div>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-start pt-1">
                        <input id="agreement" required type="checkbox"
                            class="mt-1 h-4 w-4 text-sky-600 focus:ring-sky-500 border-slate-300 rounded cursor-pointer">
                        <label for="agreement" class="ml-2 block text-xs text-slate-500 select-none leading-relaxed">
                            Saya menyatakan bahwa seluruh data yang diisi adalah benar sesuai status kepegawaian saya di PT Meta Adhya Tirta Umbulan.
                        </label>
                    </div>

                    <button type="submit"
                        class="w-full bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-700 hover:to-cyan-700 text-white font-bold py-3.5 px-4 rounded-xl shadow-lg shadow-sky-600/20 transition-all active:scale-[0.99] flex items-center justify-center space-x-2 cursor-pointer">
                        <span>Daftarkan Akun Pegawai</span>
                        <i class="fa-solid fa-user-plus text-xs"></i>
                    </button>
                </form>

                <div class="mt-6 text-center text-xs sm:text-sm text-slate-500">
                    Sudah memiliki akun kepegawaian?
                    <a href="{{ route('login') }}" class="font-bold text-sky-600 hover:text-sky-700 hover:underline">Masuk ke Portal</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePwd(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (!input || !icon) return;
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        function checkPasswordStrength() {
            const val = document.getElementById('password').value || '';
            const statusText = document.getElementById('pwd-status-text');
            const bars = [1, 2, 3, 4].map(i => document.getElementById(`pwd-bar-${i}`));

            let score = 0;
            if (val.length >= 8) score++;
            if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
            if (/\d/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;

            const colors = ['bg-slate-200', 'bg-rose-500', 'bg-amber-500', 'bg-sky-500', 'bg-emerald-500'];
            const labels = ['Belum diisi', 'Lemah', 'Cukup', 'Baik', 'Kuat'];

            bars.forEach((bar, idx) => {
                bar.className = `h-full w-1/4 transition-all duration-300 ${idx < score ? colors[score] : 'bg-slate-200'}`;
            });

            statusText.textContent = val.length === 0 ? labels[0] : labels[score];
        }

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
