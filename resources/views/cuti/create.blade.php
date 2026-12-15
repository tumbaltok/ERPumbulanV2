@extends('layouts.app')
@section('title', 'Form Pengajuan Cuti / Ijin')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                <a href="{{ route('dashboard') }}" class="hover:text-sky-600 flex items-center gap-1.5">
                    <i class="fa-solid fa-house text-[11px]"></i>
                    <span>Dashboard</span>
                </a>
                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                <span class="text-sky-600 dark:text-sky-400 font-bold">Form Pengajuan Cuti</span>
            </nav>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-gradient-to-r from-sky-600 to-cyan-600 flex items-center justify-center text-white shadow-md shrink-0">
                    <i class="fa-solid fa-calendar-plus text-base"></i>
                </div>
                <div>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tight">
                        Pengajuan Cuti & Ijin Kerja
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                        Langkah 1–3: Lengkapi formulir pengajuan awal, lalu cetak untuk tanda tangan atasan.
                    </p>
                </div>
            </div>
        </div>

        <a href="{{ route('cuti.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:border-sky-300 text-slate-700 dark:text-slate-200 text-xs font-bold shadow-xs">
            <i class="fa-solid fa-clock-rotate-left text-sky-500"></i>
            <span>Daftar Pengajuan</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Form Column --}}
        <div class="lg:col-span-8">
            <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/90 dark:border-slate-700/70 shadow-xl shadow-slate-200/40 dark:shadow-slate-950/40 overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-700/80 bg-gradient-to-r from-slate-50/80 via-white to-sky-50/30 dark:from-slate-800 dark:to-slate-800 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-sky-100 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400 flex items-center justify-center">
                            <i class="fa-solid fa-file-pen text-sm"></i>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Formulir Permohonan Cuti / Ijin</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Durasi hari kerja dihitung otomatis dari rentang tanggal</p>
                        </div>
                    </div>
                </div>

                <form id="formCuti" action="{{ route('cuti.store') }}" method="POST" class="p-6 sm:p-8 space-y-6">
                    @csrf

                    {{-- Seksi 1: Jenis & Sub Cuti --}}
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            <span class="w-6 h-6 rounded-full bg-sky-600 text-white flex items-center justify-center text-xs font-black">1</span>
                            <span>Kategori & Detail Jenis Cuti / Ijin</span>
                        </div>

                        <div>
                            <label for="jenis_cuti_id" class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">
                                Jenis Cuti / Ijin <span class="text-rose-500">*</span>
                            </label>
                            <select name="jenis_cuti_id" id="jenis_cuti_id" required
                                    class="w-full px-4 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-slate-800 dark:text-slate-100 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500">
                                <option value="" disabled {{ old('jenis_cuti_id') ? '' : 'selected' }}>-- Pilih Jenis Cuti / Ijin --</option>
                                @foreach($jenisCutis as $jenis)
                                    <option value="{{ $jenis->id }}"
                                            data-kode="{{ $jenis->kode_cuti }}"
                                            data-nama="{{ $jenis->name_cuti }}"
                                            data-potong="{{ $jenis->memotong_saldo ? '1' : '0' }}"
                                            {{ (string) old('jenis_cuti_id') === (string) $jenis->id ? 'selected' : '' }}>
                                        {{ $jenis->name_cuti }}
                                    </option>
                                @endforeach
                            </select>
                            <div id="info-badge-jenis" class="mt-2.5 hidden flex-wrap items-center gap-2">
                                <span id="badge-potong-saldo" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold border"></span>
                            </div>
                        </div>

                        <div id="wrapper_sub_cuti" class="hidden p-4 rounded-2xl bg-sky-50/60 dark:bg-slate-900/60 border border-sky-200/70 dark:border-slate-700 space-y-2">
                            <label for="sub_cuti_id" class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200">
                                Sub-Kategori / Keterangan Khusus
                            </label>
                            <select name="sub_cuti_id" id="sub_cuti_id"
                                    class="w-full px-4 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500">
                                <option value="">-- Pilih Sub-Kategori (Opsional) --</option>
                            </select>
                            <p id="sub-cuti-note" class="text-[11px] text-slate-500 dark:text-slate-400 hidden"></p>
                        </div>

                        <div id="wrapper_tunjangan_cuti" class="hidden p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700">
                            <span class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-2">Tunjangan Cuti (Untuk Formulir Cetak)</span>
                            <div class="flex items-center gap-6 text-xs font-semibold">
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input type="radio" name="tunjangan_cuti" value="1" {{ old('tunjangan_cuti') === '1' ? 'checked' : '' }} class="text-sky-600">
                                    <span>Ya</span>
                                </label>
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input type="radio" name="tunjangan_cuti" value="0" {{ old('tunjangan_cuti', '0') === '0' ? 'checked' : '' }} class="text-sky-600">
                                    <span>Tidak</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    {{-- Seksi 2: Tanggal & Total Hari --}}
                    <div class="space-y-4 pt-4 border-t border-slate-100 dark:border-slate-700/80">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <div class="flex items-center gap-2 text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                <span class="w-6 h-6 rounded-full bg-sky-600 text-white flex items-center justify-center text-xs font-black">2</span>
                                <span>Tanggal Mulai, Selesai & Hitung Hari Otomatis</span>
                            </div>
                            <div class="flex items-center gap-1.5 text-[11px]">
                                <button type="button" onclick="applyPresetDays(1)" class="px-2.5 py-1 rounded-xl bg-slate-100 hover:bg-sky-50 text-slate-700 hover:text-sky-700 font-bold border border-slate-200 cursor-pointer">1 Hari</button>
                                <button type="button" onclick="applyPresetDays(2)" class="px-2.5 py-1 rounded-xl bg-slate-100 hover:bg-sky-50 text-slate-700 hover:text-sky-700 font-bold border border-slate-200 cursor-pointer">2 Hari</button>
                                <button type="button" onclick="applyPresetDays(3)" class="px-2.5 py-1 rounded-xl bg-slate-100 hover:bg-sky-50 text-slate-700 hover:text-sky-700 font-bold border border-slate-200 cursor-pointer">3 Hari</button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="tanggal_mulai" class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">
                                    Tanggal Mulai <span class="text-rose-500">*</span>
                                </label>
                                <input type="date" name="tanggal_mulai" id="tanggal_mulai" value="{{ old('tanggal_mulai') }}" required
                                       class="w-full px-4 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-sm font-medium">
                            </div>
                            <div>
                                <label for="tanggal_selesai" class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">
                                    Tanggal Selesai <span class="text-rose-500">*</span>
                                </label>
                                <input type="date" name="tanggal_selesai" id="tanggal_selesai" value="{{ old('tanggal_selesai') }}" required
                                       class="w-full px-4 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-sm font-medium">
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-gradient-to-r from-sky-50/80 via-cyan-50/40 to-slate-50 dark:from-slate-900 dark:to-slate-800 border border-sky-200/80 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-sky-100 dark:bg-sky-500/15 text-sky-600 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-calculator text-base"></i>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Total Hari Cuti (Otomatis):</span>
                                        <span id="badge-total-hari" class="px-3 py-0.5 rounded-full text-xs font-black bg-sky-600 text-white">0 Hari</span>
                                    </div>
                                    <p id="calc-keterangan" class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                        Akhir pekan (Sabtu & Minggu) otomatis tidak dihitung untuk cuti reguler.
                                    </p>
                                </div>
                            </div>
                            <input type="hidden" id="total_hari_preview" value="0">
                        </div>

                        <div id="alert-saldo-kurang" class="hidden p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold"></div>
                    </div>

                    {{-- Seksi 3: Keperluan / Alasan & Atasan Penyetuju --}}
                    <div class="space-y-4 pt-4 border-t border-slate-100 dark:border-slate-700/80">
                        <div class="flex items-center gap-2 text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            <span class="w-6 h-6 rounded-full bg-sky-600 text-white flex items-center justify-center text-xs font-black">3</span>
                            <span>Keperluan / Alasan & Penandatangan Formulir</span>
                        </div>

                        <div>
                            <label for="alasan_cuti" class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">
                                Keperluan / Alasan Cuti <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="alasan_cuti" id="alasan_cuti" rows="3" required maxlength="1000"
                                      class="w-full px-4 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-sm"
                                      placeholder="Tuliskan keperluan cuti/ijin secara jelas untuk dicantumkan di formulir...">{{ old('alasan_cuti') }}</textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="approver_level_1_id" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">Atasan Langsung (Kolom Menyetujui)</label>
                                <select name="approver_level_1_id" id="approver_level_1_id"
                                        class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs sm:text-sm">
                                    <option value="">-- Default Profil / Atasan Langsung --</option>
                                    @foreach($daftarAtasan as $atasan)
                                        <option value="{{ $atasan->id }}" {{ (string) old('approver_level_1_id', $user->atasan_langsung_id) === (string) $atasan->id ? 'selected' : '' }}>
                                            {{ $atasan->name }} ({{ $atasan->job_title }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="approver_level_2_id" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">Manager / Pimpinan (Kolom Mengetahui)</label>
                                <select name="approver_level_2_id" id="approver_level_2_id"
                                        class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs sm:text-sm">
                                    <option value="">-- Default Profil / Manager --</option>
                                    @foreach($daftarAtasan as $atasan)
                                        <option value="{{ $atasan->id }}" {{ (string) old('approver_level_2_id', $user->atasan_dua_id) === (string) $atasan->id ? 'selected' : '' }}>
                                            {{ $atasan->name }} ({{ $atasan->job_title }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="pt-5 border-t border-slate-100 dark:border-slate-700/80 flex flex-col sm:flex-row items-center justify-between gap-3">
                        <a href="{{ route('cuti.index') }}" class="w-full sm:w-auto px-5 py-3 rounded-2xl border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 text-center">
                            Batal
                        </a>
                        <div class="flex flex-col sm:flex-row items-center gap-2.5 w-full sm:w-auto">
                            <button type="submit" name="submit_action" value="draft"
                                    class="w-full sm:w-auto px-5 py-3 rounded-2xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-100 text-xs font-bold cursor-pointer">
                                <i class="fa-regular fa-floppy-disk mr-1"></i> Simpan sebagai Draft
                            </button>
                            <button type="submit" name="submit_action" value="menunggu_upload_ttd"
                                    class="w-full sm:w-auto px-6 py-3 rounded-2xl bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-700 hover:to-cyan-700 text-white text-xs sm:text-sm font-extrabold shadow-md cursor-pointer">
                                <i class="fa-solid fa-paper-plane mr-1.5"></i> Simpan & Lanjut Cetak Form
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Sidebar Info Saldo --}}
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/90 dark:border-slate-700/70 p-6 shadow-xl shadow-slate-200/40 dark:shadow-slate-950/40">
                <div class="flex items-center justify-between mb-4">
                    <span class="text-[10px] font-black uppercase tracking-widest text-sky-700 bg-sky-50 px-2.5 py-1 rounded-full border border-sky-200">
                        SALDO CUTI {{ date('Y') }}
                    </span>
                    <span class="text-xs text-slate-500 font-semibold">Data SDM</span>
                </div>

                <div class="flex items-baseline justify-between">
                    <div>
                        <span class="text-4xl font-black text-slate-800 dark:text-slate-100">{{ $user->total_sisa_cuti }}</span>
                        <span class="text-sm font-bold text-slate-500 ml-1">Hari Total</span>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-gradient-to-r from-sky-600 to-cyan-600 text-white flex items-center justify-center shadow-md">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-3 gap-2 text-center pt-4 border-t border-slate-100 dark:border-slate-700">
                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700">
                        <span class="text-[10px] text-slate-400 font-bold block uppercase">Thn Lalu</span>
                        <span class="text-xs font-black text-slate-800 dark:text-slate-100">{{ $user->sisa_cuti_tahun_lalu }} H</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700">
                        <span class="text-[10px] text-slate-400 font-bold block uppercase">Thn Kini</span>
                        <span class="text-xs font-black text-sky-600">{{ $user->sisa_cuti_tahun_berjalan }} H</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700">
                        <span class="text-[10px] text-slate-400 font-bold block uppercase">Antrean</span>
                        <span class="text-xs font-black text-amber-600">{{ $pendingPotongSaldo }} H</span>
                    </div>
                </div>
            </div>

            <div class="bg-gradient-to-br from-slate-50 to-sky-50/50 dark:from-slate-800 dark:to-slate-900 rounded-3xl border border-sky-200/80 dark:border-slate-700 p-6 space-y-3">
                <h4 class="text-xs font-black text-slate-800 dark:text-slate-100 uppercase tracking-wider flex items-center gap-2">
                    <i class="fa-solid fa-circle-info text-sky-600"></i>
                    <span>Panduan Alur Pengajuan</span>
                </h4>
                <ul class="space-y-2 text-[11px] text-slate-600 dark:text-slate-400 leading-relaxed">
                    <li><strong>1. Simpan Pengajuan:</strong> Data tersimpan dengan status <em>Menunggu Upload TTD Atasan</em>.</li>
                    <li><strong>2. Cetak Form:</strong> Klik tombol Cetak Form untuk mencetak dokumen pengajuan.</li>
                    <li><strong>3. TTD Atasan:</strong> Minta tanda tangan persetujuan atasan secara fisik di formulir.</li>
                    <li><strong>4. Upload Scan & Ajukan ke HRD:</strong> Unggah hasil scan (PDF/JPG/PNG) lalu kirim ke HRD.</li>
                    <li><strong>5. Verifikasi HRD:</strong> Setelah disetujui HRD, sisa cuti berkurang otomatis.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const jenisCutisData = @json($jenisCutis);
    const totalSisaEfektif = {{ max(0, $user->total_sisa_cuti - $pendingPotongSaldo) }};
    const oldSubCutiId = "{{ old('sub_cuti_id') }}";

    const jenisSelect = document.getElementById('jenis_cuti_id');
    const wrapperSub = document.getElementById('wrapper_sub_cuti');
    const subSelect = document.getElementById('sub_cuti_id');
    const subNote = document.getElementById('sub-cuti-note');
    const wrapperTunjangan = document.getElementById('wrapper_tunjangan_cuti');
    const infoBadgeJenis = document.getElementById('info-badge-jenis');
    const badgePotongSaldo = document.getElementById('badge-potong-saldo');
    const tglMulai = document.getElementById('tanggal_mulai');
    const tglSelesai = document.getElementById('tanggal_selesai');
    const badgeTotalHari = document.getElementById('badge-total-hari');
    const calcKeterangan = document.getElementById('calc-keterangan');
    const alertSaldoKurang = document.getElementById('alert-saldo-kurang');

    function getSelectedJenis() {
        const id = parseInt(jenisSelect.value || '0', 10);
        return jenisCutisData.find(j => Number(j.id) === id) || null;
    }

    function getSelectedSub() {
        const jenis = getSelectedJenis();
        if (!jenis || !Array.isArray(jenis.sub_cutis)) return null;
        const subId = parseInt(subSelect.value || '0', 10);
        return jenis.sub_cutis.find(s => Number(s.id) === subId) || null;
    }

    function isDeductingQuota() {
        const jenis = getSelectedJenis();
        const sub = getSelectedSub();
        if (sub && sub.memotong_saldo !== null && sub.memotong_saldo !== undefined) {
            return Boolean(sub.memotong_saldo);
        }
        return Boolean(jenis && jenis.memotong_saldo);
    }

    function onJenisChange() {
        const jenis = getSelectedJenis();
        subSelect.innerHTML = '<option value="">-- Pilih Sub-Kategori (Opsional) --</option>';

        if (!jenis) {
            wrapperSub.classList.add('hidden');
            wrapperTunjangan.classList.add('hidden');
            infoBadgeJenis.classList.add('hidden');
            return;
        }

        if (jenis.kode_cuti === 'CT') {
            wrapperTunjangan.classList.remove('hidden');
        } else {
            wrapperTunjangan.classList.add('hidden');
        }

        const subs = Array.isArray(jenis.sub_cutis) ? jenis.sub_cutis : [];
        if (subs.length > 0) {
            subs.forEach(s => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = s.nama_sub_cuti + (s.durasi_default ? ` (Maks ${s.durasi_default} Hari)` : '');
                if (String(s.id) === String(oldSubCutiId)) {
                    opt.selected = true;
                }
                subSelect.appendChild(opt);
            });
            wrapperSub.classList.remove('hidden');
        } else {
            wrapperSub.classList.add('hidden');
        }

        updateQuotaBadge();
        calculateDays();
    }

    function updateQuotaBadge() {
        const jenis = getSelectedJenis();
        const sub = getSelectedSub();
        if (!jenis) return;

        infoBadgeJenis.classList.remove('hidden');
        infoBadgeJenis.classList.add('flex');

        if (isDeductingQuota()) {
            badgePotongSaldo.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200';
            badgePotongSaldo.innerHTML = '<i class="fa-solid fa-wallet"></i> Memotong Kuota Cuti Tahunan';
        } else {
            badgePotongSaldo.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
            badgePotongSaldo.innerHTML = '<i class="fa-solid fa-circle-check"></i> Tidak Memotong Kuota Tahunan';
        }

        if (sub && sub.keterangan_opsional) {
            subNote.textContent = sub.keterangan_opsional;
            subNote.classList.remove('hidden');
        } else {
            subNote.classList.add('hidden');
        }
    }

    function calculateDays() {
        if (!tglMulai.value || !tglSelesai.value) {
            badgeTotalHari.textContent = '0 Hari';
            alertSaldoKurang.classList.add('hidden');
            return;
        }

        const start = new Date(tglMulai.value + 'T00:00:00');
        const end = new Date(tglSelesai.value + 'T00:00:00');
        if (end < start) {
            badgeTotalHari.textContent = '0 Hari';
            return;
        }

        const jenis = getSelectedJenis();
        const isCalendarDays = jenis && jenis.kode_cuti === 'CM';

        let count = 0;
        const cursor = new Date(start);
        while (cursor <= end) {
            const day = cursor.getDay();
            if (isCalendarDays || (day !== 0 && day !== 6)) {
                count++;
            }
            cursor.setDate(cursor.getDate() + 1);
        }

        badgeTotalHari.textContent = `${count} Hari`;
        calcKeterangan.textContent = isCalendarDays
            ? 'Cuti Melahirkan dihitung berdasarkan hari kalender penuh.'
            : 'Akhir pekan (Sabtu & Minggu) otomatis tidak dihitung dalam durasi cuti.';

        if (isDeductingQuota() && count > totalSisaEfektif) {
            alertSaldoKurang.textContent = `Perhatian: Durasi (${count} hari) melebihi sisa kuota efektif Anda (${totalSisaEfektif} hari).`;
            alertSaldoKurang.classList.remove('hidden');
        } else {
            alertSaldoKurang.classList.add('hidden');
        }
    }

    function applyPresetDays(workDays) {
        const baseVal = tglMulai.value || new Date().toISOString().slice(0, 10);
        tglMulai.value = baseVal;
        const cursor = new Date(baseVal + 'T00:00:00');
        let counted = 0;
        while (counted < workDays) {
            const day = cursor.getDay();
            if (day !== 0 && day !== 6) {
                counted++;
                if (counted === workDays) break;
            }
            cursor.setDate(cursor.getDate() + 1);
        }
        const yyyy = cursor.getFullYear();
        const mm = String(cursor.getMonth() + 1).padStart(2, '0');
        const dd = String(cursor.getDate()).padStart(2, '0');
        tglSelesai.value = `${yyyy}-${mm}-${dd}`;
        calculateDays();
    }

    jenisSelect.addEventListener('change', onJenisChange);
    subSelect.addEventListener('change', () => { updateQuotaBadge(); calculateDays(); });
    tglMulai.addEventListener('change', calculateDays);
    tglSelesai.addEventListener('change', calculateDays);

    if (jenisSelect.value) {
        onJenisChange();
    }
    calculateDays();
</script>
@endpush
