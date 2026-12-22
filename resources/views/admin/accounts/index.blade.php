@extends('layouts.app')
@section('title', 'Settingan Akun Karyawan | Administrator')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                <a href="{{ route('dashboard') }}" class="hover:text-sky-600">Dashboard</a>
                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                <span class="text-amber-600 font-bold">Settingan Akun Karyawan</span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100">Settingan Akun, Role &amp; Reset Keamanan Karyawan</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                Halaman khusus Administrator (Role 4) untuk mengatur Role (1, 2, 3.1 HRD, 3.2 Finance, 3.3 Procurement, 4), identitas akun, serta Reset PIN &amp; Password.
            </p>
        </div>

        <a href="{{ route('admin.traffic.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:border-violet-300 text-xs font-bold text-slate-700 dark:text-slate-200 shadow-xs shrink-0">
            <i class="fa-solid fa-diagram-project text-violet-600"></i>
            <span>Pengaturan Alur Traffic</span>
        </a>
    </div>

    {{-- Statistik Akun --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 shadow-xs">
            <span class="text-[11px] font-bold uppercase text-slate-400">Total Akun</span>
            <p class="text-2xl font-black text-slate-800 dark:text-slate-100 mt-1">{{ $stats['total'] }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-emerald-200/80 dark:border-emerald-800 shadow-xs">
            <span class="text-[11px] font-bold uppercase text-emerald-600">Akun Aktif</span>
            <p class="text-2xl font-black text-emerald-600 mt-1">{{ $stats['active'] }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-sky-200/80 dark:border-sky-800 shadow-xs">
            <span class="text-[11px] font-bold uppercase text-sky-600">PIN Terpasang</span>
            <p class="text-2xl font-black text-sky-600 mt-1">{{ $stats['pin_configured'] }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-amber-200/80 dark:border-amber-800 shadow-xs">
            <span class="text-[11px] font-bold uppercase text-amber-600">Wajib Ganti Password</span>
            <p class="text-2xl font-black text-amber-600 mt-1">{{ $stats['must_change_password'] }}</p>
        </div>
    </div>

    {{-- Filter --}}
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-4 shadow-xs">
        <form action="{{ route('admin.accounts.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, NIK, jabatan..."
                   class="px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100">
            <select name="role_id" class="px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100">
                <option value="all">Semua Role</option>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}" {{ (string) $roleFilter === (string) $role->id ? 'selected' : '' }}>{{ $role->role_name }}</option>
                @endforeach
            </select>
            <select name="is_active" class="px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100">
                <option value="all">Semua Status Akun</option>
                <option value="1" {{ $activeFilter === '1' ? 'selected' : '' }}>Aktif</option>
                <option value="0" {{ $activeFilter === '0' ? 'selected' : '' }}>Nonaktif</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold cursor-pointer">
                    <i class="fa-solid fa-filter mr-1"></i> Filter
                </button>
                <a href="{{ route('admin.accounts.index') }}" class="px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tabel Akun --}}
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-900/60 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100 dark:border-slate-700">
                        <th class="px-5 py-4">Karyawan</th>
                        <th class="px-5 py-4">Role Hak Akses</th>
                        <th class="px-5 py-4">Status Keamanan</th>
                        <th class="px-5 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                    @forelse($karyawans as $emp)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-700/30">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <x-user-avatar :user="$emp" size="md" />
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-extrabold text-slate-800 dark:text-slate-100">{{ $emp->name }}</span>
                                            @if($emp->id === auth()->id())
                                                <span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-700 text-[10px] font-bold">Akun Anda</span>
                                            @endif
                                            @if(! $emp->is_active)
                                                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">Nonaktif</span>
                                            @endif
                                        </div>
                                        <span class="text-[11px] text-slate-500 block font-mono">NIK: {{ $emp->nik }}</span>
                                        <span class="text-[11px] text-slate-400 block">{{ $emp->display_job_title ?: '-' }} • {{ $emp->station->name ?? '-' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-block px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 font-bold border border-amber-200 dark:border-amber-800">
                                    {{ $emp->role->role_name ?? 'Karyawan' }}
                                </span>
                                <span class="block text-[10px] text-slate-400 mt-1">Level {{ $emp->role->level ?? '1' }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @if($emp->hasPinConfigured())
                                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-bold">PIN Aktif</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-700 text-[10px] font-bold">Belum Set PIN</span>
                                    @endif
                                    @if($emp->userPin?->must_change_password)
                                        <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">Wajib Ganti Password</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-bold">Password Aktif</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                <button type="button"
                                        data-emp="{{ json_encode($emp->only(['id', 'name', 'nik', 'gender', 'role_id', 'is_active'])) }}"
                                        onclick="openAccountModal(this)"
                                        class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold inline-flex items-center gap-1.5 shadow-xs cursor-pointer">
                                    <i class="fa-solid fa-user-gear"></i>
                                    <span>Atur Akun &amp; Reset</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-slate-400">
                                Tidak ada data akun yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Settingan Akun & Reset Keamanan --}}
<div id="accountModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-800 w-full max-w-2xl rounded-3xl border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden max-h-[92vh] flex flex-col">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
            <div>
                <h3 class="text-base font-black text-slate-800 dark:text-slate-100" id="modalAccTitle">Settingan Akun Karyawan</h3>
                <p class="text-xs text-slate-500">Atur identitas akun, Role hak akses, serta Reset PIN &amp; Password</p>
            </div>
            <button type="button" onclick="closeAccountModal()" class="text-slate-400 hover:text-rose-600 p-2 rounded-xl cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <div class="p-6 space-y-6 overflow-y-auto text-xs">
            <form id="editAccountForm" method="POST"
                  data-pin-confirm="true"
                  data-pin-title="Konfirmasi Perubahan Akun & Role"
                  data-pin-subtitle="Masukkan 6 digit PIN keamanan Administrator Anda untuk menyimpan perubahan akun dan role karyawan."
                  class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Nama Lengkap</label>
                        <input type="text" name="name" id="a_name" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">NIK (Nomor Induk Karyawan)</label>
                        <input type="text" name="nik" id="a_nik" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Jenis Kelamin</label>
                        <select name="gender" id="a_gender" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-200 mb-1">Role Hak Akses</label>
                        <select name="role_id" id="a_role_id" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 font-bold">
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->role_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" id="a_is_active" value="1" class="rounded text-amber-600">
                    <label for="a_is_active" class="font-bold text-slate-700 dark:text-slate-200">Akun Karyawan Aktif</label>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-700">
                    <button type="button" onclick="closeAccountModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 font-bold cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold cursor-pointer">Simpan Akun &amp; Role</button>
                </div>
            </form>

            {{-- Panel Pemulihan Akses: Reset PIN / Reset Password / Reset Password & PIN --}}
            <div id="resetAccessSection" class="pt-5 border-t-2 border-dashed border-slate-200 dark:border-slate-700 space-y-4">
                <div>
                    <h4 class="font-black text-slate-800 dark:text-slate-100 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-shield-halved text-amber-500"></i>
                        <span>Reset Akses Akun (Lupa PIN / Password)</span>
                    </h4>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        Khusus Administrator (Role 4). Riwayat Cuti, CAR &amp; MPR tetap aman.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <button type="button"
                            onclick="openResetAccessMode('pin')"
                            class="px-3.5 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 font-bold flex items-center justify-center gap-1.5 transition cursor-pointer">
                        <i class="fa-solid fa-key"></i>
                        <span>Reset PIN</span>
                    </button>
                    <button type="button"
                            onclick="openResetAccessMode('password')"
                            class="px-3.5 py-2.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-300 font-bold flex items-center justify-center gap-1.5 transition cursor-pointer">
                        <i class="fa-solid fa-lock-open"></i>
                        <span>Reset Password</span>
                    </button>
                    <button type="button"
                            onclick="openResetAccessMode('both')"
                            class="px-3.5 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-300 font-bold flex items-center justify-center gap-1.5 transition cursor-pointer">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>Reset Password &amp; PIN</span>
                    </button>
                </div>

                <form id="resetAccessForm" method="POST"
                      data-pin-confirm="true"
                      data-pin-tone="danger"
                      class="hidden p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-700 space-y-3.5">
                    @csrf

                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h5 id="resetPanelTitle" class="font-extrabold text-slate-800 dark:text-slate-100 text-xs"></h5>
                            <p id="resetPanelDesc" class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5"></p>
                        </div>
                        <button type="button" onclick="closeResetAccessPanel()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer" title="Tutup">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <div id="resetNewPasswordGroup" class="hidden space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="r_new_password" class="block font-bold text-slate-700 dark:text-slate-200">Password Baru User (Min. 8 Karakter)</label>
                            <button type="button"
                                    onclick="document.getElementById('r_new_password').value = 'umbulan123'"
                                    class="text-[10px] font-bold text-sky-600 hover:underline cursor-pointer">
                                Isi Default: umbulan123
                            </button>
                        </div>
                        <div class="relative">
                            <input type="password" name="new_password" id="r_new_password" minlength="8" autocomplete="new-password"
                                   placeholder="Masukkan password baru untuk user"
                                   class="w-full px-3 py-2.5 pr-10 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <button type="button" onclick="toggleInputEye('r_new_password', 'r_new_password_eye')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-sky-600 cursor-pointer">
                                <i id="r_new_password_eye" class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div id="resetNewPinGroup" class="hidden space-y-1.5">
                        <label for="r_new_pin" class="block font-bold text-slate-700 dark:text-slate-200">PIN Baru User (6 Digit Angka)</label>
                        <div class="relative">
                            <input type="password" name="new_pin" id="r_new_pin" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="new-password"
                                   placeholder="Contoh: 123456"
                                   oninput="this.value = this.value.replace(/\D+/g, '').slice(0, 6)"
                                   class="w-full px-3 py-2.5 pr-10 font-mono tracking-[0.3em] rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <button type="button" onclick="toggleInputEye('r_new_pin', 'r_new_pin_eye')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-sky-600 cursor-pointer">
                                <i id="r_new_pin_eye" class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" onclick="closeResetAccessPanel()" class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold inline-flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-check"></i>
                            <span>Simpan Reset Akses</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const baseAccountUpdateUrl = @json(url('/admin/akun-karyawan'));
    let activeModalAccount = null;

    function toggleInputEye(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        if (!input || !icon) return;
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'fa-solid fa-eye-slash';
        } else {
            input.type = 'password';
            icon.className = 'fa-solid fa-eye';
        }
    }

    function closeResetAccessPanel() {
        const form = document.getElementById('resetAccessForm');
        const pwdGroup = document.getElementById('resetNewPasswordGroup');
        const pinGroup = document.getElementById('resetNewPinGroup');
        const pwdInput = document.getElementById('r_new_password');
        const pinInput = document.getElementById('r_new_pin');

        form.classList.add('hidden');
        pwdGroup.classList.add('hidden');
        pinGroup.classList.add('hidden');
        pwdInput.disabled = true;
        pwdInput.required = false;
        pwdInput.value = '';
        pinInput.disabled = true;
        pinInput.required = false;
        pinInput.value = '';
    }

    function openResetAccessMode(mode) {
        if (!activeModalAccount) return;

        const form = document.getElementById('resetAccessForm');
        const pwdGroup = document.getElementById('resetNewPasswordGroup');
        const pinGroup = document.getElementById('resetNewPinGroup');
        const pwdInput = document.getElementById('r_new_password');
        const pinInput = document.getElementById('r_new_pin');
        const titleEl = document.getElementById('resetPanelTitle');
        const descEl = document.getElementById('resetPanelDesc');
        const emp = activeModalAccount;

        pwdInput.value = '';
        pinInput.value = '';
        pwdInput.type = 'password';
        pinInput.type = 'password';
        document.getElementById('r_new_password_eye').className = 'fa-solid fa-eye';
        document.getElementById('r_new_pin_eye').className = 'fa-solid fa-eye';

        if (mode === 'pin') {
            form.action = `${baseAccountUpdateUrl}/${emp.id}/reset-pin`;
            form.dataset.pinTitle = 'Konfirmasi Reset PIN Karyawan';
            form.dataset.pinSubtitle = `PIN baru akan langsung berlaku untuk ${emp.name} (NIK: ${emp.nik}).`;
            titleEl.textContent = '1. Reset PIN Baru (User Lupa PIN)';
            descEl.textContent = 'Masukkan 6 digit PIN baru untuk user.';
            pwdGroup.classList.add('hidden');
            pwdInput.disabled = true;
            pwdInput.required = false;
            pinGroup.classList.remove('hidden');
            pinInput.disabled = false;
            pinInput.required = true;
        } else if (mode === 'password') {
            form.action = `${baseAccountUpdateUrl}/${emp.id}/reset-password`;
            form.dataset.pinTitle = 'Konfirmasi Reset Password Karyawan';
            form.dataset.pinSubtitle = `Password baru akan langsung berlaku untuk ${emp.name} (NIK: ${emp.nik}).`;
            titleEl.textContent = '2. Reset Password Baru (User Lupa Password)';
            descEl.textContent = 'Masukkan password baru untuk user.';
            pwdGroup.classList.remove('hidden');
            pwdInput.disabled = false;
            pwdInput.required = true;
            pinGroup.classList.add('hidden');
            pinInput.disabled = true;
            pinInput.required = false;
        } else {
            form.action = `${baseAccountUpdateUrl}/${emp.id}/reset-password-pin`;
            form.dataset.pinTitle = 'Konfirmasi Reset Password & PIN Karyawan';
            form.dataset.pinSubtitle = `Password baru dan PIN baru untuk ${emp.name} (NIK: ${emp.nik}) akan langsung diaktifkan.`;
            titleEl.textContent = '3. Reset Password & PIN Baru';
            descEl.textContent = 'Masukkan password baru dan PIN 6 digit baru untuk user.';
            pwdGroup.classList.remove('hidden');
            pwdInput.disabled = false;
            pwdInput.required = true;
            pinGroup.classList.remove('hidden');
            pinInput.disabled = false;
            pinInput.required = true;
        }

        form.classList.remove('hidden');
        form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function openAccountModal(btn) {
        const emp = JSON.parse(btn.dataset.emp);
        activeModalAccount = emp;
        document.getElementById('modalAccTitle').textContent = 'Settingan Akun: ' + emp.name;
        document.getElementById('editAccountForm').action = `${baseAccountUpdateUrl}/${emp.id}`;
        document.getElementById('a_name').value = emp.name || '';
        document.getElementById('a_nik').value = emp.nik || '';
        document.getElementById('a_gender').value = emp.gender || 'Laki-laki';
        document.getElementById('a_role_id').value = emp.role_id || '';
        document.getElementById('a_is_active').checked = Boolean(emp.is_active);
        closeResetAccessPanel();
        document.getElementById('accountModal').classList.remove('hidden');
    }

    function closeAccountModal() {
        closeResetAccessPanel();
        activeModalAccount = null;
        document.getElementById('accountModal').classList.add('hidden');
    }
</script>
@endpush
@endsection
