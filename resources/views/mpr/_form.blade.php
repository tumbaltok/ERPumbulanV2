@php
    $isEdit = isset($mpr) && $mpr !== null;
    $isRejectedRevision = $isEdit && $mpr->status === \App\Models\Procurement::STATUS_REJECTED;
    $formAction = $isEdit ? route('mpr.update', $mpr) : route('mpr.store');
    $oldItems = old('items');
    if (is_array($oldItems) && count($oldItems) > 0) {
        $initialItems = collect($oldItems)->values()->all();
    } elseif ($isEdit && $mpr->details->isNotEmpty()) {
        $initialItems = $mpr->details->map(fn ($d) => [
            'nama_barang' => $d->nama_barang,
            'keterangan_item' => $d->keterangan_item,
            'jumlah' => $d->jumlah,
            'satuan' => $d->satuan,
            'estimasi_harga' => (float) $d->estimasi_harga,
        ])->values()->all();
    } else {
        $initialItems = [[
            'nama_barang' => '',
            'keterangan_item' => '',
            'jumlah' => 1,
            'satuan' => 'Unit',
            'estimasi_harga' => 0,
        ]];
    }
    $selectedPriority = old('priority', $mpr->priority ?? 'Normal');
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-8 space-y-6">
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/90 dark:border-slate-700/70 shadow-xl shadow-slate-200/40 dark:shadow-slate-950/40 overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-700/80 bg-gradient-to-r from-slate-50/80 via-white to-indigo-50/40 dark:from-slate-800 dark:to-slate-800 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-indigo-100 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 border border-indigo-200/60 flex items-center justify-center">
                        <i class="fa-solid fa-boxes-packing text-sm"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">
                            {{ $isEdit ? 'Perbarui Formulir MPR' : 'Formulir Material / Service Procurement Request (MPR)' }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Cantumkan spesifikasi teknis lengkap, lokasi pengiriman, dan tingkat prioritas pengadaan
                        </p>
                    </div>
                </div>
            </div>

            <form action="{{ $formAction }}" method="POST" enctype="multipart/form-data"
                  data-pin-confirm="true"
                  data-pin-title="{{ $isEdit ? 'Konfirmasi Perubahan Pengajuan MPR' : 'Konfirmasi Pengajuan MPR Baru' }}"
                  data-pin-subtitle="Masukkan 6 digit PIN keamanan akun Anda untuk menyimpan formulir MPR ini."
                  class="p-6 sm:p-8 space-y-6">
                @csrf
                @if($isEdit)
                    @method('PUT')
                @endif

                {{-- Seksi 1: Metadata & Logistik --}}
                <div class="space-y-4">
                    <div class="flex items-center gap-2 text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        <span class="w-6 h-6 rounded-full bg-indigo-600 text-white flex items-center justify-center text-xs font-black">1</span>
                        <span>Informasi Dokumen & Logistik</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">Nomor MPR</label>
                            <input type="text" value="{{ $nomorPreview }}" readonly
                                   class="w-full px-3.5 py-2.5 bg-slate-100 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 rounded-2xl text-slate-700 dark:text-slate-300 text-xs font-bold cursor-not-allowed">
                        </div>
                        <div>
                            <label for="tanggal_pengajuan" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">Tanggal Dokumen</label>
                            <input type="date" name="tanggal_pengajuan" id="tanggal_pengajuan"
                                   value="{{ old('tanggal_pengajuan', $isEdit ? $mpr->tanggal_pengajuan->format('Y-m-d') : date('Y-m-d')) }}"
                                   class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-slate-800 dark:text-slate-100 text-xs sm:text-sm font-medium">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">
                            Tingkat Prioritas Pengadaan <span class="text-rose-500">*</span>
                        </label>
                        <input type="hidden" name="priority" id="mprPriorityInput" value="{{ $selectedPriority }}">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            @php
                                $inactiveClasses = 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-slate-300 dark:hover:border-slate-600';
                            @endphp
                            @foreach([
                                'Normal' => ['Kebutuhan Rutin', 'Pengadaan terjadwal & stok berkala', 'border-sky-500 bg-sky-50/70 dark:bg-sky-950/30 ring-2 ring-offset-1 ring-sky-400/40', 'text-sky-600'],
                                'Urgent' => ['Mendesak Operasional', 'Stok menipis, butuh proses cepat', 'border-amber-500 bg-amber-50/70 dark:bg-amber-950/30 ring-2 ring-offset-1 ring-amber-400/40', 'text-amber-600'],
                                'Emergency' => ['Kritis / Darurat', 'Instalasi bermasalah, butuh segera', 'border-rose-500 bg-rose-50/70 dark:bg-rose-950/30 ring-2 ring-offset-1 ring-rose-400/40', 'text-rose-600'],
                            ] as $prioKey => [$prioTitle, $prioDesc, $activeCls, $textCls])
                                <button type="button"
                                        data-priority="{{ $prioKey }}"
                                        data-active-class="{{ $activeCls }}"
                                        data-inactive-class="{{ $inactiveClasses }}"
                                        class="btn-mpr-priority p-3.5 rounded-2xl border text-left transition-all cursor-pointer {{ $selectedPriority === $prioKey ? $activeCls : $inactiveClasses }}">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-[11px] font-black uppercase {{ $textCls }}">{{ $prioKey }}</span>
                                        <i class="fa-solid fa-circle-check {{ $textCls }} prio-check {{ $selectedPriority === $prioKey ? '' : 'opacity-0' }}"></i>
                                    </div>
                                    <p class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ $prioTitle }}</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">{{ $prioDesc }}</p>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="department" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                Departemen / Divisi <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="department" id="department" required
                                   value="{{ old('department', $mpr->department ?? $defaultDepartment) }}"
                                   class="w-full px-4 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-sm font-medium">
                        </div>
                        <div>
                            <label for="delivery_point" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                Titik Pengiriman (Delivery Point) <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="delivery_point" id="delivery_point" required maxlength="150"
                                   value="{{ old('delivery_point', $mpr->delivery_point ?? '') }}"
                                   placeholder="Masukkan titik pengiriman (Delivery Point) secara manual..."
                                   class="w-full px-4 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-sm font-medium">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="latest_mpr_date" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                Tanggal MPR Terakhir <span class="font-normal text-slate-400">(Opsional)</span>
                            </label>
                            <input type="date" name="latest_mpr_date" id="latest_mpr_date"
                                   value="{{ old('latest_mpr_date', $isEdit && $mpr->latest_mpr_date ? $mpr->latest_mpr_date->format('Y-m-d') : '') }}"
                                   class="w-full px-4 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-xs sm:text-sm font-medium">
                        </div>
                        <div>
                            <label for="dokumen_pendukung" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                Dokumen Pendukung / Drawing / Penawaran <span class="font-normal text-slate-400">(Opsional)</span>
                            </label>
                            <input type="file" name="dokumen_pendukung" id="dokumen_pendukung" accept=".pdf,.jpg,.jpeg,.png"
                                   class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 border border-slate-200 dark:border-slate-700 rounded-2xl p-1.5 cursor-pointer">
                            @if($isEdit && $mpr->dokumen_pendukung_original_name)
                                <span class="text-[10px] text-emerald-600 font-semibold block mt-1">
                                    Terlampir saat ini: {{ $mpr->dokumen_pendukung_original_name }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Seksi 2: Catatan & Urgensi --}}
                <div class="space-y-3 pt-3 border-t border-slate-100 dark:border-slate-700/80">
                    <div class="flex items-center gap-2 text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        <span class="w-6 h-6 rounded-full bg-indigo-600 text-white flex items-center justify-center text-xs font-black">2</span>
                        <span>Catatan Urgensi & Justifikasi Lapangan</span>
                    </div>
                    <div>
                        <label for="keperluan_urgensi" class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                            Note & Explanation / Keperluan Pengadaan <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="keperluan_urgensi" id="keperluan_urgensi" rows="4" required maxlength="2000"
                                  placeholder="- Jelaskan urgensi kebutuhan material atau jasa..."
                                  class="w-full px-4 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-slate-800 dark:text-slate-100 text-sm font-medium">{{ old('keperluan_urgensi', $mpr->keperluan_urgensi ?? '') }}</textarea>
                        <p class="text-[11px] text-slate-400 mt-1">Awali baris dengan tanda strip (-) agar otomatis rapi di formulir cetak MPR.</p>
                    </div>
                </div>

                {{-- Seksi 3: Rincian Material/Jasa --}}
                <div class="space-y-4 pt-3 border-t border-slate-100 dark:border-slate-700/80">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                        <div class="flex items-center gap-2 text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            <span class="w-6 h-6 rounded-full bg-indigo-600 text-white flex items-center justify-center text-xs font-black">3</span>
                            <span>Rincian Material / Jasa (Requested Items)</span>
                        </div>
                        <button type="button" id="btnTambahMprItem"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs cursor-pointer">
                            <i class="fa-solid fa-plus"></i>
                            <span>Tambah Baris Item</span>
                        </button>
                    </div>

                    <div id="mprItemsContainer" class="space-y-3">
                        @foreach($initialItems as $idx => $itemRow)
                            <div class="mpr-item-row p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 space-y-3">
                                <div class="flex items-center justify-between border-b border-slate-200/70 dark:border-slate-700 pb-2">
                                    <span class="item-badge px-2.5 py-0.5 rounded-lg text-[11px] font-black bg-indigo-100 text-indigo-800 dark:bg-indigo-950/60 dark:text-indigo-300">
                                        Item #{{ $idx + 1 }}
                                    </span>
                                    <button type="button" class="btn-hapus-mpr-item text-rose-500 hover:text-rose-700 text-xs font-bold cursor-pointer {{ count($initialItems) === 1 ? 'hidden' : '' }}">
                                        <i class="fa-solid fa-trash-can mr-1"></i> Hapus
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                                    <div class="md:col-span-5">
                                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Nama Material / Jasa *</label>
                                        <input type="text" name="items[{{ $idx }}][nama_barang]" required
                                               value="{{ $itemRow['nama_barang'] ?? '' }}"
                                               placeholder="Contoh: Refill Gas Klorin 900 Kg"
                                               class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-medium">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Qty *</label>
                                        <input type="number" name="items[{{ $idx }}][jumlah]" min="1" required
                                               value="{{ $itemRow['jumlah'] ?? 1 }}"
                                               class="input-qty w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold text-center">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Satuan *</label>
                                        <input type="text" name="items[{{ $idx }}][satuan]" list="mpr-satuan-list" required
                                               value="{{ $itemRow['satuan'] ?? 'Unit' }}"
                                               class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-center">
                                    </div>
                                    <div class="md:col-span-3">
                                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Est. Harga Satuan (Rp)</label>
                                        <input type="number" name="items[{{ $idx }}][estimasi_harga]" min="0" step="any"
                                               value="{{ $itemRow['estimasi_harga'] ?? 0 }}"
                                               class="input-price w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-right">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">
                                        Description / Specification / Part Number <span class="font-normal text-slate-400">(Opsional)</span>
                                    </label>
                                    <input type="text" name="items[{{ $idx }}][keterangan_item]"
                                           value="{{ $itemRow['keterangan_item'] ?? '' }}"
                                           placeholder="Contoh: PN-CL900, spesifikasi teknis, tipe pompa, dll."
                                           class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <datalist id="mpr-satuan-list">
                        <option value="Unit">
                        <option value="Pcs">
                        <option value="Tabung">
                        <option value="Box">
                        <option value="Kg">
                        <option value="Liter">
                        <option value="Meter">
                        <option value="Set">
                        <option value="Lot">
                        <option value="Drum">
                        <option value="Paket">
                    </datalist>

                    <div class="p-4 rounded-2xl bg-gradient-to-r from-slate-50 to-indigo-50/70 dark:from-slate-900 dark:to-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-between">
                        <div>
                            <span class="text-xs font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300 block">Estimasi Nilai Pengadaan MPR</span>
                            <span class="text-[11px] text-slate-500" id="mprItemCountText">0 item terdaftar</span>
                        </div>
                        <span class="text-xl font-black text-indigo-600 dark:text-indigo-400" id="mprGrandTotalDisplay">Rp0</span>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <a href="{{ $isEdit ? route('mpr.show', $mpr) : route('mpr.index') }}" class="px-5 py-3 rounded-2xl border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-300 text-center">
                        {{ $isEdit ? 'Batal' : 'Kembali' }}
                    </a>
                    <div class="flex flex-wrap items-center gap-2.5">
                        @if(! $isRejectedRevision)
                            <button type="submit" name="submit_action" value="draft"
                                    class="px-5 py-3 rounded-2xl border border-slate-300 dark:border-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-slate-900 text-slate-700 dark:text-slate-200 text-xs font-extrabold cursor-pointer">
                                <i class="fa-regular fa-floppy-disk mr-1"></i> Simpan Draft
                            </button>
                            <button type="submit" name="submit_action" value="menunggu_upload_ttd"
                                    class="px-6 py-3 rounded-2xl bg-gradient-to-r from-indigo-600 to-sky-600 hover:from-indigo-700 hover:to-sky-700 text-white text-xs sm:text-sm font-extrabold shadow-md cursor-pointer">
                                <i class="fa-solid fa-print mr-1.5"></i> Simpan & Lanjut Cetak Form
                            </button>
                        @else
                            <button type="submit"
                                    class="px-6 py-3 rounded-2xl bg-gradient-to-r from-amber-600 to-orange-600 hover:from-amber-700 hover:to-orange-700 text-white text-xs sm:text-sm font-extrabold shadow-md cursor-pointer">
                                <i class="fa-solid fa-floppy-disk mr-1.5"></i> Simpan Revisi Formulir
                            </button>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="lg:col-span-4 space-y-6">
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/90 dark:border-slate-700 p-6 shadow-sm space-y-4">
            <span class="text-[10px] font-black uppercase tracking-widest text-indigo-700 bg-indigo-50 dark:bg-indigo-950/50 dark:text-indigo-300 px-2.5 py-1 rounded-full border border-indigo-200">
                Pemohon & Penempatan
            </span>
            <div>
                <h3 class="text-base font-extrabold text-slate-800 dark:text-slate-100">{{ $user->name }}</h3>
                <p class="text-xs text-slate-500">{{ $user->display_job_title ?: '-' }} • {{ $user->station->name ?? '-' }}</p>
            </div>
        </div>

        <div class="bg-indigo-50/70 dark:bg-slate-800 rounded-3xl border border-indigo-200/80 dark:border-slate-700 p-6 space-y-3 text-xs">
            <h3 class="font-extrabold text-indigo-900 dark:text-indigo-300 flex items-center gap-2">
                <i class="fa-solid fa-circle-info"></i>
                <span>Alur Pengajuan MPR</span>
            </h3>
            <ol class="space-y-2 text-slate-600 dark:text-slate-300 list-decimal pl-4">
                <li><strong>Isi & Simpan Form MPR:</strong> Lengkapi daftar material/jasa, spesifikasi, prioritas, dan lokasi pengiriman.</li>
                <li><strong>Cetak Formulir / PDF:</strong> Cetak dokumen MPR lalu ajukan persetujuan fisik (tanda tangan basah) kepada pimpinan terkait.</li>
                <li><strong>Upload Scan & Kirim HRD:</strong> Unggah hasil scan form yang sudah ditandatangani pimpinan dan klik <strong>Ajukan ke HRD</strong>.</li>
                <li><strong>Review Staff HRD:</strong> Staff HRD memeriksa kesesuaian berkas bertanda tangan pimpinan Anda.</li>
            </ol>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const prioInput = document.getElementById('mprPriorityInput');
        document.querySelectorAll('.btn-mpr-priority').forEach((btn) => {
            btn.addEventListener('click', function () {
                const prio = this.dataset.priority;
                if (prioInput) prioInput.value = prio;
                document.querySelectorAll('.btn-mpr-priority').forEach((card) => {
                    const active = card.dataset.priority === prio;
                    const activeClasses = (card.dataset.activeClass || '').split(/\s+/).filter(Boolean);
                    const inactiveClasses = (card.dataset.inactiveClass || '').split(/\s+/).filter(Boolean);

                    if (active) {
                        card.classList.remove(...inactiveClasses);
                        card.classList.add(...activeClasses);
                    } else {
                        card.classList.remove(...activeClasses);
                        card.classList.add(...inactiveClasses);
                    }

                    const icon = card.querySelector('.prio-check');
                    if (icon) icon.classList.toggle('opacity-0', !active);
                });
            });
        });

        const container = document.getElementById('mprItemsContainer');
        const addBtn = document.getElementById('btnTambahMprItem');
        const grandDisplay = document.getElementById('mprGrandTotalDisplay');
        const countDisplay = document.getElementById('mprItemCountText');

        function formatRupiah(num) {
            return 'Rp' + Math.round(num || 0).toLocaleString('id-ID');
        }

        function reindexAndRecalculate() {
            const rows = container.querySelectorAll('.mpr-item-row');
            let grandTotal = 0;

            rows.forEach((row, index) => {
                const badge = row.querySelector('.item-badge');
                if (badge) badge.textContent = 'Item #' + (index + 1);

                row.querySelectorAll('input').forEach((input) => {
                    if (input.name) {
                        input.name = input.name.replace(/items\[\d+\]/, 'items[' + index + ']');
                    }
                });

                const delBtn = row.querySelector('.btn-hapus-mpr-item');
                if (delBtn) delBtn.classList.toggle('hidden', rows.length <= 1);

                const qty = parseFloat(row.querySelector('.input-qty')?.value || 0);
                const price = parseFloat(row.querySelector('.input-price')?.value || 0);
                grandTotal += qty * price;
            });

            if (grandDisplay) grandDisplay.textContent = formatRupiah(grandTotal);
            if (countDisplay) countDisplay.textContent = rows.length + ' item terdaftar';
        }

        if (container) {
            container.addEventListener('input', function (e) {
                if (e.target.classList.contains('input-qty') || e.target.classList.contains('input-price')) {
                    reindexAndRecalculate();
                }
            });

            container.addEventListener('click', function (e) {
                const btn = e.target.closest('.btn-hapus-mpr-item');
                if (!btn) return;
                const rows = container.querySelectorAll('.mpr-item-row');
                if (rows.length <= 1) return;
                btn.closest('.mpr-item-row')?.remove();
                reindexAndRecalculate();
            });
        }

        if (addBtn) {
            addBtn.addEventListener('click', function () {
                const rows = container.querySelectorAll('.mpr-item-row');
                const clone = rows[0].cloneNode(true);
                clone.querySelectorAll('input').forEach((input) => {
                    if (input.classList.contains('input-qty')) {
                        input.value = '1';
                    } else if (input.classList.contains('input-price')) {
                        input.value = '0';
                    } else if (input.name && input.name.includes('[satuan]')) {
                        input.value = 'Unit';
                    } else {
                        input.value = '';
                    }
                });
                container.appendChild(clone);
                reindexAndRecalculate();
            });
        }

        reindexAndRecalculate();
    })();
</script>
@endpush
