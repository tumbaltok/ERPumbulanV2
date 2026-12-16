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
                    <p class="text-xs text-slate-500 dark:text-slate-400">Kelola jabatan, lokasi kerja, dan jadwal kedinasan Anda.</p>
                </div>
            </div>
            <div class="px-3.5 py-2 rounded-2xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800 text-xs font-bold text-sky-700 dark:text-sky-300">
                Total Sisa Cuti: {{ $user->total_sisa_cuti }} Hari
            </div>
        </div>

        <form action="{{ route('profile.update') }}" method="POST" class="p-6 space-y-6">
            @csrf
            @method('PUT')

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

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase mb-1.5">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                        class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase mb-1.5">NIP / NIK Pegawai</label>
                    <input type="text" name="nip" value="{{ old('nip', $user->nip) }}"
                        class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase mb-1.5">Bagian / Jabatan (Job Title)</label>
                    <select name="job_title" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm">
                        @php $currentJob = old('job_title', $user->job_title); @endphp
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
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase mb-1.5">Jenis Kelamin</label>
                    <select name="gender" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm">
                        <option value="Laki-laki" {{ old('gender', $user->gender) === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="Perempuan" {{ old('gender', $user->gender) === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase mb-1.5">Lokasi Kerja (Station)</label>
                    <select name="station_id" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm">
                        @foreach($daftarStasiun as $st)
                            <option value="{{ $st->id }}" {{ (string) old('station_id', $user->station_id) === (string) $st->id ? 'selected' : '' }}>
                                {{ $st->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase mb-1.5">TMT Bekerja</label>
                    <input type="date" name="tmt_bekerja" value="{{ old('tmt_bekerja', optional($user->tmt_bekerja)->format('Y-m-d')) }}"
                        class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm">
                </div>
            </div>

            {{-- Seksi Jadwal Kerja Kedinasan --}}
            @php
                $defaultShiftChoice = old('current_shift_choice', ($rosterPreview[0]['shift_type'] ?? 'pagi'));
                if (!in_array($defaultShiftChoice, ['pagi', 'malam', 'libur'], true)) {
                    $defaultShiftChoice = 'pagi';
                }
            @endphp
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="text-xs font-bold text-sky-600 dark:text-sky-400 uppercase tracking-wider block">
                            <i class="fa-solid fa-clock-rotate-left mr-1"></i> Jadwal Kerja Kedinasan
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

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <label class="cursor-pointer block">
                        <input type="radio" name="schedule_type" value="normal" class="peer sr-only"
                            {{ old('schedule_type', $user->schedule_type ?? 'normal') === 'normal' ? 'checked' : '' }} onchange="toggleProfileSchedule()">
                        <div class="p-3.5 rounded-2xl border-2 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 peer-checked:border-sky-500 peer-checked:bg-sky-50/70 dark:peer-checked:bg-sky-950/30 transition-all">
                            <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 block">Reguler (Senin – Jumat)</span>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400">07:00 – 16:00 WIB, Sabtu/Minggu & Hari Libur Nasional OFF.</span>
                        </div>
                    </label>
                    <label class="cursor-pointer block">
                        <input type="radio" name="schedule_type" value="roster" class="peer sr-only"
                            {{ old('schedule_type', $user->schedule_type ?? 'normal') === 'roster' ? 'checked' : '' }} onchange="toggleProfileSchedule()">
                        <div class="p-3.5 rounded-2xl border-2 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 peer-checked:border-cyan-500 peer-checked:bg-cyan-50/70 dark:peer-checked:bg-cyan-950/30 transition-all">
                            <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 block">Roster (Rotasi Setiap Selasa 07:00)</span>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400">1 minggu Pagi → 1 minggu Malam → 1 minggu Libur.</span>
                        </div>
                    </label>
                </div>

                <div id="profile_roster_box" class="hidden space-y-3 pt-2 border-t border-slate-200 dark:border-slate-700">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase">Posisi Shift Minggu Berjalan Ini</label>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <label class="cursor-pointer">
                            <input type="radio" name="current_shift_choice" value="pagi" class="peer sr-only"
                                {{ $defaultShiftChoice === 'pagi' ? 'checked' : '' }}>
                            <div class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 peer-checked:border-amber-500 peer-checked:bg-amber-50 dark:peer-checked:bg-amber-950/40 text-center">
                                <span class="text-xs font-bold block">Shift Pagi</span>
                                <span class="text-[10px] text-slate-500">07:00 – 19:00</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="current_shift_choice" value="malam" class="peer sr-only"
                                {{ $defaultShiftChoice === 'malam' ? 'checked' : '' }}>
                            <div class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 peer-checked:border-indigo-500 peer-checked:bg-indigo-50 dark:peer-checked:bg-indigo-950/40 text-center">
                                <span class="text-xs font-bold block">Shift Malam</span>
                                <span class="text-[10px] text-slate-500">19:00 – 07:00</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="current_shift_choice" value="libur" class="peer sr-only"
                                {{ $defaultShiftChoice === 'libur' ? 'checked' : '' }}>
                            <div class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 peer-checked:border-slate-500 peer-checked:bg-slate-200 dark:peer-checked:bg-slate-700 text-center">
                                <span class="text-xs font-bold block">Sedang Libur</span>
                                <span class="text-[10px] text-slate-500">Off 1 Minggu</span>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            {{-- Ubah Kata Sandi --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100 dark:border-slate-700">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase mb-1.5">Kata Sandi Baru (Opsional)</label>
                    <input type="password" name="password" placeholder="Kosongkan jika tidak mengubah sandi"
                        class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase mb-1.5">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" name="password_confirmation" placeholder="Ulangi kata sandi baru"
                        class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm">
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit"
                    class="px-6 py-3 rounded-2xl bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-700 hover:to-cyan-700 text-white font-bold text-xs sm:text-sm shadow-md cursor-pointer">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i> Simpan Perubahan Profil
                </button>
            </div>
        </form>
    </div>
</div>
@push('scripts')
<script>
    function toggleProfileSchedule() {
        const type = document.querySelector('input[name="schedule_type"]:checked')?.value || 'normal';
        const box = document.getElementById('profile_roster_box');
        if (box) box.classList.toggle('hidden', type !== 'roster');
    }
    toggleProfileSchedule();
</script>
@endpush
@endsection
