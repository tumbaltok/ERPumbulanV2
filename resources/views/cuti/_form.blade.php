@php
    $isEdit = isset($pengajuan) && $pengajuan !== null;
    $isRejectedRevision = $isEdit && $pengajuan->status === \App\Models\PengajuanCuti::STATUS_REJECTED;
    $selectedJenisId = old('jenis_cuti_id', $isEdit ? $pengajuan->jenis_cuti_id : null);
    $selectedSubId = old('sub_cuti_id', $isEdit ? $pengajuan->sub_cuti_id : null);
    $selectedMulai = old('tanggal_mulai', $isEdit ? optional($pengajuan->tanggal_mulai)->format('Y-m-d') : null);
    $selectedSelesai = old('tanggal_selesai', $isEdit ? optional($pengajuan->tanggal_selesai)->format('Y-m-d') : null);
    $selectedAlasan = old('alasan_cuti', $isEdit ? $pengajuan->alasan_cuti : null);
    $selectedNoTelp = old('no_telp', $isEdit ? $pengajuan->no_telp : null);

    $jenisJson = $jenisCutis->map(function ($j) {
        return [
            'id' => $j->id,
            'kode' => $j->kode_cuti,
            'nama' => $j->name_cuti,
            'memotong_saldo' => (bool) $j->memotong_saldo,
            'sub_cutis' => $j->subCutis->map(fn ($s) => [
                'id' => $s->id,
                'nama' => $s->nama_sub_cuti,
                'durasi_default' => $s->durasi_default,
                'memotong_saldo' => $s->memotong_saldo ?? $j->memotong_saldo,
                'is_haid' => $s->isHaid(),
            ])->values(),
        ];
    })->values();

    $sisaEfektifSaatIni = max(0, $user->total_sisa_cuti - $pendingPotongSaldo);
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    {{-- Kolom Form --}}
    <div class="lg:col-span-8">
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/90 dark:border-slate-700/70 shadow-xl shadow-slate-200/40 dark:shadow-slate-950/40 overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-700/80 bg-gradient-to-r from-slate-50/80 via-white to-sky-50/30 dark:from-slate-800 dark:to-slate-800 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-sky-100 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400 flex items-center justify-center">
                        <i class="fa-solid fa-file-pen text-sm"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">
                            {{ $isEdit ? 'Ubah Formulir Permohonan ' . $pengajuan->nomor_pengajuan : 'Formulir Permohonan Cuti / Ijin' }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Durasi hari kerja dihitung otomatis sesuai jadwal {{ $user->isRoster() ? 'Roster' : 'Reguler' }} & kalender libur nasional
                        </p>
                    </div>
                </div>
            </div>

            <form id="formCuti" action="{{ $actionUrl }}" method="POST"
                  data-pin-confirm="true"
                  data-pin-title="{{ $isEdit ? 'Konfirmasi Perubahan Pengajuan Cuti' : 'Konfirmasi Pengajuan Cuti Baru' }}"
                  data-pin-subtitle="Masukkan 6 digit PIN keamanan akun Anda untuk menyimpan pengajuan cuti/ijin ini."
                  class="p-6 sm:p-8 space-y-6">
                @csrf
                @if($isEdit)
                    @method('PUT')
                @endif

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
                            <option value="" disabled {{ $selectedJenisId ? '' : 'selected' }}>-- Pilih Jenis Cuti / Ijin --</option>
                            @foreach($jenisCutis as $jenis)
                                <option value="{{ $jenis->id }}"
                                        data-kode="{{ $jenis->kode_cuti }}"
                                        {{ (string) $selectedJenisId === (string) $jenis->id ? 'selected' : '' }}>
                                    {{ $jenis->name_cuti }}
                                </option>
                            @endforeach
                        </select>
                        <div id="badgePotongSaldo" class="hidden mt-2 text-xs font-semibold"></div>
                    </div>

                    {{-- Sub Cuti (Hanya tampil untuk Ijin Meninggalkan Pekerjaan & Cuti Melahirkan) --}}
                    <div id="container_sub_cuti" class="hidden space-y-3 p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200/80 dark:border-slate-700">
                        <label for="sub_cuti_id" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                            Sub-Kategori <span class="text-rose-500">*</span>
                        </label>
                        <select name="sub_cuti_id" id="sub_cuti_id"
                                class="w-full px-4 py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                            <option value="">-- Pilih Sub-Kategori --</option>
                        </select>
                        <p id="subCutiHint" class="text-[11px] text-slate-500 dark:text-slate-400"></p>
                    </div>
                </div>

                {{-- Seksi 2: Tanggal & Hitung Otomatis --}}
                <div class="space-y-4 pt-2 border-t border-slate-100 dark:border-slate-700/80">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            <span class="w-6 h-6 rounded-full bg-sky-600 text-white flex items-center justify-center text-xs font-black">2</span>
                            <span>Tanggal Mulai, Selesai & Hitung Hari Kerja</span>
                        </div>
                        <div class="flex items-center gap-1.5 text-[11px]">
                            <span class="text-slate-400 font-semibold mr-1">Cepat:</span>
                            <button type="button" onclick="applyQuickDuration(1)" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-sky-50 dark:bg-slate-700 dark:hover:bg-sky-900/50 font-bold text-slate-600 dark:text-slate-200 border border-slate-200 dark:border-slate-600 cursor-pointer">1 Hari</button>
                            <button type="button" onclick="applyQuickDuration(2)" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-sky-50 dark:bg-slate-700 dark:hover:bg-sky-900/50 font-bold text-slate-600 dark:text-slate-200 border border-slate-200 dark:border-slate-600 cursor-pointer">2 Hari</button>
                            <button type="button" onclick="applyQuickDuration(3)" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-sky-50 dark:bg-slate-700 dark:hover:bg-sky-900/50 font-bold text-slate-600 dark:text-slate-200 border border-slate-200 dark:border-slate-600 cursor-pointer">3 Hari</button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="tanggal_mulai" class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">
                                Tanggal Mulai <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" name="tanggal_mulai" id="tanggal_mulai" value="{{ $selectedMulai }}" required
                                   class="w-full px-4 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-slate-800 dark:text-slate-100 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500">
                        </div>

                        <div>
                            <label for="tanggal_selesai" class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">
                                Tanggal Selesai <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" name="tanggal_selesai" id="tanggal_selesai" value="{{ $selectedSelesai }}" required
                                   class="w-full px-4 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-slate-800 dark:text-slate-100 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500">
                        </div>
                    </div>

                    <div id="boxTotalHari" class="p-4 rounded-2xl bg-sky-50/70 dark:bg-sky-950/30 border border-sky-200/80 dark:border-sky-800/70 space-y-2">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-white dark:bg-slate-800 border border-sky-200 dark:border-sky-800 flex items-center justify-center text-sky-600 dark:text-sky-400">
                                    <i class="fa-solid fa-calculator"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100">
                                        Total Hari Cuti (Otomatis):
                                        <span id="displayTotalHari" class="ml-1 px-2.5 py-0.5 rounded-full bg-sky-600 text-white font-black">0 Hari</span>
                                    </p>
                                    <p id="scheduleCalculationHint" class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                        @if($user->isRoster())
                                            Jadwal Anda: <strong>Roster</strong> — minggu off roster otomatis tidak dihitung.
                                        @else
                                            Jadwal Anda: <strong>Reguler</strong> — Sabtu, Minggu & Hari Libur Nasional otomatis tidak dihitung.
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div id="skippedHolidayNote" class="hidden text-[11px] font-semibold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/70 px-3 py-2 rounded-xl"></div>
                    </div>
                </div>

                {{-- Seksi 3: Keperluan / Alasan --}}
                <div class="space-y-4 pt-2 border-t border-slate-100 dark:border-slate-700/80">
                    <div class="flex items-center gap-2 text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        <span class="w-6 h-6 rounded-full bg-sky-600 text-white flex items-center justify-center text-xs font-black">3</span>
                        <span>Keperluan / Alasan Cuti</span>
                    </div>

                    <div>
                        <label for="alasan_cuti" class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">
                            Keperluan / Alasan Lengkap <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="alasan_cuti" id="alasan_cuti" rows="3" required
                                  class="w-full px-4 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-slate-800 dark:text-slate-100 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
                                  placeholder="Tuliskan keperluan cuti / ijin secara jelas untuk dicantumkan pada formulir cetak...">{{ $selectedAlasan }}</textarea>
                    </div>

                    <div>
                        <label for="no_telp" class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">
                            Nomor Telepon / HP yang Bisa Dihubungi <span class="text-rose-500">*</span>
                        </label>
                        <input type="tel"
                               name="no_telp"
                               id="no_telp"
                               value="{{ $selectedNoTelp }}"
                               required
                               minlength="8"
                               maxlength="25"
                               placeholder="Contoh: 081234567890"
                               class="w-full px-4 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-slate-800 dark:text-slate-100 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500">
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                            Nomor ini akan dicantumkan pada formulir cetak cuti agar dapat dihubungi selama masa cuti/ijin.
                        </p>
                    </div>
                </div>

                {{-- Submit --}}
                <div class="pt-4 border-t border-slate-100 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <a href="{{ $isEdit ? route('cuti.show', $pengajuan) : route('cuti.index') }}"
                       class="px-5 py-3 rounded-2xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 text-center">
                        Batal
                    </a>
                    <button type="submit"
                            class="px-6 py-3.5 rounded-2xl {{ $isRejectedRevision ? 'bg-gradient-to-r from-amber-600 to-orange-600 hover:from-amber-700 hover:to-orange-700 shadow-amber-600/20' : 'bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-700 hover:to-cyan-700 shadow-sky-600/20' }} text-white font-extrabold text-xs sm:text-sm shadow-lg flex items-center justify-center gap-2 cursor-pointer active:scale-[0.99] transition-all">
                        <i class="fa-solid {{ $isEdit ? 'fa-floppy-disk' : 'fa-print' }}"></i>
                        <span>{{ $isRejectedRevision ? 'Simpan Revisi Formulir' : ($isEdit ? 'Simpan Perubahan Pengajuan' : 'Simpan & Lanjutkan Cetak Form') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Kolom Info Saldo & Panduan --}}
    <div class="lg:col-span-4 space-y-5">
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/90 dark:border-slate-700/70 p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Informasi Kuota Cuti Anda</h3>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $workingStatus['badge_class'] ?? '' }}">
                    {{ $workingStatus['status_code'] ?? 'OFF' }}
                </span>
            </div>

            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700">
                    <span class="text-[10px] font-bold text-slate-400 uppercase block">THN LALU</span>
                    <span class="text-base font-black text-slate-800 dark:text-slate-100">{{ $user->sisa_cuti_tahun_lalu }} H</span>
                </div>
                <div class="p-3 rounded-2xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200/70 dark:border-sky-800">
                    <span class="text-[10px] font-bold text-sky-600 uppercase block">THN {{ $user->cuti_quota_year ?? now()->year }}</span>
                    <span class="text-base font-black text-sky-700 dark:text-sky-300">{{ $user->sisa_cuti_tahun_berjalan }} H</span>
                </div>
                <div class="p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200/70 dark:border-amber-800">
                    <span class="text-[10px] font-bold text-amber-600 uppercase block">ANTREAN</span>
                    <span class="text-base font-black text-amber-700 dark:text-amber-300">{{ $pendingPotongSaldo }} H</span>
                </div>
            </div>

            <div class="p-3.5 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800 flex items-center justify-between text-xs">
                <span class="font-bold text-emerald-800 dark:text-emerald-200">Sisa Efektif Tersedia</span>
                <span class="text-base font-black text-emerald-700 dark:text-emerald-300">{{ $sisaEfektifSaatIni }} Hari</span>
            </div>

            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                <i class="fa-solid fa-hourglass-half text-sky-500 mr-1"></i>
                Sisa cuti tahun kemarin berlaku s.d. akhir bulan <strong>{{ $carryOverMaxMonthName }}</strong> dan akan hangus setelah melewatinya (dipotong lebih dahulu untuk pengajuan dalam periode berlaku).
            </p>

            <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200/70 dark:border-slate-700 text-[11px] text-slate-600 dark:text-slate-300 space-y-1">
                <p class="font-bold text-slate-700 dark:text-slate-200">Jadwal Kerja: {{ $user->schedule_label }}</p>
                <p>Shift Hari Ini: {{ $todaySchedule['shift_name'] ?? '-' }}</p>
            </div>
        </div>

        <div class="bg-sky-50/80 dark:bg-slate-800 rounded-3xl border border-sky-200/80 dark:border-slate-700 p-6 space-y-3">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-sky-700 dark:text-sky-400 flex items-center gap-1.5">
                <i class="fa-solid fa-circle-info"></i> Panduan Alur Pengajuan
            </h3>
            <ol class="space-y-2 text-xs text-slate-600 dark:text-slate-300 list-decimal list-inside leading-relaxed">
                <li><strong>Simpan Pengajuan:</strong> Data tersimpan dengan status <em>Menunggu Upload TTD Atasan</em>.</li>
                <li><strong>Cetak Form:</strong> Klik tombol Cetak Form untuk mencetak formulir PDF atau via browser.</li>
                <li><strong>TTD Atasan:</strong> Mintakan tanda tangan fisik approval atasan di formulir tersebut.</li>
                <li><strong>Upload Scan & Ajukan ke HRD:</strong> Unggah foto/scan form bertanda tangan (PDF/JPG/PNG) untuk dikirim ke HRD.</li>
                <li><strong>Verifikasi HRD:</strong> HRD memverifikasi scan TTD dan menyetujui pengajuan sehingga kuota cuti terpotong aman.</li>
            </ol>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const jenisData = @json($jenisJson);
    const holidaysMap = @json($holidays);
    const rosterOffDates = new Set(@json($rosterOffDates));
    const userScheduleType = @json($user->schedule_type ?? 'normal');
    const oldSubCutiId = @json((string) ($selectedSubId ?? ''));
    const haidMonthlyUsage = @json($haidMonthlyUsage ?? []);
    const haidMonthlyQuota = @json((int) ($haidMonthlyQuota ?? 2));

    const jenisSelect = document.getElementById('jenis_cuti_id');
    const subContainer = document.getElementById('container_sub_cuti');
    const subSelect = document.getElementById('sub_cuti_id');
    const subHint = document.getElementById('subCutiHint');
    const badgePotongSaldo = document.getElementById('badgePotongSaldo');
    const tglMulaiInput = document.getElementById('tanggal_mulai');
    const tglSelesaiInput = document.getElementById('tanggal_selesai');
    const displayTotalHari = document.getElementById('displayTotalHari');
    const skippedHolidayNote = document.getElementById('skippedHolidayNote');

    function getSelectedJenis() {
        const id = Number(jenisSelect.value);
        return jenisData.find(j => Number(j.id) === id) || null;
    }

    function updateSubCutiOptions() {
        const selected = getSelectedJenis();
        subSelect.innerHTML = '<option value="">-- Pilih Sub-Kategori --</option>';

        if (!selected) {
            subContainer.classList.add('hidden');
            subSelect.required = false;
            badgePotongSaldo.classList.add('hidden');
            recalcDays();
            return;
        }

        const isImpOrCm = ['IMP', 'CM'].includes(selected.kode);
        if (isImpOrCm && selected.sub_cutis && selected.sub_cutis.length > 0) {
            selected.sub_cutis.forEach(s => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = s.nama + (s.durasi_default ? ` (${s.durasi_default} hari)` : '');
                opt.dataset.durasi = s.durasi_default || '';
                opt.dataset.memotong = s.memotong_saldo ? '1' : '0';
                opt.dataset.haid = s.is_haid ? '1' : '0';
                if (String(s.id) === String(oldSubCutiId)) {
                    opt.selected = true;
                }
                subSelect.appendChild(opt);
            });
            subContainer.classList.remove('hidden');
            subSelect.required = selected.kode === 'IMP';
            subHint.textContent = selected.kode === 'CM'
                ? 'Cuti Melahirkan dihitung berdasarkan hari kalender penuh (termasuk akhir pekan).'
                : 'Pilih jenis ijin sesuai keperluan Anda.';
        } else {
            subContainer.classList.add('hidden');
            subSelect.required = false;
        }

        updateSaldoBadge();
        recalcDays();
    }

    function getSelectedSubOption() {
        return subSelect.options[subSelect.selectedIndex] || null;
    }

    function isHaidSelected() {
        const opt = getSelectedSubOption();
        return Boolean(opt && opt.value && opt.dataset.haid === '1');
    }

    function updateHaidHint(workDays) {
        const selected = getSelectedJenis();
        if (!selected) return;

        if (!isHaidSelected()) {
            subHint.textContent = selected.kode === 'CM'
                ? 'Cuti Melahirkan dihitung berdasarkan hari kalender penuh (termasuk akhir pekan).'
                : 'Pilih jenis ijin sesuai keperluan Anda.';
            return;
        }

        const refVal = tglMulaiInput.value;
        const refDate = refVal ? new Date(refVal + 'T00:00:00') : new Date();
        const ymKey = `${refDate.getFullYear()}-${String(refDate.getMonth() + 1).padStart(2, '0')}`;
        const monthLabel = refDate.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
        const used = Number(haidMonthlyUsage[ymKey] || 0);
        const remaining = Math.max(0, haidMonthlyQuota - used);

        subHint.textContent = `Jatah Cuti Haid bulan ${monthLabel}: terpakai ${used} / ${haidMonthlyQuota} hari (sisa ${remaining} hari). Pengajuan tidak boleh lintas bulan.`;

        if (tglMulaiInput.value && tglSelesaiInput.value) {
            const start = new Date(tglMulaiInput.value + 'T00:00:00');
            const end = new Date(tglSelesaiInput.value + 'T00:00:00');
            if (start.getFullYear() !== end.getFullYear() || start.getMonth() !== end.getMonth()) {
                skippedHolidayNote.classList.remove('hidden');
                skippedHolidayNote.textContent = 'Perhatian: Cuti Haid tidak boleh melintasi pergantian bulan kalender.';
            } else if (workDays > remaining) {
                skippedHolidayNote.classList.remove('hidden');
                skippedHolidayNote.textContent = `Perhatian: Durasi (${workDays} hari) melebihi sisa jatah Cuti Haid bulan ${monthLabel} (${remaining} hari).`;
            }
        }
    }

    function updateSaldoBadge() {
        const selected = getSelectedJenis();
        if (!selected) return;

        let cutsQuota = selected.memotong_saldo;
        const selectedSubOpt = getSelectedSubOption();
        if (selectedSubOpt && selectedSubOpt.value && selectedSubOpt.dataset.memotong !== undefined) {
            cutsQuota = selectedSubOpt.dataset.memotong === '1';
        }

        badgePotongSaldo.classList.remove('hidden');
        if (cutsQuota) {
            badgePotongSaldo.innerHTML = '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-200"><i class="fa-solid fa-coins text-[11px]"></i> Memotong Kuota Cuti Tahunan saat disetujui HRD</span>';
        } else {
            badgePotongSaldo.innerHTML = '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200"><i class="fa-solid fa-shield-check text-[11px]"></i> Tidak Memotong Kuota Cuti Tahunan</span>';
        }
    }

    function isWorkingDay(dateObj) {
        const yyyy = dateObj.getFullYear();
        const mm = String(dateObj.getMonth() + 1).padStart(2, '0');
        const dd = String(dateObj.getDate()).padStart(2, '0');
        const dateStr = `${yyyy}-${mm}-${dd}`;

        if (userScheduleType === 'roster') {
            return { working: !rosterOffDates.has(dateStr), reason: rosterOffDates.has(dateStr) ? 'Minggu Off Roster' : null };
        }

        const day = dateObj.getDay();
        if (day === 0 || day === 6) {
            return { working: false, reason: 'Akhir Pekan' };
        }
        if (holidaysMap[dateStr]) {
            return { working: false, reason: holidaysMap[dateStr] };
        }
        return { working: true, reason: null };
    }

    function recalcDays() {
        const startVal = tglMulaiInput.value;
        const endVal = tglSelesaiInput.value;

        if (!startVal || !endVal) {
            displayTotalHari.textContent = '0 Hari';
            skippedHolidayNote.classList.add('hidden');
            return;
        }

        const start = new Date(startVal + 'T00:00:00');
        const end = new Date(endVal + 'T00:00:00');
        if (end < start) {
            displayTotalHari.textContent = '0 Hari';
            skippedHolidayNote.classList.remove('hidden');
            skippedHolidayNote.textContent = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
            return;
        }

        const selected = getSelectedJenis();
        if (selected && selected.kode === 'CM') {
            const diffDays = Math.round((end - start) / 86400000) + 1;
            displayTotalHari.textContent = `${diffDays} Hari`;
            skippedHolidayNote.classList.add('hidden');
            return;
        }

        let workDays = 0;
        const skippedHolidays = [];
        const cursor = new Date(start);

        while (cursor <= end) {
            const status = isWorkingDay(cursor);
            if (status.working) {
                workDays++;
            } else if (status.reason && status.reason !== 'Akhir Pekan') {
                const label = `${String(cursor.getDate()).padStart(2, '0')}/${String(cursor.getMonth() + 1).padStart(2, '0')} (${status.reason})`;
                skippedHolidays.push(label);
            }
            cursor.setDate(cursor.getDate() + 1);
        }

        displayTotalHari.textContent = `${workDays} Hari`;

        if (skippedHolidays.length > 0) {
            skippedHolidayNote.classList.remove('hidden');
            skippedHolidayNote.textContent = 'Hari tidak dihitung: ' + skippedHolidays.slice(0, 4).join(', ') + (skippedHolidays.length > 4 ? ` (+${skippedHolidays.length - 4} lainnya)` : '');
        } else {
            skippedHolidayNote.classList.add('hidden');
        }

        updateHaidHint(workDays);
    }

    function applyQuickDuration(days) {
        let start = tglMulaiInput.value ? new Date(tglMulaiInput.value + 'T00:00:00') : new Date();
        start.setHours(0, 0, 0, 0);

        const formatYmd = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        if (!tglMulaiInput.value) {
            tglMulaiInput.value = formatYmd(start);
        }

        let remaining = days;
        let cursor = new Date(start);
        const selected = getSelectedJenis();

        if (selected && selected.kode === 'CM') {
            cursor.setDate(cursor.getDate() + days - 1);
        } else {
            while (remaining > 0) {
                if (isWorkingDay(cursor).working) {
                    remaining--;
                    if (remaining === 0) break;
                }
                cursor.setDate(cursor.getDate() + 1);
            }
        }

        tglSelesaiInput.value = formatYmd(cursor);
        recalcDays();
    }

    jenisSelect.addEventListener('change', updateSubCutiOptions);
    subSelect.addEventListener('change', function () {
        updateSaldoBadge();
        const opt = getSelectedSubOption();
        if (opt && opt.dataset.durasi && Number(opt.dataset.durasi) > 0 && tglMulaiInput.value) {
            applyQuickDuration(Number(opt.dataset.durasi));
        } else {
            recalcDays();
        }
    });
    tglMulaiInput.addEventListener('change', recalcDays);
    tglSelesaiInput.addEventListener('change', recalcDays);

    updateSubCutiOptions();
</script>
@endpush
