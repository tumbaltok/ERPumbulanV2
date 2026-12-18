@extends('layouts.app')
@section('title', 'Kalender Hari Libur Nasional | HRD')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                <a href="{{ route('dashboard') }}" class="hover:text-sky-600">Dashboard</a>
                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                <span class="text-sky-600 font-bold">Hari Libur Nasional</span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100">Manajemen Hari Libur Nasional & Cuti Bersama</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                Tanggal libur di bawah otomatis dikecualikan dari perhitungan hari kerja cuti karyawan jadwal Reguler (Senin–Jumat).
            </p>
        </div>

        <div class="flex items-center gap-2">
            <form action="{{ route('hrd.holidays.index') }}" method="GET" class="flex items-center gap-2">
                <select name="year" onchange="this.form.submit()" class="px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold">
                    @foreach($availableYears as $yr)
                        <option value="{{ $yr }}" {{ (int) $year === (int) $yr ? 'selected' : '' }}>Tahun {{ $yr }}</option>
                    @endforeach
                </select>
            </form>

            <form action="{{ route('hrd.holidays.sync') }}" method="POST"
                  data-pin-confirm="true"
                  data-pin-title="Konfirmasi Sinkronisasi Hari Libur"
                  data-pin-subtitle="Masukkan 6 digit PIN keamanan akun HRD Anda untuk menyinkronkan baseline hari libur tahun {{ $year }}.">
                @csrf
                <input type="hidden" name="year" value="{{ $year }}">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-xs cursor-pointer flex items-center gap-1.5">
                    <i class="fa-solid fa-rotate"></i>
                    <span>Sinkron Baseline {{ $year }}</span>
                </button>
            </form>
        </div>
    </div>

    <div class="p-4 rounded-2xl bg-sky-50/80 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800/70 text-xs text-sky-900 dark:text-sky-200 flex items-start gap-3">
        <i class="fa-solid fa-circle-info text-sky-600 dark:text-sky-400 mt-0.5 text-sm shrink-0"></i>
        <p class="leading-relaxed">
            Saat berganti tahun, sistem otomatis menyiapkan <strong>tanggal merah tetap</strong> &amp; menarik draf jadwal libur nasional (APIHariLibur_V2 bila terhubung internet). Entri yang ditambahkan atau diubah manual oleh HRD (<strong>Manual HRD</strong>) tidak akan ditimpa sinkronisasi otomatis. Mohon tetap tinjau kesesuaiannya dengan <strong>SKB 3 Menteri / Sidang Isbat &amp; kebijakan Cuti Bersama perusahaan</strong>.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Tambah Hari Libur --}}
        <div class="lg:col-span-4 bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 shadow-sm space-y-4">
            <h2 class="text-sm font-black text-slate-800 dark:text-slate-100 flex items-center gap-2">
                <i class="fa-solid fa-calendar-plus text-sky-600"></i>
                <span>Tambah Hari Libur</span>
            </h2>

            <form action="{{ route('hrd.holidays.store') }}" method="POST"
                  data-pin-confirm="true"
                  data-pin-title="Konfirmasi Tambah Hari Libur"
                  data-pin-subtitle="Masukkan 6 digit PIN keamanan akun HRD Anda untuk menyimpan tanggal hari libur nasional / cuti bersama."
                  class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Tanggal <span class="text-rose-500">*</span></label>
                    <input type="date" name="holiday_date" required value="{{ old('holiday_date', $year . '-01-01') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">Keterangan / Nama Hari Libur <span class="text-rose-500">*</span></label>
                    <input type="text" name="holiday_name" required value="{{ old('holiday_name') }}" placeholder="Contoh: Libur Perusahaan / Hari Raya..."
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                </div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_cuti_bersama" value="1" class="rounded text-sky-600">
                    <span class="font-semibold text-slate-700 dark:text-slate-200">Tandai sebagai Cuti Bersama</span>
                </label>

                <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-700 hover:to-cyan-700 text-white font-bold cursor-pointer">
                    Simpan Hari Libur
                </button>
            </form>
        </div>

        {{-- Daftar Hari Libur --}}
        <div class="lg:col-span-8 bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
                <h2 class="text-sm font-black text-slate-800 dark:text-slate-100">Daftar Hari Libur Tahun {{ $year }}</h2>
                <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300">{{ $holidays->count() }} Hari</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-900/60 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100 dark:border-slate-700">
                            <th class="px-5 py-3.5">Tanggal</th>
                            <th class="px-5 py-3.5">Keterangan</th>
                            <th class="px-5 py-3.5 text-center">Kategori</th>
                            <th class="px-5 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @forelse($holidays as $h)
                            @php $parsedDate = \Carbon\Carbon::parse($h->holiday_date); @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-700/30">
                                <td class="px-5 py-3.5 font-mono font-bold whitespace-nowrap">
                                    {{ $parsedDate->translatedFormat('d M Y') }}
                                    <span class="block text-[10px] font-sans text-slate-400">{{ $parsedDate->translatedFormat('l') }}</span>
                                </td>
                                <td class="px-5 py-3.5 font-bold text-slate-800 dark:text-slate-100">{{ $h->holiday_name }}</td>
                                <td class="px-5 py-3.5 text-center">
                                    @if($h->is_cuti_bersama)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Cuti Bersama</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Libur Nasional</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                data-holiday="{{ json_encode(['id' => $h->id, 'holiday_date' => $h->holiday_date, 'holiday_name' => $h->holiday_name, 'is_cuti_bersama' => $h->is_cuti_bersama]) }}"
                                                onclick="openHolidayModal(this)"
                                                class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold cursor-pointer">
                                            Edit
                                        </button>
                                        <form action="{{ route('hrd.holidays.destroy', $h) }}" method="POST"
                                              data-pin-confirm="true"
                                              data-pin-tone="danger"
                                              data-pin-title="Konfirmasi Hapus Hari Libur"
                                              data-pin-subtitle="Hari libur {{ $h->holiday_name }} akan dihapus. Masukkan 6 digit PIN keamanan HRD untuk melanjutkan.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-slate-400">
                                    Belum ada hari libur terdaftar untuk tahun {{ $year }}. Klik <strong>Sinkron Baseline {{ $year }}</strong> untuk mengisi otomatis.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal Edit Holiday --}}
<div id="editHolidayModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-800 w-full max-w-md rounded-3xl border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
            <h3 class="text-sm font-black text-slate-800 dark:text-slate-100">Edit Hari Libur</h3>
            <button type="button" onclick="closeHolidayModal()" class="text-slate-400 hover:text-rose-600 cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="editHolidayForm" method="POST"
              data-pin-confirm="true"
              data-pin-title="Konfirmasi Perubahan Hari Libur"
              data-pin-subtitle="Masukkan 6 digit PIN keamanan akun HRD Anda untuk menyimpan perubahan data hari libur."
              class="p-6 space-y-4 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-bold mb-1">Tanggal</label>
                <input type="date" name="holiday_date" id="mh_date" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
            </div>
            <div>
                <label class="block font-bold mb-1">Nama Hari Libur</label>
                <input type="text" name="holiday_name" id="mh_name" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
            </div>
            <label class="flex items-center gap-2">
                <input type="checkbox" name="is_cuti_bersama" id="mh_cuti_bersama" value="1" class="rounded text-sky-600">
                <span class="font-bold">Cuti Bersama</span>
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeHolidayModal()" class="px-4 py-2 rounded-xl border border-slate-200 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-sky-600 text-white font-bold cursor-pointer">Simpan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const baseHolidayUrl = @json(url('/hrd/holidays'));
    function openHolidayModal(btn) {
        const h = JSON.parse(btn.dataset.holiday);
        document.getElementById('editHolidayForm').action = `${baseHolidayUrl}/${h.id}`;
        document.getElementById('mh_date').value = h.holiday_date;
        document.getElementById('mh_name').value = h.holiday_name;
        document.getElementById('mh_cuti_bersama').checked = Boolean(h.is_cuti_bersama);
        document.getElementById('editHolidayModal').classList.remove('hidden');
    }
    function closeHolidayModal() {
        document.getElementById('editHolidayModal').classList.add('hidden');
    }
</script>
@endpush
@endsection
