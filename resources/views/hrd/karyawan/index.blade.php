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
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, NIP, jabatan..."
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
                                            @if(! $emp->is_active)
                                                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">Nonaktif</span>
                                            @endif
                                            @if($emp->hasPinConfigured())
                                                <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 text-[10px] font-bold">PIN Aktif</span>
                                            @else
                                                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 text-[10px] font-bold">Belum Set PIN</span>
                                            @endif
                                        </div>
                                        <span class="text-[11px] text-slate-500 block font-mono">NIP: {{ $emp->nip }}</span>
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
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            data-emp="{{ json_encode($emp->only(['id', 'name', 'nip', 'gender', 'role_id', 'station_id', 'job_title', 'secondary_job_title', 'schedule_type', 'sisa_cuti_tahun_lalu', 'kuota_cuti_tahun_berjalan', 'sisa_cuti_tahun_berjalan', 'is_active'])) }}"
                                            data-shift="{{ $shiftChoice }}"
                                            onclick="openKaryawanModal(this)"
                                            class="px-3 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold inline-flex items-center gap-1.5 cursor-pointer">
                                        <i class="fa-solid fa-sliders"></i>
                                        <span>Atur</span>
                                    </button>
                                    @if($emp->hasPinConfigured())
                                        <form action="{{ route('hrd.karyawan.reset-pin', $emp) }}" method="POST"
                                              data-pin-confirm="true"
                                              data-pin-tone="danger"
                                              data-pin-title="Konfirmasi Reset PIN Karyawan"
                                              data-pin-subtitle="PIN milik {{ $emp->name }} (NIP: {{ $emp->nip }}) akan direset sehingga pengguna harus membuat PIN 6 digit baru. Masukkan PIN HRD Anda.">
                                            @csrf
                                            <button type="submit"
                                                    class="px-3 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 font-bold inline-flex items-center gap-1.5 cursor-pointer"
                                                    title="Reset PIN Keamanan Karyawan">
                                                <i class="fa-solid fa-key"></i>
                                                <span>Reset PIN</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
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

        <form id="editKaryawanForm" method="POST"
              data-pin-confirm="true"
              data-pin-title="Konfirmasi Perubahan Data Karyawan"
              data-pin-subtitle="Masukkan 6 digit PIN keamanan HRD Anda untuk menyimpan perubahan role, identitas, penempatan, jadwal, atau kuota cuti karyawan."
              class="p-6 space-y-4 overflow-y-auto text-xs">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" id="m_name" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">NIP / NIK Pegawai</label>
                    <input type="text" name="nip" id="m_nip" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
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
    </div>
</div>

@push('scripts')
<script>
    const baseKaryawanUpdateUrl = @json(url('/hrd/karyawan'));

    function toggleModalRosterBox() {
        const type = document.getElementById('m_schedule_type').value;
        document.getElementById('m_shift_choice').classList.toggle('hidden', type !== 'roster');
    }

    function openKaryawanModal(btn) {
        const emp = JSON.parse(btn.dataset.emp);
        const shiftChoice = btn.dataset.shift || 'pagi';
        document.getElementById('modalEmpTitle').textContent = 'Pengaturan: ' + emp.name;
        document.getElementById('editKaryawanForm').action = `${baseKaryawanUpdateUrl}/${emp.id}`;
        document.getElementById('m_name').value = emp.name || '';
        document.getElementById('m_nip').value = emp.nip || '';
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
        document.getElementById('editKaryawanModal').classList.remove('hidden');
    }

    function closeKaryawanModal() {
        document.getElementById('editKaryawanModal').classList.add('hidden');
    }
</script>
@endpush
@endsection
