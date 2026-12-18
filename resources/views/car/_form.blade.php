@php
    $isEdit = isset($car) && $car !== null;
    $isRejectedRevision = $isEdit && $car->status === \App\Models\Procurement::STATUS_REJECTED;
    $formAction = $isEdit ? route('car.update', $car) : route('car.store');
    $oldItems = old('items');
    if (is_array($oldItems) && count($oldItems) > 0) {
        $initialItems = collect($oldItems)->values()->all();
    } elseif ($isEdit && $car->details->isNotEmpty()) {
        $initialItems = $car->details->map(fn ($d) => [
            'id' => $d->id,
            'nama_barang' => $d->nama_barang,
            'jumlah' => $d->jumlah,
            'satuan' => $d->satuan,
            'estimasi_harga' => (float) $d->estimasi_harga,
            'ongkir' => (float) $d->ongkir,
            'existing_doc' => $d->dokumen_nota_original_name,
        ])->values()->all();
    } else {
        $initialItems = [[
            'nama_barang' => '',
            'jumlah' => 1,
            'satuan' => 'PCS',
            'estimasi_harga' => 0,
            'ongkir' => 0,
        ]];
    }
    $selectedPriority = old('priority', $car->priority ?? '');
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-8 space-y-6">
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/90 dark:border-slate-700/70 shadow-xl shadow-slate-200/40 dark:shadow-slate-950/40 overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-700/80 bg-gradient-to-r from-slate-50/80 via-white to-teal-50/40 dark:from-slate-800 dark:to-slate-800 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-teal-100 dark:bg-teal-500/15 text-teal-600 dark:text-teal-400 border border-teal-200/60 flex items-center justify-center">
                        <i class="fa-solid fa-hand-holding-dollar text-sm"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">
                            {{ $isEdit ? 'Perbarui Formulir CAR' : 'Formulir Cash Advance Request (CAR)' }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Rincikan kebutuhan dana muka, ongkos kirim, serta Receiving Account tujuan
                        </p>
                    </div>
                </div>
            </div>

            <form action="{{ $formAction }}" method="POST" enctype="multipart/form-data"
                  data-pin-confirm="true"
                  data-pin-title="{{ $isEdit ? 'Konfirmasi Perubahan Pengajuan CAR' : 'Konfirmasi Pengajuan CAR Baru' }}"
                  data-pin-subtitle="Masukkan 6 digit PIN keamanan akun Anda untuk menyimpan formulir CAR ini."
                  class="p-6 sm:p-8 space-y-6">
                @csrf
                @if($isEdit)
                    @method('PUT')
                @endif

                {{-- Seksi 1: Metadata & Receiving Account --}}
                <div class="space-y-4">
                    <div class="flex items-center gap-2 text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        <span class="w-6 h-6 rounded-full bg-teal-600 text-white flex items-center justify-center text-xs font-black">1</span>
                        <span>Informasi Dokumen &amp; Receiving Account</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">Nomor CAR</label>
                            <input type="text" value="{{ $nomorPreview }}" readonly
                                   class="w-full px-3.5 py-2.5 bg-slate-100 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 rounded-2xl text-slate-700 dark:text-slate-300 text-xs font-bold cursor-not-allowed">
                        </div>
                        <div>
                            <label for="tanggal_pengajuan" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                Tanggal Pengajuan <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" name="tanggal_pengajuan" id="tanggal_pengajuan" required
                                   value="{{ old('tanggal_pengajuan', $isEdit ? $car->tanggal_pengajuan->format('Y-m-d') : date('Y-m-d')) }}"
                                   class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-slate-800 dark:text-slate-100 text-xs sm:text-sm font-medium">
                        </div>
                        <div>
                            <label for="priority" class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                Priority <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="priority" id="priority" required maxlength="100"
                                   value="{{ $selectedPriority }}"
                                   placeholder="Contoh: Normal, Urgent, Critical..."
                                   class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-slate-800 dark:text-slate-100 text-xs sm:text-sm font-semibold">
                        </div>
                    </div>

                    <div>
                        <label for="receiving_account" class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                            Receiving Account <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="receiving_account" id="receiving_account" required maxlength="255"
                               value="{{ old('receiving_account', $car->receiving_account ?? '') }}"
                               placeholder="Masukkan tujuan penerima / Receiving Account secara manual..."
                               class="w-full px-4 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-slate-800 dark:text-slate-100 text-sm font-medium">
                    </div>
                </div>

                {{-- Seksi 2: Alasan & Catatan --}}
                <div class="space-y-4 pt-3 border-t border-slate-100 dark:border-slate-700/80">
                    <div class="flex items-center gap-2 text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        <span class="w-6 h-6 rounded-full bg-teal-600 text-white flex items-center justify-center text-xs font-black">2</span>
                        <span>Alasan Pembelian & Catatan Teknis</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="alasan_pembelian" class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                Alasan Pembelian / Urgensi <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="alasan_pembelian" id="alasan_pembelian" rows="4" required maxlength="2000"
                                      placeholder="Jelaskan kebutuhan pembelian / dana talangan operasional..."
                                      class="w-full px-4 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-slate-800 dark:text-slate-100 text-sm font-medium">{{ old('alasan_pembelian', $car->alasan_pembelian ?? '') }}</textarea>
                        </div>
                        <div>
                            <label for="note_explanation" class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                Note & Explanation <span class="text-xs font-normal text-slate-400">(Opsional)</span>
                            </label>
                            <textarea name="note_explanation" id="note_explanation" rows="4" maxlength="2000"
                                      placeholder="Catatan tambahan SPJ atau keterangan teknis lainnya..."
                                      class="w-full px-4 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl text-slate-800 dark:text-slate-100 text-sm font-medium">{{ old('note_explanation', $car->note_explanation ?? '') }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Seksi 3: Rincian Item --}}
                <div class="space-y-4 pt-3 border-t border-slate-100 dark:border-slate-700/80">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                        <div class="flex items-center gap-2 text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            <span class="w-6 h-6 rounded-full bg-teal-600 text-white flex items-center justify-center text-xs font-black">3</span>
                            <span>Rincian Barang, Estimasi Harga & Ongkir</span>
                        </div>
                        <button type="button" id="btnTambahCarItem"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs shadow-xs cursor-pointer">
                            <i class="fa-solid fa-plus"></i>
                            <span>Tambah Baris Item</span>
                        </button>
                    </div>

                    <div id="carItemsContainer" class="space-y-3">
                        @foreach($initialItems as $idx => $itemRow)
                            <div class="car-item-row p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 space-y-3">
                                @if(!empty($itemRow['id']))
                                    <input type="hidden" name="items[{{ $idx }}][id]" value="{{ $itemRow['id'] }}">
                                @endif
                                <div class="flex items-center justify-between border-b border-slate-200/70 dark:border-slate-700 pb-2">
                                    <span class="item-badge px-2.5 py-0.5 rounded-lg text-[11px] font-black bg-teal-100 text-teal-800 dark:bg-teal-950/60 dark:text-teal-300">
                                        Item #{{ $idx + 1 }}
                                    </span>
                                    <button type="button" class="btn-hapus-car-item text-rose-500 hover:text-rose-700 text-xs font-bold cursor-pointer {{ count($initialItems) === 1 ? 'hidden' : '' }}">
                                        <i class="fa-solid fa-trash-can mr-1"></i> Hapus
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                                    <div class="md:col-span-4">
                                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Nama Barang / Deskripsi *</label>
                                        <input type="text" name="items[{{ $idx }}][nama_barang]" required
                                               value="{{ $itemRow['nama_barang'] ?? '' }}"
                                               placeholder="Contoh: Pipa PVC 2 Inch AW"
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
                                        <input type="text" name="items[{{ $idx }}][satuan]" list="car-satuan-list" required
                                               value="{{ $itemRow['satuan'] ?? 'PCS' }}"
                                               class="w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-center">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">Harga (Rp) *</label>
                                        <input type="number" name="items[{{ $idx }}][estimasi_harga]" min="0" step="any" required
                                               value="{{ $itemRow['estimasi_harga'] ?? 0 }}"
                                               class="input-price w-full px-3 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-right">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-[11px] font-bold text-amber-700 dark:text-amber-400 mb-1">Ongkir (Rp)</label>
                                        <input type="number" name="items[{{ $idx }}][ongkir]" min="0" step="any"
                                               value="{{ $itemRow['ongkir'] ?? 0 }}"
                                               class="input-ongkir w-full px-3 py-2 bg-amber-50/40 dark:bg-slate-900 border border-amber-300 dark:border-amber-700 rounded-xl text-xs font-semibold text-right">
                                    </div>
                                </div>

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-slate-200/70 dark:border-slate-700">
                                    <div class="flex-1">
                                        <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">
                                            Lampiran Nota / Penawaran <span class="font-normal text-slate-400">(Opsional, PDF/JPG/PNG maks 5MB)</span>
                                        </label>
                                        <input type="file" name="items[{{ $idx }}][dokumen_nota]" accept=".pdf,.jpg,.jpeg,.png"
                                               class="w-full text-xs text-slate-500 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-sky-50 file:text-sky-700 cursor-pointer">
                                        @if(!empty($itemRow['existing_doc']))
                                            <span class="text-[10px] text-emerald-600 font-semibold block mt-1">
                                                Terlampir saat ini: {{ $itemRow['existing_doc'] }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-left sm:text-right shrink-0">
                                        <span class="text-[10px] uppercase font-bold text-slate-400 block">Subtotal Item</span>
                                        <span class="label-subtotal text-sm font-black text-emerald-600 dark:text-emerald-400">Rp0</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <datalist id="car-satuan-list">
                        <option value="PCS">
                        <option value="Unit">
                        <option value="Box">
                        <option value="Lot">
                        <option value="Meter">
                        <option value="Batang">
                        <option value="Set">
                        <option value="Roll">
                        <option value="Kg">
                        <option value="Liter">
                        <option value="Paket">
                        <option value="Sak">
                    </datalist>

                    <div class="p-4 rounded-2xl bg-gradient-to-r from-slate-50 to-emerald-50/70 dark:from-slate-900 dark:to-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-between">
                        <div>
                            <span class="text-xs font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300 block">Estimasi Grand Total CAR</span>
                            <span class="text-[11px] text-slate-500" id="carTotalDetailText">0 item • Ongkir Rp0</span>
                        </div>
                        <span class="text-xl font-black text-emerald-600 dark:text-emerald-400" id="carGrandTotalDisplay">Rp0</span>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <a href="{{ $isEdit ? route('car.show', $car) : route('car.index') }}" class="px-5 py-3 rounded-2xl border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-300 text-center">
                        {{ $isEdit ? 'Batal' : 'Kembali' }}
                    </a>
                    <div class="flex flex-wrap items-center gap-2.5">
                        @if(! $isRejectedRevision)
                            <button type="submit" name="submit_action" value="draft"
                                    class="px-5 py-3 rounded-2xl border border-slate-300 dark:border-slate-600 bg-slate-100 hover:bg-slate-200 dark:bg-slate-900 text-slate-700 dark:text-slate-200 text-xs font-extrabold cursor-pointer">
                                <i class="fa-regular fa-floppy-disk mr-1"></i> Simpan Draft
                            </button>
                            <button type="submit" name="submit_action" value="menunggu_upload_ttd"
                                    class="px-6 py-3 rounded-2xl bg-gradient-to-r from-teal-600 to-cyan-600 hover:from-teal-700 hover:to-cyan-700 text-white text-xs sm:text-sm font-extrabold shadow-md cursor-pointer">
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

    {{-- Sidebar Panduan & Info Pemohon --}}
    <div class="lg:col-span-4 space-y-6">
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/90 dark:border-slate-700 p-6 shadow-sm space-y-4">
            <span class="text-[10px] font-black uppercase tracking-widest text-teal-700 bg-teal-50 dark:bg-teal-950/50 dark:text-teal-300 px-2.5 py-1 rounded-full border border-teal-200">
                Pemohon & Penempatan
            </span>
            <div>
                <h3 class="text-base font-extrabold text-slate-800 dark:text-slate-100">{{ $user->name }}</h3>
                <p class="text-xs text-slate-500">{{ $user->display_job_title ?: '-' }} • {{ $user->station->name ?? '-' }}</p>
            </div>
        </div>

        <div class="bg-sky-50/70 dark:bg-slate-800 rounded-3xl border border-sky-200/80 dark:border-slate-700 p-6 space-y-3 text-xs">
            <h3 class="font-extrabold text-sky-900 dark:text-sky-300 flex items-center gap-2">
                <i class="fa-solid fa-circle-info"></i>
                <span>Alur Pengajuan CAR</span>
            </h3>
            <ol class="space-y-2 text-slate-600 dark:text-slate-300 list-decimal pl-4">
                <li><strong>Isi & Simpan Form CAR:</strong> Masukkan rincian item, estimasi biaya, Priority, dan Receiving Account.</li>
                <li><strong>Cetak Formulir / PDF:</strong> Cetak dokumen CAR dan ajukan tanda tangan persetujuan fisik kepada pimpinan terkait.</li>
                <li><strong>Upload Scan & Kirim HRD:</strong> Unggah hasil scan form yang telah disetujui pimpinan, lalu klik <strong>Ajukan ke HRD</strong>.</li>
                <li><strong>Review Staff HRD:</strong> Staff HRD memverifikasi kelengkapan persetujuan pada berkas scan Anda.</li>
            </ol>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const container = document.getElementById('carItemsContainer');
        const addBtn = document.getElementById('btnTambahCarItem');
        const grandDisplay = document.getElementById('carGrandTotalDisplay');
        const detailDisplay = document.getElementById('carTotalDetailText');

        function formatRupiah(num) {
            return 'Rp' + Math.round(num || 0).toLocaleString('id-ID');
        }

        function reindexAndRecalculate() {
            const rows = container.querySelectorAll('.car-item-row');
            let grandTotal = 0;
            let totalOngkir = 0;

            rows.forEach((row, index) => {
                const badge = row.querySelector('.item-badge');
                if (badge) badge.textContent = 'Item #' + (index + 1);

                row.querySelectorAll('input').forEach((input) => {
                    if (input.name) {
                        input.name = input.name.replace(/items\[\d+\]/, 'items[' + index + ']');
                    }
                });

                const delBtn = row.querySelector('.btn-hapus-car-item');
                if (delBtn) {
                    delBtn.classList.toggle('hidden', rows.length <= 1);
                }

                const qty = parseFloat(row.querySelector('.input-qty')?.value || 0);
                const price = parseFloat(row.querySelector('.input-price')?.value || 0);
                const ongkir = parseFloat(row.querySelector('.input-ongkir')?.value || 0);
                const subtotal = (qty * price) + ongkir;

                grandTotal += subtotal;
                totalOngkir += ongkir;

                const subEl = row.querySelector('.label-subtotal');
                if (subEl) subEl.textContent = formatRupiah(subtotal);
            });

            if (grandDisplay) grandDisplay.textContent = formatRupiah(grandTotal);
            if (detailDisplay) detailDisplay.textContent = rows.length + ' item • Total Ongkir ' + formatRupiah(totalOngkir);
        }

        if (container) {
            container.addEventListener('input', function (e) {
                if (e.target.classList.contains('input-qty') || e.target.classList.contains('input-price') || e.target.classList.contains('input-ongkir')) {
                    reindexAndRecalculate();
                }
            });

            container.addEventListener('click', function (e) {
                const btn = e.target.closest('.btn-hapus-car-item');
                if (!btn) return;
                const rows = container.querySelectorAll('.car-item-row');
                if (rows.length <= 1) return;
                btn.closest('.car-item-row')?.remove();
                reindexAndRecalculate();
            });
        }

        if (addBtn) {
            addBtn.addEventListener('click', function () {
                const rows = container.querySelectorAll('.car-item-row');
                const clone = rows[0].cloneNode(true);
                clone.querySelectorAll('input').forEach((input) => {
                    if (input.type === 'hidden') {
                        input.remove();
                        return;
                    }
                    if (input.classList.contains('input-qty')) {
                        input.value = '1';
                    } else if (input.classList.contains('input-price') || input.classList.contains('input-ongkir')) {
                        input.value = '0';
                    } else if (input.name && input.name.includes('[satuan]')) {
                        input.value = 'PCS';
                    } else {
                        input.value = '';
                    }
                });
                clone.querySelectorAll('span.text-emerald-600.text-\\[10px\\]').forEach((el) => el.remove());
                container.appendChild(clone);
                reindexAndRecalculate();
            });
        }

        reindexAndRecalculate();
    })();
</script>
@endpush
