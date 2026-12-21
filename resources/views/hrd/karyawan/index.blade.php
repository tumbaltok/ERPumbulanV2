@extends('layouts.app')
@section('title', 'Manajemen Karyawan, Jadwal & Kuota Cuti | HRD')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                <a href="{{ route('dashboard') }}" class="hover:text-sky-600">Dashboard</a>
                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                <span class="text-sky-600 font-bold">Karyawan, Jadwal & Kuota</span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100">Manajemen Karyawan, Jadwal & Kuota Cuti</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                Pantau status bekerja (ON / OFF), kelola jadwal Reguler vs Roster, role hak akses, serta saldo cuti pegawai.
            </p>
        </div>

        <a href="{{ route('hrd.stations.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:border-sky-300 text-xs font-bold text-slate-700 dark:text-slate-200 shadow-xs shrink-0">
            <i class="fa-solid fa-map-location-dot text-sky-600"></i>
            <span>Kelola Lokasi Kerja</span>
        </a>
    </div>

    {{-- Ringkasan Operasional --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 shadow-xs">
            <span class="text-[11px] font-bold uppercase text-slate-400">Total Karyawan</span>
            <p class="text-2xl font-black text-slate-800 dark:text-slate-100 mt-1">{{ $stats['total'] }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-emerald-200/80 dark:border-emerald-800 shadow-xs">
            <span class="text-[11px] font-bold uppercase text-emerald-600">Sedang Bekerja (ON)</span>
            <p class="text-2xl font-black text-emerald-600 mt-1">{{ $stats['on'] }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-sky-200/80 dark:border-sky-800 shadow-xs">
            <span class="text-[11px] font-bold uppercase text-sky-600">Jadwal Reguler</span>
            <p class="text-2xl font-black text-sky-600 mt-1">{{ $stats['normal'] }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-cyan-200/80 dark:border-cyan-800 shadow-xs">
            <span class="text-[11px] font-bold uppercase text-cyan-600">Jadwal Roster</span>
            <p class="text-2xl font-black text-cyan-600 mt-1">{{ $stats['roster'] }}</p>
        </div>
    </div>

    {{-- Pengaturan HRD: Batas Sisa Cuti & WhatsApp Admin --}}
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-amber-200/80 dark:border-amber-800/60 p-4 sm:p-5 shadow-xs">
        <form action="{{ route('hrd.karyawan.settings') }}" method="POST"
              data-pin-confirm="true"
              data-pin-title="Konfirmasi Pengaturan Sistem HRD"
              data-pin-subtitle="Masukkan 6 digit PIN keamanan HRD untuk mengubah batas berlaku sisa cuti tahun lalu atau nomor WhatsApp Admin."
              class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end text-xs">
            @csrf
            @method('PUT')
            <div class="lg:col-span-5 space-y-1">
                <label class="font-extrabold text-slate-800 dark:text-slate-100 flex items-center gap-1.5">
                    <i class="fa-solid fa-calendar-check text-amber-500"></i>
                    <span>Batas Berlaku Sisa Cuti Tahun Kemarin</span>
                </label>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    Saat ini berlaku s.d. akhir <strong>{{ $carryOverMaxMonthName }}</strong>, setelahnya hangus menjadi 0.
                </p>
                <select name="carry_over_max_month" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 font-bold text-xs">
                    @foreach($monthOptions as $num => $label)
                        <option value="{{ $num }}" {{ (int) $carryOverMaxMonth === (int) $num ? 'selected' : '' }}>
                            Akhir {{ $label }} (Bulan {{ $num }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-5 space-y-1">
                <label class="font-extrabold text-slate-800 dark:text-slate-100 flex items-center gap-1.5">
                    <i class="fa-brands fa-whatsapp text-emerald-500"></i>
                    <span>Nomor WhatsApp Admin (Untuk Link Ubah Profil)</span>
                </label>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    Ditampilkan sebagai link chat Admin pada halaman Profil karyawan.
                </p>
                <input type="text"
                       name="admin_whatsapp_number"
                       value="{{ old('admin_whatsapp_number', $adminWhatsappNumber) }}"
                       placeholder="Contoh: 081234567890 atau 6281234567890"
                       class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 font-semibold text-xs">
            </div>

            <div class="lg:col-span-2 flex justify-end">
                <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold cursor-pointer">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>

    {{-- Filter --}}
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-4 shadow-xs">
        <form action="{{ route('hrd.karyawan.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, NIK, jabatan..."
                   class="px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100">
            <select name="role_id" class="px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100">
                <option value="all">Semua Role</option>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}" {{ (string) $roleFilter === (string) $role->id ? 'selected' : '' }}>{{ $role->role_name }}</option>
                @endforeach
            </select>
            <select name="station_id" class="px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100">
                <option value="all">Semua Lokasi Kerja</option>
                @foreach($stations as $st)
                    <option value="{{ $st->id }}" {{ (string) $stationFilter === (string) $st->id ? 'selected' : '' }}>{{ $st->name }}</option>
                @endforeach
            </select>
            <select name="schedule_type" class="px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100">
                <option value="all">Semua Jadwal Kerja</option>
                <option value="normal" {{ $scheduleFilter === 'normal' ? 'selected' : '' }}>Reguler (Senin-Jumat)</option>
                <option value="roster" {{ $scheduleFilter === 'roster' ? 'selected' : '' }}>Roster (Rotasi Selasa)</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold cursor-pointer">
                    <i class="fa-solid fa-filter mr-1"></i> Filter
                </button>
                <a href="{{ route('hrd.karyawan.index') }}" class="px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tabel Karyawan --}}
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-900/60 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100 dark:border-slate-700">
                        <th class="px-5 py-4">Karyawan</th>
                        <th class="px-5 py-4">Role & Penempatan</th>
                        <th class="px-5 py-4">Jadwal & Status Saat Ini</th>
                        <th class="px-5 py-4 text-center">Saldo Cuti</th>
                        <th class="px-5 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                    @forelse($karyawans as $emp)
                        @php
                            $ws = $workingStatuses[$emp->id]['status'] ?? [];
                            $sch = $workingStatuses[$emp->id]['schedule'] ?? [];
                            $shiftChoice = $workingStatuses[$emp->id]['shift_choice'] ?? 'pagi';
                        @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-700/30">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <x-user-avatar :user="$emp" size="md" />
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-extrabold text-slate-800 dark:text-slate-100">{{ $emp->name }}</span>
                                            @if($emp->id === auth()->id())
                                                <span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300 text-[10px] font-bold">Akun Anda</span>
                                            @endif
                                            @if(! $emp->is_active)
                                                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">Nonaktif</span>
                                            @endif
                                            @if($emp->hasPinConfigured())
                                                <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 text-[10px] font-bold">PIN Aktif</span>
                                            @else
                                                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 text-[10px] font-bold">Belum Set PIN</span>
                                            @endif
                                            @if($emp->userPin?->must_change_password)
                                                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 text-[10px] font-bold">Wajib Ganti Password</span>
                                            @endif
                                        </div>
                                        <span class="text-[11px] text-slate-500 block font-mono">NIK: {{ $emp->nik }}</span>
                                        <span class="text-[11px] text-sky-700 dark:text-sky-400 font-semibold block">{{ $emp->display_job_title ?: '-' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-block px-2 py-0.5 rounded-lg bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-300 font-bold border border-sky-200 dark:border-sky-800">
                                    {{ $emp->role->role_name ?? 'Karyawan' }}
                                </span>
                                <span class="block text-slate-600 dark:text-slate-300 mt-1">{{ $emp->station->name ?? '-' }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold border {{ $ws['badge_class'] ?? '' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $ws['dot_class'] ?? 'bg-slate-400' }}"></span>
                                    <span>{{ $ws['label'] ?? '-' }}</span>
                                </span>
                                <span class="block text-[11px] text-slate-500 mt-1">
                                    {{ $emp->schedule_label }} • {{ $sch['shift_name'] ?? '-' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                <span class="font-black text-sm text-slate-800 dark:text-slate-100">{{ $emp->total_sisa_cuti }} H</span>
                                <span class="block text-[10px] text-slate-400">
                                    Lalu: {{ $emp->sisa_cuti_tahun_lalu }} • Kini {{ $emp->cuti_quota_year ?? now()->year }}: {{ $emp->sisa_cuti_tahun_berjalan }}/{{ $emp->kuota_cuti_tahun_berjalan }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                <button type="button"
                                        data-emp="{{ json_encode($emp->only(['id', 'name', 'nik', 'gender', 'role_id', 'station_id', 'job_title', 'secondary_job_title', 'schedule_type', 'sisa_cuti_tahun_lalu', 'kuota_cuti_tahun_berjalan', 'sisa_cuti_tahun_berjalan', 'is_active'])) }}"
                                        data-shift="{{ $shiftChoice }}"
                                        onclick="openKaryawanModal(this)"
                                        class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold inline-flex items-center gap-1.5 shadow-xs cursor-pointer">
                                    <i class="fa-solid fa-sliders"></i>
                                    <span>Atur</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                                Tidak ada data karyawan yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Edit Karyawan --}}
<div id="editKaryawanModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-800 w-full max-w-2xl rounded-3xl border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden max-h-[92vh] flex flex-col">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
            <div>
                <h3 class="text-base font-black text-slate-800 dark:text-slate-100" id="modalEmpTitle">Pengaturan Karyawan</h3>
                <p class="text-xs text-slate-500">Atur role, lokasi kerja, jadwal kedinasan, dan saldo cuti</p>
            </div>
            <button type="button" onclick="closeKaryawanModal()" class="text-slate-400 hover:text-rose-600 p-2 rounded-xl cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <div class="p-6 space-y-6 overflow-y-auto text-xs">
            <form id="editKaryawanForm" method="POST"
                  data-pin-confirm="true"
                  data-pin-title="Konfirmasi Perubahan Data Karyawan"
                  data-pin-subtitle="Masukkan 6 digit PIN keamanan HRD Anda untuk menyimpan perubahan role, identitas, penempatan, jadwal, atau kuota cuti karyawan."
                  class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" id="m_name" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">NIK (Nomor Induk Karyawan)</label>
                    <input type="text" name="nik" id="m_nik" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Jenis Kelamin</label>
                    <select name="gender" id="m_gender" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                        <option value="Laki-laki">Laki-laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Role Hak Akses</label>
                    <select name="role_id" id="m_role_id" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->role_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Lokasi Kerja (Station)</label>
                    <select name="station_id" id="m_station_id" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                        <option value="">-- Belum Ditentukan --</option>
                        @foreach($stations as $st)
                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Bagian / Jabatan Utama</label>
                    <select name="job_title" id="m_job_title" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                        @foreach($jobTitles as $jobOption)
                            <option value="{{ $jobOption }}">{{ $jobOption }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Jabatan Kedua / Rangkap (Opsional)</label>
                    <select name="secondary_job_title" id="m_secondary_job_title" class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                        <option value="">-- Tidak Ada Jabatan Kedua --</option>
                        @foreach($jobTitles as $jobOption)
                            <option value="{{ $jobOption }}">{{ $jobOption }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Jadwal Kerja --}}
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 space-y-3">
                <label class="block font-bold text-slate-700 dark:text-slate-200">Jadwal Kerja Kedinasan</label>
                <div class="grid grid-cols-2 gap-3">
                    <select name="schedule_type" id="m_schedule_type" onchange="toggleModalRosterBox()" class="px-3 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        <option value="normal">Reguler (Senin – Jumat)</option>
                        <option value="roster">Roster (Rotasi Selasa)</option>
                    </select>
                    <select name="current_shift_choice" id="m_shift_choice" class="hidden px-3 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        <option value="pagi">Minggu Ini: Shift Pagi (07–19)</option>
                        <option value="malam">Minggu Ini: Shift Malam (19–07)</option>
                        <option value="libur">Minggu Ini: Libur / Off</option>
                    </select>
                </div>
            </div>

            {{-- Kuota Cuti --}}
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Sisa Thn Lalu (s.d. {{ $carryOverMaxMonthName }})</label>
                    <input type="number" min="0" max="60" name="sisa_cuti_tahun_lalu" id="m_sisa_lalu" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Kuota Tahunan</label>
                    <input type="number" min="0" max="60" name="kuota_cuti_tahun_berjalan" id="m_kuota_kini" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Sisa Thn Berjalan</label>
                    <input type="number" min="0" max="60" name="sisa_cuti_tahun_berjalan" id="m_sisa_kini" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                </div>
            </div>

            <div class="flex items-center gap-2">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" id="m_is_active" value="1" class="rounded text-sky-600">
                <label for="m_is_active" class="font-bold text-slate-700 dark:text-slate-200">Akun Karyawan Aktif</label>
            </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-700">
                    <button type="button" onclick="closeKaryawanModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 font-bold cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>

            {{-- Panel Pemulihan Akses: 3 Tombol Reset (PIN / Password / Password & PIN) --}}
            <div id="resetAccessSection" class="pt-5 border-t-2 border-dashed border-slate-200 dark:border-slate-700 space-y-4">
                <div>
                    <h4 class="font-black text-slate-800 dark:text-slate-100 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-shield-halved text-amber-500"></i>
                        <span>Reset Akses Akun (Lupa PIN / Password)</span>
                    </h4>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        Pilih jenis reset sesuai kendala karyawan. Data role, kuota cuti, serta histori Cuti, CAR &amp; MPR tetap aman dan tidak terhapus.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <button type="button"
                            id="btnModeResetPin"
                            onclick="openResetAccessMode('pin')"
                            class="px-3.5 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 dark:bg-amber-950/40 dark:hover:bg-amber-950/70 dark:text-amber-300 dark:border-amber-800 font-bold flex items-center justify-center gap-1.5 transition cursor-pointer">
                        <i class="fa-solid fa-key"></i>
                        <span>Reset PIN</span>
                    </button>
                    <button type="button"
                            id="btnModeResetPassword"
                            onclick="openResetAccessMode('password')"
                            class="px-3.5 py-2.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-300 dark:bg-sky-950/40 dark:hover:bg-sky-950/70 dark:text-sky-300 dark:border-sky-800 font-bold flex items-center justify-center gap-1.5 transition cursor-pointer">
                        <i class="fa-solid fa-lock-open"></i>
                        <span>Reset Password</span>
                    </button>
                    <button type="button"
                            id="btnModeResetBoth"
                            onclick="openResetAccessMode('both')"
                            class="px-3.5 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-300 dark:bg-rose-950/40 dark:hover:bg-rose-950/70 dark:text-rose-300 dark:border-rose-800 font-bold flex items-center justify-center gap-1.5 transition cursor-pointer">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>Reset Password &amp; PIN</span>
                    </button>
                </div>

                <form id="resetAccessForm" method="POST"
                      data-pin-confirm="true"
                      data-pin-tone="danger"
                      class="hidden p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-700 space-y-3.5">
                    @csrf

                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h5 id="resetPanelTitle" class="font-extrabold text-slate-800 dark:text-slate-100 text-xs"></h5>
                            <p id="resetPanelDesc" class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5"></p>
                        </div>
                        <button type="button" onclick="closeResetAccessPanel()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer" title="Tutup">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <div id="resetNewPasswordGroup" class="hidden space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="r_new_password" class="block font-bold text-slate-700 dark:text-slate-200">Password Baru User (Min. 8 Karakter)</label>
                            <button type="button"
                                    onclick="document.getElementById('r_new_password').value = 'umbulan123'"
                                    class="text-[10px] font-bold text-sky-600 hover:underline cursor-pointer">
                                Isi Default: umbulan123
                            </button>
                        </div>
                        <div class="relative">
                            <input type="password" name="new_password" id="r_new_password" minlength="8" autocomplete="new-password"
                                   placeholder="Masukkan password baru untuk user"
                                   class="w-full px-3 py-2.5 pr-10 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <button type="button" onclick="toggleInputEye('r_new_password', 'r_new_password_eye')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-sky-600 cursor-pointer">
                                <i id="r_new_password_eye" class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div id="resetNewPinGroup" class="hidden space-y-1.5">
                        <label for="r_new_pin" class="block font-bold text-slate-700 dark:text-slate-200">PIN Baru User (6 Digit Angka)</label>
                        <div class="relative">
                            <input type="password" name="new_pin" id="r_new_pin" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="new-password"
                                   placeholder="Contoh: 123456"
                                   oninput="this.value = this.value.replace(/\D+/g, '').slice(0, 6)"
                                   class="w-full px-3 py-2.5 pr-10 font-mono tracking-[0.3em] rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <button type="button" onclick="toggleInputEye('r_new_pin', 'r_new_pin_eye')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-sky-600 cursor-pointer">
                                <i id="r_new_pin_eye" class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" onclick="closeResetAccessPanel()" class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 font-bold cursor-pointer">Batal</button>
                        <button type="submit" id="resetAccessSubmitBtn" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold inline-flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-check"></i>
                            <span>Simpan Reset Akses</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const baseKaryawanUpdateUrl = @json(url('/hrd/karyawan'));
    let activeModalEmployee = null;

    function toggleInputEye(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        if (!input || !icon) return;
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'fa-solid fa-eye-slash';
        } else {
            input.type = 'password';
            icon.className = 'fa-solid fa-eye';
        }
    }

    function toggleModalRosterBox() {
        const type = document.getElementById('m_schedule_type').value;
        document.getElementById('m_shift_choice').classList.toggle('hidden', type !== 'roster');
    }

    function closeResetAccessPanel() {
        const form = document.getElementById('resetAccessForm');
        const pwdGroup = document.getElementById('resetNewPasswordGroup');
        const pinGroup = document.getElementById('resetNewPinGroup');
        const pwdInput = document.getElementById('r_new_password');
        const pinInput = document.getElementById('r_new_pin');

        form.classList.add('hidden');
        pwdGroup.classList.add('hidden');
        pinGroup.classList.add('hidden');
        pwdInput.disabled = true;
        pwdInput.required = false;
        pwdInput.value = '';
        pinInput.disabled = true;
        pinInput.required = false;
        pinInput.value = '';
    }

    function openResetAccessMode(mode) {
        if (!activeModalEmployee) return;

        const form = document.getElementById('resetAccessForm');
        const pwdGroup = document.getElementById('resetNewPasswordGroup');
        const pinGroup = document.getElementById('resetNewPinGroup');
        const pwdInput = document.getElementById('r_new_password');
        const pinInput = document.getElementById('r_new_pin');
        const titleEl = document.getElementById('resetPanelTitle');
        const descEl = document.getElementById('resetPanelDesc');
        const emp = activeModalEmployee;

        pwdInput.value = '';
        pinInput.value = '';
        pwdInput.type = 'password';
        pinInput.type = 'password';
        document.getElementById('r_new_password_eye').className = 'fa-solid fa-eye';
        document.getElementById('r_new_pin_eye').className = 'fa-solid fa-eye';

        if (mode === 'pin') {
            form.action = `${baseKaryawanUpdateUrl}/${emp.id}/reset-pin`;
            form.dataset.pinTitle = 'Konfirmasi Reset PIN Karyawan';
            form.dataset.pinSubtitle = `PIN baru yang Anda masukkan akan langsung berlaku untuk ${emp.name} (NIK: ${emp.nik}). Masukkan PIN HRD Anda untuk otorisasi.`;
            titleEl.textContent = '1. Reset PIN Baru (User Lupa PIN)';
            descEl.textContent = 'Masukkan 6 digit PIN baru untuk user. Password lama user tetap berlaku.';
            pwdGroup.classList.add('hidden');
            pwdInput.disabled = true;
            pwdInput.required = false;
            pinGroup.classList.remove('hidden');
            pinInput.disabled = false;
            pinInput.required = true;
        } else if (mode === 'password') {
            form.action = `${baseKaryawanUpdateUrl}/${emp.id}/reset-password`;
            form.dataset.pinTitle = 'Konfirmasi Reset Password Karyawan';
            form.dataset.pinSubtitle = `Password baru yang Anda masukkan akan langsung berlaku untuk ${emp.name} (NIK: ${emp.nik}). Masukkan PIN HRD Anda untuk otorisasi.`;
            titleEl.textContent = '2. Reset Password Baru (User Lupa Password)';
            descEl.textContent = 'Masukkan password baru untuk user. PIN keamanan lama user tetap dipertahankan.';
            pwdGroup.classList.remove('hidden');
            pwdInput.disabled = false;
            pwdInput.required = true;
            pinGroup.classList.add('hidden');
            pinInput.disabled = true;
            pinInput.required = false;
        } else {
            form.action = `${baseKaryawanUpdateUrl}/${emp.id}/reset-password-pin`;
            form.dataset.pinTitle = 'Konfirmasi Reset Password & PIN Karyawan';
            form.dataset.pinSubtitle = `Password baru dan PIN baru untuk ${emp.name} (NIK: ${emp.nik}) akan langsung diaktifkan. Masukkan PIN HRD Anda untuk otorisasi.`;
            titleEl.textContent = '3. Reset Password & PIN Baru (Lupa Keduanya)';
            descEl.textContent = 'Masukkan password baru dan PIN 6 digit baru yang akan dipakai user untuk mengakses akunnya.';
            pwdGroup.classList.remove('hidden');
            pwdInput.disabled = false;
            pwdInput.required = true;
            pinGroup.classList.remove('hidden');
            pinInput.disabled = false;
            pinInput.required = true;
        }

        form.classList.remove('hidden');
        form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function openKaryawanModal(btn) {
        const emp = JSON.parse(btn.dataset.emp);
        activeModalEmployee = emp;
        const shiftChoice = btn.dataset.shift || 'pagi';
        document.getElementById('modalEmpTitle').textContent = 'Pengaturan: ' + emp.name;
        document.getElementById('editKaryawanForm').action = `${baseKaryawanUpdateUrl}/${emp.id}`;
        document.getElementById('m_name').value = emp.name || '';
        document.getElementById('m_nik').value = emp.nik || '';
        document.getElementById('m_gender').value = emp.gender || 'Laki-laki';
        document.getElementById('m_role_id').value = emp.role_id || '';
        document.getElementById('m_station_id').value = emp.station_id || '';
        document.getElementById('m_job_title').value = emp.job_title || '';
        document.getElementById('m_secondary_job_title').value = emp.secondary_job_title || '';
        document.getElementById('m_schedule_type').value = emp.schedule_type || 'normal';
        document.getElementById('m_shift_choice').value = shiftChoice || 'pagi';
        document.getElementById('m_sisa_lalu').value = emp.sisa_cuti_tahun_lalu ?? 0;
        document.getElementById('m_kuota_kini').value = emp.kuota_cuti_tahun_berjalan ?? 12;
        document.getElementById('m_sisa_kini').value = emp.sisa_cuti_tahun_berjalan ?? 12;
        document.getElementById('m_is_active').checked = Boolean(emp.is_active);
        toggleModalRosterBox();
        closeResetAccessPanel();
        document.getElementById('editKaryawanModal').classList.remove('hidden');
    }

    function closeKaryawanModal() {
        closeResetAccessPanel();
        activeModalEmployee = null;
        document.getElementById('editKaryawanModal').classList.add('hidden');
    }
</script>
@endpush
@endsection
