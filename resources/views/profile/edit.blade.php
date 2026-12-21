@extends('layouts.app')
@section('title', 'Profil Karyawan')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700/80 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100 dark:border-slate-700/80 bg-gradient-to-r from-slate-50 via-sky-50/30 to-slate-50 dark:from-slate-800 dark:to-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-600 to-cyan-600 text-white flex items-center justify-center text-xl shadow-md">
                    <i class="fa-solid fa-user-gear"></i>
                </div>
                <div>
                    <h2 class="text-lg sm:text-xl font-black text-slate-800 dark:text-slate-100">Profil Kepegawaian</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Kelola foto profil (avatar), kata sandi akun, dan lihat informasi kepegawaian Anda.</p>
                </div>
            </div>
            <div class="px-3.5 py-2 rounded-2xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800 text-xs font-bold text-sky-700 dark:text-sky-300">
                Total Sisa Cuti: {{ $user->total_sisa_cuti }} Hari
            </div>
        </div>

        <div class="p-6 space-y-6">
            {{-- Ringkasan Kuota & Hak Akses --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200/80 dark:border-slate-700/80 text-center">
                <div>
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Sisa Cuti Tahun Lalu</span>
                    <span class="text-lg font-black text-slate-800 dark:text-slate-100">{{ $user->sisa_cuti_tahun_lalu }} Hari</span>
                    <span class="text-[10px] {{ $carryOverActive ? 'text-emerald-600' : 'text-rose-500' }} block">
                        {{ $carryOverActive ? 'Berlaku s.d. akhir ' . $carryOverMaxMonthName : 'Hangus (lewat ' . $carryOverMaxMonthName . ')' }}
                    </span>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Sisa Cuti Tahun Berjalan</span>
                    <span class="text-lg font-black text-sky-600 dark:text-sky-400">{{ $user->sisa_cuti_tahun_berjalan }} / {{ $user->kuota_cuti_tahun_berjalan }} Hari</span>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Peran / Hak Akses</span>
                    <span class="text-sm font-black text-emerald-600 dark:text-emerald-400">{{ $user->role->role_name ?? 'Karyawan' }}</span>
                </div>
            </div>

            {{-- Seksi Foto Profil / Avatar (Dapat Diubah User & HRD dengan Konfirmasi PIN) --}}
            <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data"
                  data-pin-confirm="true"
                  data-pin-title="Konfirmasi Perubahan Profil"
                  data-pin-subtitle="Masukkan 6 digit PIN keamanan untuk menyimpan atau menghapus foto avatar profil Anda."
                  class="p-6 sm:p-7 rounded-2xl bg-gradient-to-b from-sky-50/80 via-white to-slate-50/70 dark:from-sky-950/30 dark:via-slate-800/80 dark:to-slate-900/50 border border-sky-200/80 dark:border-sky-800/60 flex flex-col items-center text-center space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="update_section" value="avatar">

                <div class="space-y-1">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-100/80 dark:bg-sky-900/50 text-sky-700 dark:text-sky-300 text-[11px] font-extrabold uppercase tracking-wider">
                        <i class="fa-solid fa-camera"></i>
                        <span>Foto Profil (Avatar)</span>
                    </span>
                    <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                        Foto ini dapat diubah kapan saja (termasuk untuk Staff HRD) dan akan tampil berbentuk bulat pada header aplikasi.
                    </p>
                </div>

                <label for="avatarInput" class="relative group cursor-pointer block" title="Klik untuk memilih foto profil">
                    <div class="rounded-full p-1 bg-white dark:bg-slate-800 ring-4 ring-sky-100 dark:ring-sky-900/60 shadow-lg transition-transform group-hover:scale-[1.03]">
                        <x-user-avatar :user="$user" size="xl" id="avatarPreviewImg" fallback-id="avatarPreviewFallback" />
                    </div>
                    <span class="absolute bottom-0.5 right-0.5 w-8 h-8 rounded-full bg-sky-600 group-hover:bg-sky-700 text-white border-2 border-white dark:border-slate-800 shadow-md flex items-center justify-center text-xs transition-colors">
                        <i class="fa-solid fa-pen"></i>
                    </span>
                </label>

                <div class="flex flex-col items-center gap-2.5">
                    <div class="flex flex-wrap items-center justify-center gap-2.5">
                        <label for="avatarInput"
                               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-sky-300 dark:border-sky-700 hover:bg-sky-50 dark:hover:bg-slate-700 text-sky-700 dark:text-sky-300 text-xs font-bold shadow-xs transition cursor-pointer">
                            <i class="fa-solid fa-image"></i>
                            <span>Pilih Foto Avatar</span>
                        </label>
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-700 hover:to-cyan-700 text-white text-xs font-bold shadow-md shadow-sky-600/20 transition cursor-pointer">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>Simpan Profil Saya</span>
                        </button>
                    </div>
                    <input type="file" name="avatar" id="avatarInput" accept="image/png,image/jpeg,image/webp" class="hidden" onchange="previewProfileAvatar(this)">
                    <span id="avatarFileName" class="text-[11px] text-slate-500 dark:text-slate-400 font-medium">
                        Format: JPG, PNG, WEBP &bull; Maks. 2 MB
                    </span>

                    @if ($user->avatar_path)
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-rose-600 dark:text-rose-400 cursor-pointer pt-0.5">
                            <input type="checkbox" name="remove_avatar" value="1" class="rounded border-rose-300 text-rose-600 focus:ring-rose-500">
                            <span>Hapus foto avatar saat ini (kembalikan ke inisial)</span>
                        </label>
                    @endif
                </div>
            </form>

            {{-- Info Penguncian Data & Link WhatsApp Admin --}}
            <div class="p-4 rounded-2xl bg-amber-50/90 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/70 flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                    <i class="fa-solid fa-lock"></i>
                </div>
                <div class="flex-1 text-xs leading-relaxed text-amber-950 dark:text-amber-100 space-y-1">
                    <p class="font-extrabold">Data Identitas Kepegawaian &amp; Jadwal Dikunci (Read-Only)</p>
                    <p>
                        Data nama, NIK, jabatan, jenis kelamin, lokasi kerja, dan jadwal kedinasan dikunci untuk seluruh akun (termasuk Staff HRD) agar tidak diubah sembarangan. Anda dapat memperbarui <strong>Foto Profil</strong>, <strong>PIN Keamanan</strong>, serta <strong>Kata Sandi</strong> di halaman ini.
                        Jika terjadi kesalahan data kepegawaian atau lupa PIN &amp; kata sandi sekaligus, silakan
                        @if ($adminWhatsappUrl)
                            <a href="{{ $adminWhatsappUrl }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center gap-1 font-extrabold text-emerald-700 dark:text-emerald-300 underline decoration-emerald-500 hover:text-emerald-800 dark:hover:text-emerald-200">
                                <i class="fa-brands fa-whatsapp text-sm"></i>
                                <span>hubungi Admin melalui WhatsApp ({{ $adminWhatsappDisplay }})</span>
                            </a>.
                        @else
                            <span class="font-extrabold text-amber-900 dark:text-amber-200 underline decoration-dotted">
                                hubungi Admin via WhatsApp
                            </span>
                            <span class="text-[11px] text-amber-800 dark:text-amber-300">
                                (Nomor WhatsApp Admin belum diatur{{ $user->isHrd() ? ' — atur di menu Karyawan, Jadwal & Kuota atau .env ADMIN_WHATSAPP_NUMBER' : '' }}).
                            </span>
                        @endif
                    </p>
                </div>
            </div>

            {{-- Field Identitas Kepegawaian (Disabled untuk Karyawan & Staff HRD) --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 uppercase mb-1.5">
                        Nama Lengkap <i class="fa-solid fa-lock text-[10px] text-slate-400 ml-1"></i>
                    </label>
                    <input type="text" value="{{ $user->name }}" disabled
                        class="w-full px-3.5 py-2.5 bg-slate-100 dark:bg-slate-900/70 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 rounded-xl text-sm cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 uppercase mb-1.5">
                        NIK (Nomor Induk Karyawan) <i class="fa-solid fa-lock text-[10px] text-slate-400 ml-1"></i>
                    </label>
                    <input type="text" value="{{ $user->nik ?: '-' }}" disabled
                        class="w-full px-3.5 py-2.5 bg-slate-100 dark:bg-slate-900/70 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 rounded-xl text-sm cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 uppercase mb-1.5">
                        PIN Keamanan (6 Digit) <i class="fa-solid fa-lock text-[10px] text-slate-400 ml-1"></i>
                    </label>
                    <div class="relative">
                        <input type="text" value="••••••" disabled
                            class="w-full px-3.5 py-2.5 pr-28 bg-slate-100 dark:bg-slate-900/70 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-mono tracking-[0.25em] cursor-not-allowed">
                        <span class="absolute inset-y-0 right-2.5 flex items-center">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                Aktif &bull; Terkunci
                            </span>
                        </span>
                    </div>
                    <p class="text-[10px] text-slate-400 mt-1">PIN hanya diatur sekali saat login awal. Hubungi Admin jika lupa atau ingin mereset PIN.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 uppercase mb-1.5">
                        Bagian / Jabatan Utama <i class="fa-solid fa-lock text-[10px] text-slate-400 ml-1"></i>
                    </label>
                    <select disabled class="w-full px-3.5 py-2.5 bg-slate-100 dark:bg-slate-900/70 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 rounded-xl text-sm cursor-not-allowed">
                        @php $currentJob = $user->job_title; @endphp
                        @if($currentJob && !in_array($currentJob, $daftarJobTitle, true))
                            <option value="{{ $currentJob }}" selected>{{ $currentJob }}</option>
                        @endif
                        @foreach($daftarJobTitle as $jobOption)
                            <option value="{{ $jobOption }}" {{ $currentJob === $jobOption ? 'selected' : '' }}>
                                {{ $jobOption }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 uppercase mb-1.5">
                        Jabatan Kedua / Rangkap <i class="fa-solid fa-lock text-[10px] text-slate-400 ml-1"></i>
                    </label>
                    <select disabled class="w-full px-3.5 py-2.5 bg-slate-100 dark:bg-slate-900/70 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 rounded-xl text-sm cursor-not-allowed">
                        @php $secondJob = $user->secondary_job_title; @endphp
                        <option value="" {{ empty($secondJob) ? 'selected' : '' }}>-- Tidak Ada Jabatan Kedua --</option>
                        @if($secondJob && !in_array($secondJob, $daftarJobTitle, true))
                            <option value="{{ $secondJob }}" selected>{{ $secondJob }}</option>
                        @endif
                        @foreach($daftarJobTitle as $jobOption)
                            <option value="{{ $jobOption }}" {{ $secondJob === $jobOption ? 'selected' : '' }}>
                                {{ $jobOption }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 uppercase mb-1.5">
                        Jenis Kelamin <i class="fa-solid fa-lock text-[10px] text-slate-400 ml-1"></i>
                    </label>
                    <select disabled class="w-full px-3.5 py-2.5 bg-slate-100 dark:bg-slate-900/70 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 rounded-xl text-sm cursor-not-allowed">
                        <option value="Laki-laki" {{ $user->gender === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="Perempuan" {{ $user->gender === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 uppercase mb-1.5">
                        Lokasi Kerja (Station) <i class="fa-solid fa-lock text-[10px] text-slate-400 ml-1"></i>
                    </label>
                    <select disabled class="w-full px-3.5 py-2.5 bg-slate-100 dark:bg-slate-900/70 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 rounded-xl text-sm cursor-not-allowed">
                        @foreach($daftarStasiun as $st)
                            <option value="{{ $st->id }}" {{ (string) $user->station_id === (string) $st->id ? 'selected' : '' }}>
                                {{ $st->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Seksi Jadwal Kerja Kedinasan (Disabled / Read-Only) --}}
            @php
                $defaultShiftChoice = $rosterPreview[0]['shift_type'] ?? 'pagi';
                if (!in_array($defaultShiftChoice, ['pagi', 'malam', 'libur'], true)) {
                    $defaultShiftChoice = 'pagi';
                }
            @endphp
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider flex items-center gap-1.5">
                            <i class="fa-solid fa-clock-rotate-left text-sky-600"></i>
                            <span>Jadwal Kerja Kedinasan</span>
                            <i class="fa-solid fa-lock text-[10px] text-slate-400"></i>
                        </span>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                            Menentukan status bekerja saat ini (<strong>ON / OFF</strong>) dan perhitungan hari kerja cuti.
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold border {{ $workingStatus['badge_class'] ?? '' }}">
                        <span class="w-2 h-2 rounded-full {{ $workingStatus['dot_class'] ?? 'bg-slate-400' }}"></span>
                        <span>{{ $workingStatus['label'] ?? '-' }}</span>
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 opacity-80">
                    <label class="cursor-not-allowed block">
                        <input type="radio" disabled class="peer sr-only"
                            {{ ($user->schedule_type ?? 'normal') === 'normal' ? 'checked' : '' }}>
                        <div class="p-3.5 rounded-2xl border-2 border-slate-200 dark:border-slate-700 bg-slate-100/80 dark:bg-slate-800/70 peer-checked:border-sky-500 peer-checked:bg-sky-50/70 dark:peer-checked:bg-sky-950/30 transition-all">
                            <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 block">Reguler (Senin – Jumat)</span>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400">07:00 – 16:00 WIB, Sabtu/Minggu &amp; Hari Libur Nasional OFF.</span>
                        </div>
                    </label>
                    <label class="cursor-not-allowed block">
                        <input type="radio" disabled class="peer sr-only"
                            {{ ($user->schedule_type ?? 'normal') === 'roster' ? 'checked' : '' }}>
                        <div class="p-3.5 rounded-2xl border-2 border-slate-200 dark:border-slate-700 bg-slate-100/80 dark:bg-slate-800/70 peer-checked:border-cyan-500 peer-checked:bg-cyan-50/70 dark:peer-checked:bg-cyan-950/30 transition-all">
                            <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 block">Roster (Rotasi Setiap Selasa 07:00)</span>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400">1 minggu Pagi → 1 minggu Malam → 1 minggu Libur.</span>
                        </div>
                    </label>
                </div>

                @if ($user->isRoster())
                    <div class="space-y-3 pt-2 border-t border-slate-200 dark:border-slate-700 opacity-80">
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 uppercase">Posisi Shift Minggu Berjalan Ini</label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <label class="cursor-not-allowed">
                                <input type="radio" disabled class="peer sr-only" {{ $defaultShiftChoice === 'pagi' ? 'checked' : '' }}>
                                <div class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 peer-checked:border-amber-500 peer-checked:bg-amber-50 dark:peer-checked:bg-amber-950/40 text-center">
                                    <span class="text-xs font-bold block">Shift Pagi</span>
                                    <span class="text-[10px] text-slate-500">07:00 – 19:00</span>
                                </div>
                            </label>
                            <label class="cursor-not-allowed">
                                <input type="radio" disabled class="peer sr-only" {{ $defaultShiftChoice === 'malam' ? 'checked' : '' }}>
                                <div class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 peer-checked:border-indigo-500 peer-checked:bg-indigo-50 dark:peer-checked:bg-indigo-950/40 text-center">
                                    <span class="text-xs font-bold block">Shift Malam</span>
                                    <span class="text-[10px] text-slate-500">19:00 – 07:00</span>
                                </div>
                            </label>
                            <label class="cursor-not-allowed">
                                <input type="radio" disabled class="peer sr-only" {{ $defaultShiftChoice === 'libur' ? 'checked' : '' }}>
                                <div class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 peer-checked:border-slate-500 peer-checked:bg-slate-200 dark:peer-checked:bg-slate-700 text-center">
                                    <span class="text-xs font-bold block">Sedang Libur</span>
                                    <span class="text-[10px] text-slate-500">Off 1 Minggu</span>
                                </div>
                            </label>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Ubah PIN Keamanan 6 Digit (Wajib Masukkan Kata Sandi Akun) --}}
            <form action="{{ route('profile.update') }}" method="POST"
                  class="pt-4 border-t border-slate-100 dark:border-slate-700 space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="update_section" value="pin">

                <div>
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fa-solid fa-shield-halved text-amber-500"></i>
                        <span>Keamanan Akun — Ubah PIN Keamanan (Wajib Konfirmasi Kata Sandi)</span>
                    </span>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        Masukkan kata sandi akun Anda saat ini untuk mengganti PIN keamanan 6 digit angka.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase mb-1.5">Kata Sandi Saat Ini</label>
                        <input type="password" name="current_password" required autocomplete="current-password" placeholder="Masukkan kata sandi Anda"
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm">
                        @error('current_password')
                            <p class="text-xs font-semibold text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase mb-1.5">PIN Keamanan Baru (6 Digit)</label>
                        <input type="password" name="new_pin" required inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="new-password" placeholder="••••••"
                            oninput="this.value = this.value.replace(/\D+/g, '').slice(0, 6)"
                            class="w-full px-3.5 py-2.5 font-mono tracking-[0.35em] bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm">
                        @error('new_pin')
                            <p class="text-xs font-semibold text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase mb-1.5">Konfirmasi PIN Baru</label>
                        <input type="password" name="new_pin_confirmation" required inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="new-password" placeholder="••••••"
                            oninput="this.value = this.value.replace(/\D+/g, '').slice(0, 6)"
                            class="w-full px-3.5 py-2.5 font-mono tracking-[0.35em] bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm">
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                        class="px-6 py-3 rounded-2xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs sm:text-sm shadow-md cursor-pointer">
                        <i class="fa-solid fa-shield-halved mr-1.5"></i> Simpan PIN Baru
                    </button>
                </div>
            </form>

            {{-- Ubah Kata Sandi Baru (Form Terpisah di Bawah + Wajib PIN Keamanan) --}}
            <form action="{{ route('profile.update') }}" method="POST"
                  data-pin-confirm="true"
                  data-pin-title="Konfirmasi Ubah Kata Sandi"
                  data-pin-subtitle="Masukkan 6 digit PIN keamanan akun Anda untuk menyetujui perubahan kata sandi."
                  class="pt-4 border-t border-slate-100 dark:border-slate-700 space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="update_section" value="password">

                <div>
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fa-solid fa-key text-sky-600"></i>
                        <span>Keamanan Akun — Ubah Kata Sandi (Wajib Verifikasi PIN 6 Digit)</span>
                    </span>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        Gunakan minimal 8 karakter untuk memperbarui kata sandi akun Anda.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase mb-1.5">Kata Sandi Baru</label>
                        <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter"
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase mb-1.5">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" name="password_confirmation" required minlength="8" placeholder="Ulangi kata sandi baru"
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm">
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                        class="px-6 py-3 rounded-2xl bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-700 hover:to-cyan-700 text-white font-bold text-xs sm:text-sm shadow-md cursor-pointer">
                        <i class="fa-solid fa-key mr-1.5"></i> Simpan Kata Sandi Baru
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@push('scripts')
<script>
    function previewProfileAvatar(input) {
        const file = input.files && input.files[0];
        const fileNameEl = document.getElementById('avatarFileName');
        const imgEl = document.getElementById('avatarPreviewImg');
        const fallbackEl = document.getElementById('avatarPreviewFallback');

        if (!file) {
            if (fileNameEl) fileNameEl.textContent = 'Format: JPG, PNG, WEBP • Maks. 2 MB';
            return;
        }

        if (fileNameEl) fileNameEl.textContent = file.name;

        const reader = new FileReader();
        reader.onload = function (e) {
            if (imgEl && e.target?.result) {
                imgEl.src = e.target.result;
                imgEl.classList.remove('hidden');
            }
            if (fallbackEl) {
                fallbackEl.classList.add('hidden');
            }
        };
        reader.readAsDataURL(file);
    }
</script>
@endpush
@endsection
