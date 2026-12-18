@extends('layouts.app')
@section('title', 'Manajemen Penempatan & Lokasi Kerja | HRD')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                <a href="{{ route('dashboard') }}" class="hover:text-sky-600">Dashboard</a>
                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                <span class="text-sky-600 font-bold">Penempatan Kerja</span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100">Manajemen Penempatan / Lokasi Kerja</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                Tambah cabang/kantor baru, perbarui lokasi yang berpindah, atau hapus lokasi kerja. Perubahan otomatis tersinkron ke <strong>Profil</strong> dan pengelolaan data karyawan.
            </p>
        </div>

        <a href="{{ route('hrd.karyawan.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:border-sky-300 text-xs font-bold text-slate-700 dark:text-slate-200 shadow-xs shrink-0">
            <i class="fa-solid fa-users-gear text-sky-600"></i>
            <span>Atur Penempatan Karyawan</span>
        </a>
    </div>

    {{-- Ringkasan Lokasi --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 shadow-xs">
            <span class="text-[11px] font-bold uppercase text-slate-400">Total Lokasi Kerja</span>
            <p class="text-2xl font-black text-slate-800 dark:text-slate-100 mt-1">{{ $summary['total'] }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-sky-200/80 dark:border-sky-800 shadow-xs">
            <span class="text-[11px] font-bold uppercase text-sky-600">Kantor</span>
            <p class="text-2xl font-black text-sky-600 mt-1">{{ $summary['kantor'] }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-emerald-200/80 dark:border-emerald-800 shadow-xs">
            <span class="text-[11px] font-bold uppercase text-emerald-600">Stasiun</span>
            <p class="text-2xl font-black text-emerald-600 mt-1">{{ $summary['stasiun'] }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-indigo-200/80 dark:border-indigo-800 shadow-xs">
            <span class="text-[11px] font-bold uppercase text-indigo-600">Total Karyawan</span>
            <p class="text-2xl font-black text-indigo-600 mt-1">{{ $summary['assigned_users'] }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Form Tambah Lokasi Baru --}}
        <div class="lg:col-span-4 bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 shadow-sm space-y-4">
            <h2 class="text-sm font-black text-slate-800 dark:text-slate-100 flex items-center gap-2">
                <i class="fa-solid fa-map-location-dot text-sky-600"></i>
                <span>Tambah Lokasi / Cabang Baru</span>
            </h2>

            <form action="{{ route('hrd.stations.store') }}" method="POST"
                  data-pin-confirm="true"
                  data-pin-title="Konfirmasi Tambah Lokasi Kerja"
                  data-pin-subtitle="Masukkan 6 digit PIN keamanan akun HRD Anda untuk menambahkan lokasi penempatan kerja baru."
                  class="space-y-4 text-xs">
                @csrf
                <div>
                    <label for="kode_stasiun" class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                        Kode Lokasi <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="kode_stasiun" id="kode_stasiun" required maxlength="30"
                           value="{{ old('kode_stasiun') }}"
                           placeholder="Contoh: MO_SBY(Management Office) / ST_Booster "
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 uppercase font-mono font-bold">
                </div>

                <div>
                    <label for="name" class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                        Nama Tempat Kerja <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="name" id="name" required maxlength="150"
                           value="{{ old('name') }}"
                           placeholder="Contoh: Kantor Ampera"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 font-semibold">
                </div>

                <div>
                    <label for="type" class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                        Kategori <span class="text-rose-500">*</span>
                    </label>
                    <select name="type" id="type" required
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 font-semibold">
                        @foreach($typeOptions as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}" @selected(old('type', 'kantor') === $typeKey)>{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="address" class="block font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                        Alamat Lengkap <span class="text-slate-400 font-normal">(Opsional)</span>
                    </label>
                    <textarea name="address" id="address" rows="2" maxlength="255"
                              placeholder="Alamat kantor, cabang, atau stasiun..."
                              class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">{{ old('address') }}</textarea>
                </div>

                <button type="submit"
                        class="w-full py-3 rounded-xl bg-gradient-to-r from-sky-600 to-cyan-600 hover:from-sky-700 hover:to-cyan-700 text-white font-bold shadow-sm cursor-pointer">
                    <i class="fa-solid fa-plus mr-1"></i> Tambah Penempatan Kerja
                </button>
            </form>
        </div>

        {{-- Daftar Penempatan Kerja --}}
        <div class="lg:col-span-8 bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
                <h2 class="text-sm font-black text-slate-800 dark:text-slate-100">Daftar Penempatan Kerja Aktif</h2>
                <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300">
                    Sinkron Otomatis Sistem
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-900/60 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100 dark:border-slate-700">
                            <th class="px-5 py-3.5">Kode &amp; Nama Lokasi</th>
                            <th class="px-5 py-3.5 text-center">Kategori</th>
                            <th class="px-5 py-3.5 text-center">Karyawan</th>
                            <th class="px-5 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @forelse($stations as $station)
                            @php
                                $badgeClass = match ($station->type) {
                                    'kantor' => 'bg-sky-50 text-sky-700 border-sky-200',
                                    'cabang' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'stasiun' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    default => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-700/30">
                                <td class="px-5 py-3.5">
                                    <span class="font-mono text-[11px] font-bold text-sky-600 block">{{ $station->kode_stasiun }}</span>
                                    <span class="font-bold text-slate-800 dark:text-slate-100 text-sm block">{{ $station->name }}</span>
                                    @if($station->address)
                                        <span class="text-[11px] text-slate-400 block mt-0.5">{{ $station->address }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $badgeClass }}">
                                        {{ $typeOptions[$station->type] ?? ucfirst($station->type) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    @if($station->users_count > 0)
                                        <a href="{{ route('hrd.karyawan.index', ['station_id' => $station->id]) }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-sky-50 text-slate-700 hover:text-sky-700 font-bold">
                                            <span>{{ $station->users_count }} Orang</span>
                                        </a>
                                    @else
                                        <span class="text-slate-400">0 Orang</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                data-station="{{ json_encode(['id' => $station->id, 'kode_stasiun' => $station->kode_stasiun, 'name' => $station->name, 'type' => $station->type, 'address' => $station->address]) }}"
                                                onclick="openStationModal(this)"
                                                class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold cursor-pointer">
                                            Edit
                                        </button>
                                        <form action="{{ route('hrd.stations.destroy', $station) }}" method="POST"
                                              data-pin-confirm="true"
                                              data-pin-tone="danger"
                                              data-pin-title="Konfirmasi Hapus Lokasi Kerja"
                                              data-pin-subtitle="Penempatan kerja {{ $station->name }} akan dihapus permanen. Masukkan 6 digit PIN keamanan HRD untuk melanjutkan.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-slate-400">
                                    Belum ada penempatan kerja terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal Edit Penempatan Kerja --}}
<div id="editStationModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-800 w-full max-w-md rounded-3xl border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
            <h3 class="text-sm font-black text-slate-800 dark:text-slate-100">Edit Penempatan / Lokasi Kerja</h3>
            <button type="button" onclick="closeStationModal()" class="text-slate-400 hover:text-rose-600 cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="editStationForm" method="POST"
              data-pin-confirm="true"
              data-pin-title="Konfirmasi Perubahan Lokasi Kerja"
              data-pin-subtitle="Masukkan 6 digit PIN keamanan akun HRD Anda untuk menyimpan perubahan lokasi kerja."
              class="p-6 space-y-4 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-bold mb-1">Kode Lokasi <span class="text-rose-500">*</span></label>
                <input type="text" name="kode_stasiun" id="ms_kode" required maxlength="30"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 uppercase font-mono font-bold">
            </div>
            <div>
                <label class="block font-bold mb-1">Nama Penempatan Kerja <span class="text-rose-500">*</span></label>
                <input type="text" name="name" id="ms_name" required maxlength="150"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 font-semibold">
            </div>
            <div>
                <label class="block font-bold mb-1">Kategori <span class="text-rose-500">*</span></label>
                <select name="type" id="ms_type" required
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 font-semibold">
                    @foreach($typeOptions as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold mb-1">Alamat Lengkap</label>
                <textarea name="address" id="ms_address" rows="2" maxlength="255"
                          class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeStationModal()" class="px-4 py-2 rounded-xl border border-slate-200 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-sky-600 text-white font-bold cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const baseStationUrl = @json(url('/hrd/stations'));
    function openStationModal(btn) {
        const s = JSON.parse(btn.dataset.station);
        document.getElementById('editStationForm').action = `${baseStationUrl}/${s.id}`;
        document.getElementById('ms_kode').value = s.kode_stasiun || '';
        document.getElementById('ms_name').value = s.name || '';
        document.getElementById('ms_type').value = s.type || 'kantor';
        document.getElementById('ms_address').value = s.address || '';
        document.getElementById('editStationModal').classList.remove('hidden');
    }
    function closeStationModal() {
        document.getElementById('editStationModal').classList.add('hidden');
    }
</script>
@endpush
@endsection
