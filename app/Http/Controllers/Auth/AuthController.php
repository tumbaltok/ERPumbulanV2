<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $emailNormalized = strtolower(trim((string) $request->input('email')));
        $throttleKey = 'login-attempt:' . $emailNormalized . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Terlalu banyak percobaan login yang gagal. Silakan coba lagi dalam {$seconds} detik.",
            ])->withInput($request->only('email'));
        }

        $credentials = [
            'email' => $emailNormalized,
            'password' => $request->input('password'),
            'is_active' => true,
        ];

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'email' => 'Kombinasi Email atau Kata Sandi salah, atau akun tidak aktif.',
        ])->withInput($request->only('email'));
    }

    public function showRegisterForm(): View
    {
        $daftarStasiun = Station::orderBy('type')->orderBy('name')->get();
        $daftarRole = Role::orderBy('id')->get();
        $daftarAtasan = User::with('role')
            ->whereHas('role', fn ($q) => $q->where('is_supervisor', true))
            ->orderBy('name')
            ->get();

        return view('auth.register', compact('daftarStasiun', 'daftarRole', 'daftarAtasan'));
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $signaturePath = null;

        if ($request->hasFile('signature')) {
            $signaturePath = $request->file('signature')->store('signatures', 'public');
        }

        try {
            DB::transaction(function () use ($validated, $signaturePath): void {
                $kuotaBerjalan = (int) ($validated['kuota_cuti_tahun_berjalan'] ?? 12);
                $sisaTahunLalu = (int) ($validated['sisa_cuti_tahun_lalu'] ?? 0);

                User::create([
                    'nip' => $validated['nip'] ?: null,
                    'name' => $validated['name'],
                    'email' => strtolower(trim((string) $validated['email'])),
                    'email_verified_at' => now(),
                    'password' => Hash::make($validated['password']),
                    'job_title' => $validated['job_title'],
                    'gender' => $validated['gender'],
                    'role_id' => $validated['role_id'],
                    'station_id' => $validated['station_id'],
                    'atasan_langsung_id' => $validated['atasan_langsung_id'] ?? null,
                    'atasan_dua_id' => $validated['atasan_dua_id'] ?? null,
                    'tmt_bekerja' => $validated['tmt_bekerja'] ?? null,
                    'sisa_cuti_tahun_lalu' => $sisaTahunLalu,
                    'kuota_cuti_tahun_berjalan' => $kuotaBerjalan,
                    'sisa_cuti_tahun_berjalan' => $kuotaBerjalan,
                    'signature' => $signaturePath,
                    'is_active' => true,
                ]);
            });
        } catch (\Throwable $e) {
            if ($signaturePath) {
                Storage::disk('public')->delete($signaturePath);
            }

            throw $e;
        }

        return redirect()->route('login')->with(
            'success',
            'Akun kepegawaian berhasil didaftarkan. Silakan masuk menggunakan email dan kata sandi Anda.'
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withHeaders([
            'Cache-Control' => 'no-cache, no-store, max-age=0, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => 'Sun, 02 Jan 1990 00:00:00 GMT',
        ]);
    }
}
