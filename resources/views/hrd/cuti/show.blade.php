@extends('layouts.app')
@section('title', 'Verifikasi HRD - ' . $pengajuan->nomor_pengajuan)

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5 mb-2">
                @include('partials.back-button', [
                    'url' => route('hrd.cuti.index'),
                    'title' => 'Kembali ke Antrean Review HRD',
                ])
                <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                    <a href="{{ route('hrd.cuti.index') }}" class="hover:text-sky-600">Antrean Review HRD</a>
                    <i class="fa-solid fa-chevron-right text-[9px]"></i>
                    <span class="text-sky-600 font-bold">{{ $pengajuan->nomor_pengajuan }}</span>
                </nav>
            </div>
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100">
                    Verifikasi Pengajuan Cuti {{ $pengajuan->user->name }}
                </h1>
                @include('cuti.partials.status-badge', ['status' => $pengajuan->status])
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('cuti.cetak', $pengajuan) }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200">
                <i class="fa-solid fa-print text-sky-600"></i>
                <span>Lihat Form Cetak</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Kolom Kiri: Data Pengajuan + Preview File Scan --}}
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 shadow-sm space-y-4">
                <h2 class="text-sm font-black uppercase tracking-wider text-slate-700 dark:text-slate-200 border-b border-slate-100 dark:border-slate-700 pb-3">
                    Profil Pemohon & Detail Pengajuan
                </h2>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <dt class="text-slate-400 font-semibold">Nama Karyawan</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $pengajuan->user->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">NIP / Jabatan</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $pengajuan->user->nip ?? '-' }} • {{ $pengajuan->user->display_job_title ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Lokasi Kerja (Station)</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $pengajuan->user->station->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Jenis & Sub Cuti</dt>
                        <dd class="font-bold text-sky-600 mt-0.5">
                            {{ $pengajuan->jenisCuti->name_cuti ?? '-' }}
                            @if($pengajuan->subCuti)
                                ({{ $pengajuan->subCuti->nama_sub_cuti }})
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Periode Cuti</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">
                            {{ $pengajuan->tanggal_mulai->format('d M Y') }} s/d {{ $pengajuan->tanggal_selesai->format('d M Y') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Durasi / Pemotongan Saldo</dt>
                        <dd class="font-black text-slate-800 dark:text-slate-100 mt-0.5">
                            {{ $pengajuan->total_hari }} Hari
                            <span class="font-semibold text-[11px] {{ $pengajuan->apakahMemotongSaldo() ? 'text-amber-600' : 'text-emerald-600' }}">
                                ({{ $pengajuan->apakahMemotongSaldo() ? 'Memotong Kuota Cuti' : 'Tidak Memotong Kuota' }})
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-400 font-semibold">Nomor yang Bisa Dihubungi</dt>
                        <dd class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $pengajuan->no_telp ?: '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-slate-400 font-semibold">Keperluan / Alasan</dt>
                        <dd class="mt-1 p-3 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200/70 dark:border-slate-700 font-medium text-slate-700 dark:text-slate-300">
                            {{ $pengajuan->alasan_cuti }}
                        </dd>
                    </div>
                </dl>
            </div>

            {{-- Preview File Scan Bertanda Tangan Atasan --}}
            <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-700 pb-3">
                    <div>
                        <h2 class="text-sm font-black uppercase tracking-wider text-slate-700 dark:text-slate-200">
                            Preview Hasil Scan Form Bertanda Tangan Atasan
                        </h2>
                        <p class="text-[11px] text-slate-500">
                            {{ $pengajuan->scan_dokumen_original_name ?? basename((string) $pengajuan->scan_dokumen_path) }}
                        </p>
                    </div>
                    @if($pengajuan->scan_dokumen_path)
                        <div class="flex items-center gap-2">
                            <a href="{{ route('cuti.download-scan', $pengajuan) }}" target="_blank"
                               class="px-3 py-1.5 rounded-xl bg-sky-50 text-sky-700 border border-sky-200 text-xs font-bold">
                                <i class="fa-solid fa-up-right-from-square mr-1"></i> Tab Baru
                            </a>
                            <a href="{{ route('cuti.download-scan', ['pengajuan' => $pengajuan, 'download' => 1]) }}"
                               class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold">
                                <i class="fa-solid fa-download mr-1"></i> Unduh
                            </a>
                        </div>
                    @endif
                </div>

                @if($pengajuan->scan_dokumen_path)
                    @php
                        $ext = strtolower(pathinfo($pengajuan->scan_dokumen_path, PATHINFO_EXTENSION));
                    @endphp
                    @if(in_array($ext, ['jpg', 'jpeg', 'png'], true))
                        <div class="rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700 bg-slate-50 p-2 text-center">
                            <img src="{{ route('cuti.download-scan', $pengajuan) }}" alt="Scan Formulir Cuti" class="max-h-[480px] mx-auto rounded-xl object-contain">
                        </div>
                    @elseif($ext === 'pdf')
                        <div class="rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700 bg-slate-50">
                            <iframe src="{{ route('cuti.download-scan', $pengajuan) }}" class="w-full h-[480px]" title="Preview PDF Scan Cuti"></iframe>
                        </div>
                    @endif
                @else
                    <div class="p-8 text-center text-rose-500 text-xs font-bold bg-rose-50 rounded-2xl border border-rose-200">
                        Dokumen hasil scan belum diunggah oleh pemohon.
                    </div>
                @endif
            </div>
        </div>

        {{-- Kolom Kanan: Saldo SDM & Keputusan Approval / Reject HRD --}}
        <div class="lg:col-span-5 space-y-6">
            {{-- Ringkasan Saldo Karyawan --}}
            <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 shadow-sm space-y-4">
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Simulasi & Saldo Cuti Karyawan (SDM)
                </h3>
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between py-1.5 border-b border-slate-100 dark:border-slate-700">
                        <span class="text-slate-500">Sisa Cuti Tahun Lalu</span>
                        <span class="font-bold">{{ $ringkasanSaldo['sisa_tahun_lalu'] }} Hari</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-100 dark:border-slate-700">
                        <span class="text-slate-500">Sisa Cuti Tahun Berjalan</span>
                        <span class="font-bold">{{ $ringkasanSaldo['sisa_tahun_berjalan'] }} Hari</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-100 dark:border-slate-700">
                        <span class="text-slate-500">Total Sisa Cuti Berlaku</span>
                        <span class="font-black text-sky-600">{{ $ringkasanSaldo['total_sisa_cuti'] }} Hari</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-100 dark:border-slate-700">
                        <span class="text-slate-500">Cuti yang Akan Diambil</span>
                        <span class="font-black text-amber-600">{{ $ringkasanSaldo['cuti_akan_diambil'] }} Hari</span>
                    </div>
                    <div class="flex justify-between py-1.5">
                        <span class="text-slate-700 dark:text-slate-200 font-bold">Proyeksi Sisa (Outstanding)</span>
                        <span class="font-black text-emerald-600">{{ $ringkasanSaldo['outstanding'] }} Hari</span>
                    </div>
                </div>
            </div>

            @if($pengajuan->canBeReviewedByHrd())
                {{-- Form Setujui HRD --}}
                <div class="bg-white dark:bg-slate-800 rounded-3xl border-2 border-emerald-200 dark:border-emerald-800/60 p-6 shadow-md space-y-4">
                    <h3 class="text-sm font-black text-emerald-700 dark:text-emerald-300 flex items-center gap-2">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Setujui Pengajuan Cuti (Approve)</span>
                    </h3>
                    <form action="{{ route('hrd.cuti.approve', $pengajuan) }}" method="POST"
                          data-pin-confirm="true"
                          data-pin-title="Konfirmasi Persetujuan (Approve) Cuti"
                          data-pin-subtitle="Masukkan 6 digit PIN keamanan akun HRD Anda untuk menyetujui pengajuan cuti {{ $pengajuan->nomor_pengajuan }}."
                          class="space-y-4">
                        @csrf
                        <label class="flex items-start gap-2.5 p-3 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 cursor-pointer text-xs">
                            <input type="checkbox" name="verifikasi_ttd_atasan" value="1" required class="mt-0.5 h-4 w-4 text-emerald-600 rounded">
                            <span class="font-semibold text-emerald-900 dark:text-emerald-200">
                                Saya telah memverifikasi bahwa dokumen scan formulir cuti ini telah <strong>ditandatangani oleh atasan</strong> yang berwenang.
                            </span>
                        </label>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">Catatan Bagian SDM (Opsional)</label>
                            <textarea name="catatan_hrd" rows="2" placeholder="Catatan verifikasi HRD (opsional)..."
                                      class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs"></textarea>
                        </div>

                        <button type="submit"
                                class="w-full py-3 px-4 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-extrabold text-xs sm:text-sm shadow-md cursor-pointer">
                            <i class="fa-solid fa-check mr-1.5"></i>
                            Setujui & {{ $pengajuan->apakahMemotongSaldo() ? "Potong Saldo ({$pengajuan->total_hari} Hari)" : 'Sahkan Pengajuan' }}
                        </button>
                    </form>
                </div>

                {{-- Form Tolak HRD --}}
                <div class="bg-white dark:bg-slate-800 rounded-3xl border border-rose-200 dark:border-rose-800/60 p-6 shadow-sm space-y-4">
                    <h3 class="text-sm font-black text-rose-700 dark:text-rose-300 flex items-center gap-2">
                        <i class="fa-solid fa-circle-xmark"></i>
                        <span>Tolak Pengajuan (Reject)</span>
                    </h3>
                    <form action="{{ route('hrd.cuti.reject', $pengajuan) }}" method="POST"
                          data-pin-confirm="true"
                          data-pin-tone="danger"
                          data-pin-title="Konfirmasi Penolakan (Reject) Cuti"
                          data-pin-subtitle="Masukkan 6 digit PIN keamanan akun HRD Anda untuk menolak pengajuan cuti {{ $pengajuan->nomor_pengajuan }}."
                          class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                Alasan Penolakan <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="catatan_penolakan" rows="3" required
                                      placeholder="Contoh: Scan formulir belum terdapat tanda tangan basah atasan / dokumen buram..."
                                      class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs"></textarea>
                        </div>
                        <button type="submit"
                                class="w-full py-3 px-4 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs sm:text-sm shadow-sm cursor-pointer">
                            <i class="fa-solid fa-xmark mr-1.5"></i> Tolak Pengajuan (Tanpa Potong Cuti)
                        </button>
                    </form>
                </div>
            @else
                <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200 dark:border-slate-700 p-6 shadow-sm text-xs space-y-2">
                    <h3 class="font-black text-slate-800 dark:text-slate-100 uppercase">Status Keputusan HRD</h3>
                    @include('cuti.partials.status-badge', ['status' => $pengajuan->status])
                    @if($pengajuan->hrdValidator)
                        <p class="text-slate-500 pt-1">Validator: <strong>{{ $pengajuan->hrdValidator->name }}</strong></p>
                    @endif
                    @if($pengajuan->catatan_hrd)
                        <p class="text-emerald-700 bg-emerald-50 p-3 rounded-xl border border-emerald-200">{{ $pengajuan->catatan_hrd }}</p>
                    @endif
                    @if($pengajuan->catatan_penolakan)
                        <p class="text-rose-700 bg-rose-50 p-3 rounded-xl border border-rose-200">{{ $pengajuan->catatan_penolakan }}</p>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
