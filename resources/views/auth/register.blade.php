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
                            <span class="text-[8px] text-cyan-200/80 uppercase tracking-wider block font-semibold">Jadwal Kerja</span>
                            <span class="text-xs font-black text-white font-mono">Reguler/Roster</span>
                            <span class="text-[8px] text-white/60 block">Deteksi ON/OFF</span>
                        </div>
                        <div class="p-2 rounded-xl bg-white/5 border border-white/10">
                            <span class="text-[8px] text-cyan-200/80 uppercase tracking-wider block font-semibold">Kuota Awal</span>
                            <span class="text-xs font-black text-emerald-300 font-mono">12 Hari/Thn</span>
                            <span class="text-[8px] text-white/60 block">Dikelola HRD</span>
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
                        <p class="text-slate-500 text-xs sm:text-sm mt-0.5">Lengkapi data profil kepegawaian & pola jadwal kerja Anda.</p>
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

                <form id="registerForm" class="space-y-5" method="POST" action="{{ route('register.post') }}">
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
                                        placeholder="nama@umbulan.com">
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

                    {{-- Seksi 2: Penempatan & Jabatan --}}
                    <div class="border-b border-slate-100 pb-4">
                        <span class="text-xs font-bold text-sky-600 uppercase tracking-wider block mb-3">
                            <i class="fa-solid fa-network-wired mr-1"></i> Penempatan & Struktur Kerja
                        </span>
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label for="station_id" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Penempatan / Lokasi Kerja (Station) <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-location-dot text-xs"></i>
                                    </div>
                                    <select id="station_id" name="station_id" required
                                        class="block w-full pl-9 pr-8 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 focus:bg-white focus:outline-none appearance-none cursor-pointer">
                                        <option value="" disabled {{ old('station_id') ? '' : 'selected' }}>Pilih Tempat / Lokasi Kerja</option>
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

                            {{-- Dropdown Pencarian Bagian / Jabatan (Selaras Project Umbulan) --}}
                            <div class="relative" id="jobDropdownWrapper">
                                <div class="flex items-center justify-between mb-1.5">
                                    <label id="jobLabel" onclick="document.getElementById('jobDropdownTrigger')?.focus()" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider cursor-pointer">
                                        Bagian / Jabatan (Job Title) <span class="text-rose-500">*</span>
                                    </label>
                                    <span class="text-[10px] text-slate-400 font-medium">* Pilih 1 jabatan kerja</span>
                                </div>

                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 z-10">
                                        <i class="fa-solid fa-briefcase text-xs"></i>
                                    </div>
                                    <div id="jobDropdownTrigger"
                                         tabindex="0"
                                         role="combobox"
                                         aria-haspopup="listbox"
                                         aria-expanded="false"
                                         aria-controls="jobDropdownPanel"
                                         aria-labelledby="jobLabel"
                                         onclick="toggleJobDropdown()"
                                         onkeydown="handleJobTriggerKeydown(event)"
                                         class="min-h-[42px] w-full pl-9 pr-3 py-1.5 bg-slate-50 hover:bg-white border border-slate-200 rounded-xl text-slate-800 text-xs sm:text-sm cursor-pointer transition-all flex items-center justify-between gap-2 select-none hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 focus:bg-white shadow-2xs">
                                        <div id="selectedJobPill" class="flex flex-wrap items-center gap-1.5 flex-1 min-w-0 py-0.5">
                                            <span id="jobPlaceholder" class="text-slate-400 text-xs sm:text-sm py-1">Pilih 1 bagian / jabatan kerja...</span>
                                        </div>
                                        <div class="flex items-center gap-2 text-slate-400 shrink-0 pl-1">
                                            <i id="jobChevronIcon" class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200"></i>
                                        </div>
                                    </div>
                                </div>

                                <div id="jobDropdownPanel" class="hidden absolute left-0 right-0 top-full mt-1.5 z-50 bg-white border border-slate-200 rounded-2xl shadow-xl p-3">
                                    <div class="relative mb-2">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                                        </div>
                                        <input type="text" id="jobSearchInput" onkeyup="filterJobList(this.value)" onkeydown="handleJobSearchKeydown(event)" placeholder="Cari nama jabatan (misal: OPERATOR, HRD, FINANCE)..."
                                               class="w-full pl-8 pr-8 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 focus:bg-white transition-all">
                                        <button type="button" onclick="clearJobSearch()" id="clearJobSearchBtn" class="hidden absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer">
                                            <i class="fa-solid fa-circle-xmark text-xs"></i>
                                        </button>
                                    </div>

                                    <div class="flex items-center justify-between px-1 pb-2 border-b border-slate-100 text-[11px] text-slate-500">
                                        <span id="jobFilterSummary" class="font-medium">Daftar Jabatan (Pilih 1):</span>
                                        <button type="button" onclick="resetSelectedJob(event)" class="text-rose-500 hover:text-rose-600 font-semibold cursor-pointer text-[10px] flex items-center gap-1">
                                            <i class="fa-solid fa-rotate-left text-[9px]"></i> Reset Pilihan
                                        </button>
                                    </div>

                                    <div id="jobItemsContainer" class="max-h-52 overflow-y-auto space-y-1 pt-1.5 pr-0.5">
                                        @php $oldJobTitle = (string) old('job_title', ''); @endphp
                                        @foreach($daftarJobTitle as $idx => $jobOption)
                                            <label class="job-item flex items-center justify-between p-2 rounded-xl hover:bg-sky-50 cursor-pointer transition-colors text-xs select-none" data-name="{{ strtolower($jobOption) }}">
                                                <div class="flex items-center space-x-2.5 min-w-0">
                                                    <input type="radio" name="job_title" value="{{ $jobOption }}" data-label="{{ $jobOption }}"
                                                           {{ $oldJobTitle === $jobOption ? 'checked' : '' }}
                                                           onchange="onJobSelectionChange(true)"
                                                           onkeydown="if (event.key === 'Enter') { event.preventDefault(); this.checked = true; onJobSelectionChange(true); }"
                                                           class="border-slate-300 text-sky-600 focus:ring-sky-500 w-4 h-4 cursor-pointer job-radio">
                                                    <span class="font-medium text-slate-700 truncate">{{ $jobOption }}</span>
                                                </div>
                                                <span class="text-[10px] text-slate-400 font-mono">#{{ $idx + 1 }}</span>
                                            </label>
                                        @endforeach
                                        <div id="noJobFound" class="hidden text-center py-4 text-xs text-slate-400">
                                            <i class="fa-solid fa-magnifying-glass mb-1 block text-sm"></i>
                                            Tidak ada jabatan yang cocok
                                        </div>
                                    </div>
                                </div>
                                <span id="job-selection-error" class="text-xs text-rose-500 mt-1 hidden font-semibold">* Silakan pilih 1 Bagian / Jabatan kerja.</span>
                            </div>
                        </div>

                        <div class="mt-3 px-3.5 py-2.5 rounded-xl bg-sky-50/80 border border-sky-200/80 text-[11px] text-sky-800 flex items-center gap-2">
                            <i class="fa-solid fa-circle-info text-sky-600 shrink-0"></i>
                            <span>Akun baru otomatis terdaftar sebagai <strong>Karyawan</strong> dengan kuota cuti tahunan awal <strong>12 hari</strong>. Penyesuaian role maupun atasan diatur oleh Staff HRD.</span>
                        </div>
                    </div>

                    {{-- Seksi 3: Jadwal Kerja Kedinasan --}}
                    <div class="border-b border-slate-100 pb-4 space-y-3">
                        <span class="text-xs font-bold text-sky-600 uppercase tracking-wider block">
                            <i class="fa-solid fa-clock-rotate-left mr-1"></i> Pengaturan Jadwal Kerja Kedinasan <span class="text-rose-500">*</span>
                        </span>
                        <p class="text-[11px] text-slate-500">
                            Pilih jadwal kerja Anda agar sistem otomatis mengetahui status bekerja (<strong>ON / OFF</strong>) serta hari kerja efektif saat mengajukan cuti.
                        </p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <label class="cursor-pointer block">
                                <input type="radio" name="schedule_type" value="normal" class="peer sr-only"
                                    {{ old('schedule_type', 'normal') === 'normal' ? 'checked' : '' }} onchange="toggleScheduleMode()">
                                <div class="p-3.5 rounded-2xl border-2 border-slate-200 peer-checked:border-sky-500 peer-checked:bg-sky-50/70 transition-all h-full">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-xs font-extrabold text-slate-800 flex items-center gap-1.5">
                                            <i class="fa-solid fa-business-time text-sky-600"></i> Jadwal Reguler
                                        </span>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-sky-100 text-sky-700">Senin – Jumat</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 leading-relaxed">
                                        Jam kerja <strong>07:00 – 16:00 WIB</strong>. Sabtu, Minggu, dan Hari Libur Nasional otomatis <strong>OFF</strong>.
                                    </p>
                                </div>
                            </label>

                            <label class="cursor-pointer block">
                                <input type="radio" name="schedule_type" value="roster" class="peer sr-only"
                                    {{ old('schedule_type') === 'roster' ? 'checked' : '' }} onchange="toggleScheduleMode()">
                                <div class="p-3.5 rounded-2xl border-2 border-slate-200 peer-checked:border-cyan-500 peer-checked:bg-cyan-50/70 transition-all h-full">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-xs font-extrabold text-slate-800 flex items-center gap-1.5">
                                            <i class="fa-solid fa-arrows-spin text-cyan-600"></i> Jadwal Roster (Shift)
                                        </span>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-cyan-100 text-cyan-700">Rotasi Selasa</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 leading-relaxed">
                                        Siklus 3 mingguan berganti tiap <strong>Selasa 07:00 WIB</strong>: 1 minggu Pagi, 1 minggu Malam, 1 minggu Libur.
                                    </p>
                                </div>
                            </label>
                        </div>

                        {{-- Opsi Shift Roster --}}
                        <div id="roster_shift_container" class="hidden p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Shift Anda pada Hari Ini <span class="text-rose-500">*</span>
                                </label>
                                <p class="text-[11px] text-slate-500 mb-2.5">
                                    Pilih posisi shift Anda untuk periode Selasa–Selasa minggu berjalan ini:
                                </p>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                    <label class="cursor-pointer">
                                        <input type="radio" name="current_shift_choice" value="pagi" class="peer sr-only"
                                            {{ old('current_shift_choice', 'pagi') === 'pagi' ? 'checked' : '' }} onchange="updateRosterPreviewUI()">
                                        <div class="p-3 rounded-xl border border-slate-200 bg-white peer-checked:border-amber-500 peer-checked:bg-amber-50/60 peer-checked:ring-1 peer-checked:ring-amber-500 transition-all text-center">
                                            <i class="fa-solid fa-sun text-amber-500 text-base mb-1"></i>
                                            <span class="block text-xs font-bold text-slate-800">Shift Pagi</span>
                                            <span class="block text-[10px] text-slate-500">07:00 – 19:00 WIB</span>
                                        </div>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="current_shift_choice" value="malam" class="peer sr-only"
                                            {{ old('current_shift_choice') === 'malam' ? 'checked' : '' }} onchange="updateRosterPreviewUI()">
                                        <div class="p-3 rounded-xl border border-slate-200 bg-white peer-checked:border-indigo-500 peer-checked:bg-indigo-50/60 peer-checked:ring-1 peer-checked:ring-indigo-500 transition-all text-center">
                                            <i class="fa-solid fa-moon text-indigo-500 text-base mb-1"></i>
                                            <span class="block text-xs font-bold text-slate-800">Shift Malam</span>
                                            <span class="block text-[10px] text-slate-500">19:00 – 07:00 WIB</span>
                                        </div>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="current_shift_choice" value="libur" class="peer sr-only"
                                            {{ old('current_shift_choice') === 'libur' ? 'checked' : '' }} onchange="updateRosterPreviewUI()">
                                        <div class="p-3 rounded-xl border border-slate-200 bg-white peer-checked:border-slate-500 peer-checked:bg-slate-100 peer-checked:ring-1 peer-checked:ring-slate-500 transition-all text-center">
                                            <i class="fa-solid fa-couch text-slate-500 text-base mb-1"></i>
                                            <span class="block text-xs font-bold text-slate-800">Sedang Libur</span>
                                            <span class="block text-[10px] text-slate-500">Off 1 Minggu</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <div class="p-3 rounded-xl bg-white border border-slate-200">
                                <div class="text-[11px] font-bold text-slate-700 mb-2 flex items-center gap-1.5">
                                    <i class="fa-solid fa-calendar-week text-cyan-600"></i>
                                    <span>Simulasi Rotasi 3 Minggu ke Depan:</span>
                                </div>
                                <div id="roster_schedule_preview" class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-[11px]"></div>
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

        function getCurrentRosterTuesday() {
            const now = new Date();
            const day = now.getDay(); // 0=Min, 1=Sen, 2=Sel
            const daysSinceTuesday = (day - 2 + 7) % 7;
            const currentTuesday = new Date(now);
            currentTuesday.setDate(now.getDate() - daysSinceTuesday);
            currentTuesday.setHours(7, 0, 0, 0);
            if (day === 2 && now.getHours() < 7) {
                currentTuesday.setDate(currentTuesday.getDate() - 7);
            }
            return currentTuesday;
        }

        function updateRosterPreviewUI() {
            const previewEl = document.getElementById('roster_schedule_preview');
            if (!previewEl) return;

            const choice = document.querySelector('input[name="current_shift_choice"]:checked')?.value || 'pagi';
            const cycle = ['pagi', 'malam', 'libur'];
            const startIndex = cycle.indexOf(choice);
            const currentTuesday = getCurrentRosterTuesday();

            const meta = {
                pagi: { label: 'Pagi (07-19)', badge: 'bg-amber-100 text-amber-800 border-amber-200' },
                malam: { label: 'Malam (19-07)', badge: 'bg-indigo-100 text-indigo-800 border-indigo-200' },
                libur: { label: 'Libur / Off', badge: 'bg-slate-200 text-slate-700 border-slate-300' },
            };

            const titles = ['Minggu Ini', 'Minggu Depan', '2 Minggu Lagi'];
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
            let html = '';

            for (let i = 0; i < 3; i++) {
                const start = new Date(currentTuesday);
                start.setDate(start.getDate() + i * 7);
                const end = new Date(start);
                end.setDate(end.getDate() + 7);
                const shiftKey = cycle[(startIndex + i) % 3];
                const m = meta[shiftKey];
                const rangeText = `${start.getDate()} ${months[start.getMonth()]} – ${end.getDate()} ${months[end.getMonth()]}`;

                html += `
                    <div class="p-2 rounded-lg border ${m.badge}">
                        <span class="block font-bold">${titles[i]}</span>
                        <span class="block text-[10px] opacity-80 mb-1">${rangeText}</span>
                        <span class="font-extrabold">${m.label}</span>
                    </div>
                `;
            }

            previewEl.innerHTML = html;
        }

        function toggleScheduleMode() {
            const type = document.querySelector('input[name="schedule_type"]:checked')?.value || 'normal';
            const rosterBox = document.getElementById('roster_shift_container');
            if (rosterBox) {
                rosterBox.classList.toggle('hidden', type !== 'roster');
                if (type === 'roster') {
                    updateRosterPreviewUI();
                }
            }
        }

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function toggleJobDropdown(forceOpen = null, returnFocus = false) {
            const panel = document.getElementById('jobDropdownPanel');
            const trigger = document.getElementById('jobDropdownTrigger');
            const icon = document.getElementById('jobChevronIcon');
            if (!panel || !trigger) return;

            const isOpen = !panel.classList.contains('hidden');
            const shouldOpen = forceOpen !== null ? forceOpen : !isOpen;

            if (shouldOpen) {
                panel.classList.remove('hidden');
                trigger.setAttribute('aria-expanded', 'true');
                if (icon) icon.classList.add('rotate-180');
                setTimeout(() => document.getElementById('jobSearchInput')?.focus(), 40);
            } else {
                panel.classList.add('hidden');
                trigger.setAttribute('aria-expanded', 'false');
                if (icon) icon.classList.remove('rotate-180');
                if (returnFocus) trigger.focus();
            }
        }

        function handleJobTriggerKeydown(event) {
            if (['Enter', ' ', 'ArrowDown'].includes(event.key)) {
                event.preventDefault();
                toggleJobDropdown(true);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                toggleJobDropdown(false, true);
            }
        }

        function handleJobSearchKeydown(event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                const firstVisibleRadio = document.querySelector('.job-item:not(.hidden) .job-radio');
                if (firstVisibleRadio) firstVisibleRadio.focus();
            } else if (event.key === 'ArrowDown') {
                event.preventDefault();
                const firstVisibleRadio = document.querySelector('.job-item:not(.hidden) .job-radio');
                if (firstVisibleRadio) firstVisibleRadio.focus();
            } else if (event.key === 'Escape') {
                event.preventDefault();
                toggleJobDropdown(false, true);
            }
        }

        function filterJobList(query) {
            const cleanQuery = (query || '').toLowerCase().trim();
            const items = document.querySelectorAll('.job-item');
            const noFound = document.getElementById('noJobFound');
            const clearBtn = document.getElementById('clearJobSearchBtn');
            const summary = document.getElementById('jobFilterSummary');

            if (clearBtn) clearBtn.classList.toggle('hidden', cleanQuery.length === 0);

            let visibleCount = 0;
            items.forEach(item => {
                const name = item.getAttribute('data-name') || '';
                const matched = name.includes(cleanQuery);
                item.classList.toggle('hidden', !matched);
                if (matched) visibleCount++;
            });

            if (noFound) noFound.classList.toggle('hidden', visibleCount > 0);
            if (summary) {
                summary.innerText = cleanQuery.length > 0 ? `Ditemukan: ${visibleCount} jabatan` : 'Daftar Jabatan (Pilih 1):';
            }
        }

        function clearJobSearch() {
            const input = document.getElementById('jobSearchInput');
            if (input) {
                input.value = '';
                filterJobList('');
                input.focus();
            }
        }

        function onJobSelectionChange(shouldClose = false) {
            const checkedRadio = document.querySelector('.job-radio:checked');
            const pillContainer = document.getElementById('selectedJobPill');
            const errorMsg = document.getElementById('job-selection-error');

            if (checkedRadio) {
                if (errorMsg) errorMsg.classList.add('hidden');
                const label = checkedRadio.getAttribute('data-label') || '';
                pillContainer.innerHTML = `
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-sky-50 text-sky-800 border border-sky-200 shadow-2xs">
                        <span class="truncate max-w-[200px] sm:max-w-[280px]">${escapeHtml(label)}</span>
                        <button type="button" onclick="resetSelectedJob(event)" class="text-sky-500 hover:text-rose-600 p-0.5 rounded cursor-pointer" title="Hapus ${escapeHtml(label)}">
                            <i class="fa-solid fa-xmark text-[10px]"></i>
                        </button>
                    </span>
                `;
                if (shouldClose) toggleJobDropdown(false, true);
            } else {
                pillContainer.innerHTML = `<span id="jobPlaceholder" class="text-slate-400 text-xs sm:text-sm py-1">Pilih 1 bagian / jabatan kerja...</span>`;
            }
        }

        function resetSelectedJob(event) {
            if (event) event.stopPropagation();
            const checkedRadio = document.querySelector('.job-radio:checked');
            if (checkedRadio) checkedRadio.checked = false;
            onJobSelectionChange(false);
        }

        document.addEventListener('click', function (e) {
            const wrapper = document.getElementById('jobDropdownWrapper');
            if (wrapper && !wrapper.contains(e.target)) {
                toggleJobDropdown(false);
            }
        });

        document.getElementById('registerForm')?.addEventListener('submit', function (e) {
            const checkedRadio = document.querySelector('.job-radio:checked');
            const errorMsg = document.getElementById('job-selection-error');
            if (!checkedRadio) {
                e.preventDefault();
                if (errorMsg) errorMsg.classList.remove('hidden');
                toggleJobDropdown(true);
            }
        });

        function updateLiveClock() {
            const clockEl = document.getElementById('liveClock');
            if (!clockEl) return;
            const now = new Date();
            const pad = (n) => String(n).padStart(2, '0');
            clockEl.textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())} WIB`;
        }
        setInterval(updateLiveClock, 1000);
        onJobSelectionChange(false);
        toggleScheduleMode();
    </script>
</body>
</html>
