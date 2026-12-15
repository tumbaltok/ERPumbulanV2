@extends('layouts.app')
@section('title', 'Profil & Tanda Tangan Karyawan')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700/80 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100 dark:border-slate-700/80 bg-gradient-to-r from-slate-50 via-sky-50/30 to-slate-50 dark:from-slate-800 dark:to-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-600 to-cyan-600 text-white flex items-center justify-center text-xl shadow-md">
                    <i class="fa-solid fa-user-gear"></i>
                </div>
                <div>
                    <h2 class="text-lg sm:text-xl font-black text-slate-800 dark:text-slate-100">Profil Kepegawaian & Tanda Tangan</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Kelola jabatan, lokasi kerja, atasan penandatangan, serta gambar tanda tangan untuk formulir cetak.</p>
                </div>
            </div>
            <div class="px-3.5 py-2 rounded-2xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800 text-xs font-bold text-sky-700 dark:text-sky-300">
                Total Sisa Cuti: {{ $user->total_sisa_cuti }} Hari
            </div>
        </div>

        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200/80 dark:border-slate-700/80 text-center">
                <div>
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Sisa Cuti Tahun Lalu</span>
                    <span class="text-lg font-black text-slate-800 dark:text-slate-100">{{ $user->sisa_cuti_tahun_lalu }} Hari</span>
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
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase mb-1.5">Bagian / Job Title</label>
                    <input type="text" name="job_title" value="{{ old('job_title', $user->job_title) }}" required
                        class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm">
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

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase mb-1.5">Atasan Langsung (Menyetujui)</label>
                    <select name="atasan_langsung_id" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm">
                        <option value="">-- Pilih Atasan Langsung --</option>
                        @foreach($daftarAtasan as $atasan)
                            <option value="{{ $atasan->id }}" {{ (string) old('atasan_langsung_id', $user->atasan_langsung_id) === (string) $atasan->id ? 'selected' : '' }}>
                                {{ $atasan->name }} ({{ $atasan->job_title }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase mb-1.5">Manager / Pimpinan (Mengetahui)</label>
                    <select name="atasan_dua_id" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm">
                        <option value="">-- Pilih Manager --</option>
                        @foreach($daftarAtasan as $atasan)
                            <option value="{{ $atasan->id }}" {{ (string) old('atasan_dua_id', $user->atasan_dua_id) === (string) $atasan->id ? 'selected' : '' }}>
                                {{ $atasan->name }} ({{ $atasan->job_title }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Tanda Tangan --}}
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 space-y-3">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 uppercase">Gambar Tanda Tangan Pemohon (Opsional)</label>
                @if($user->signature && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->signature))
                    <div class="p-3 bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 inline-block">
                        <img src="{{ asset('storage/' . $user->signature) }}" alt="Tanda Tangan" class="h-16 object-contain">
                    </div>
                @endif
                <input type="file" name="signature" accept=".png,.jpg,.jpeg"
                    class="block w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-sky-600 file:text-white hover:file:bg-sky-700 cursor-pointer">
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
@endsection
