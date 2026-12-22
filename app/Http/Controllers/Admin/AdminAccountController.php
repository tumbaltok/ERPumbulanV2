<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAccountRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\SecurityPinService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminAccountController extends Controller
{
    public function __construct(protected SecurityPinService $securityPinService) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $roleFilter = (string) $request->query('role_id', 'all');
        $activeFilter = (string) $request->query('is_active', 'all');

        $query = User::with(['role', 'station', 'userPin'])->orderBy('name');

        if ($search !== '') {
            $query->searchIdentity($search);
        }

        if ($roleFilter !== 'all' && $roleFilter !== '') {
            $query->where('role_id', (int) $roleFilter);
        }

        if ($activeFilter === '1' || $activeFilter === '0') {
            $query->where('is_active', $activeFilter === '1');
        }

        $karyawans = $query->get();
        $roles = Role::orderBy('id')->get();

        $stats = [
            'total' => $karyawans->count(),
            'active' => $karyawans->where('is_active', true)->count(),
            'pin_configured' => $karyawans->filter(fn (User $u) => $u->hasPinConfigured())->count(),
            'must_change_password' => $karyawans->filter(fn (User $u) => $u->needsInitialPasswordChange())->count(),
        ];

        return view('admin.accounts.index', compact(
            'karyawans',
            'roles',
            'stats',
            'search',
            'roleFilter',
            'activeFilter'
        ));
    }

    public function update(UpdateAccountRequest $request, User $karyawan): RedirectResponse
    {
        $validated = $request->validated();
        $targetRole = Role::findOrFail($validated['role_id']);
        $isActive = $request->has('is_active') ? $request->boolean('is_active') : $karyawan->is_active;

        if ((int) $karyawan->id === (int) Auth::id()) {
            if (! $targetRole->is_super_admin) {
                return back()->with('error', 'Anda tidak dapat menurunkan role Administrator (Role 4) dari akun yang sedang Anda gunakan.');
            }
            if (! $isActive) {
                return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }
        }

        $karyawan->update([
            'name' => trim((string) $validated['name']),
            'nik' => trim((string) $validated['nik']),
            'gender' => $validated['gender'],
            'role_id' => $targetRole->id,
            'is_active' => $isActive,
        ]);

        return back()->with('success', "Pengaturan akun, role ({$targetRole->role_name}), dan status {$karyawan->name} berhasil diperbarui.");
    }

    public function resetPin(Request $request, User $karyawan): RedirectResponse
    {
        $validated = $request->validate([
            'new_pin' => ['required', 'string', 'digits:6'],
        ], [
            'new_pin.required' => 'PIN baru 6 digit wajib diisi.',
            'new_pin.digits' => 'PIN baru harus terdiri dari tepat 6 digit angka (0–9).',
        ]);

        $this->securityPinService->resetPinByAdmin($karyawan, (string) $validated['new_pin']);

        return back()->with(
            'success',
            "PIN keamanan baru (6 digit) untuk {$karyawan->name} (NIK: {$karyawan->nik}) berhasil disimpan."
        );
    }

    public function resetPassword(Request $request, User $karyawan): RedirectResponse
    {
        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:8', 'max:255'],
        ], [
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.min' => 'Password baru minimal 8 karakter.',
        ]);

        $this->securityPinService->resetPasswordByAdmin($karyawan, (string) $validated['new_password'], Auth::id());

        return back()->with(
            'success',
            "Password baru untuk {$karyawan->name} (NIK: {$karyawan->nik}) berhasil disimpan."
        );
    }

    public function resetPasswordAndPin(Request $request, User $karyawan): RedirectResponse
    {
        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:8', 'max:255'],
            'new_pin' => ['required', 'string', 'digits:6'],
        ], [
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.min' => 'Password baru minimal 8 karakter.',
            'new_pin.required' => 'PIN baru 6 digit wajib diisi.',
            'new_pin.digits' => 'PIN baru harus terdiri dari tepat 6 digit angka (0–9).',
        ]);

        $this->securityPinService->resetPasswordAndPinByAdmin(
            $karyawan,
            (string) $validated['new_password'],
            (string) $validated['new_pin'],
            Auth::id()
        );

        return back()->with(
            'success',
            "Password baru dan PIN keamanan 6 digit baru untuk {$karyawan->name} (NIK: {$karyawan->nik}) berhasil disimpan."
        );
    }
}
