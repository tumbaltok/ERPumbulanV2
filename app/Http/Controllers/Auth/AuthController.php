<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $nipNormalized = trim((string) $request->input('nip'));
        $throttleKey = 'login-attempt:' . strtolower($nipNormalized) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'nip' => "Terlalu banyak percobaan login yang gagal. Silakan coba lagi dalam {$seconds} detik.",
            ])->withInput($request->only('nip'));
        }

        $credentials = [
            'nip' => $nipNormalized,
            'password' => $request->input('password'),
            'is_active' => true,
        ];

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            /** @var User|null $authenticatedUser */
            $authenticatedUser = Auth::user()?->load('userPin');

            if ($authenticatedUser && $authenticatedUser->needsPinSetup()) {
                return redirect()->route('security.pin.show')->with(
                    'info',
                    'Sebagai langkah keamanan awal, silakan buat PIN keamanan 6 digit angka terlebih dahulu.'
                );
            }

            if ($authenticatedUser && $authenticatedUser->needsInitialPasswordChange()) {
                return redirect()->route('security.password.show')->with(
                    'info',
                    'PIN keamanan sudah aktif. Silakan ganti kata sandi awal Anda dengan konfirmasi PIN.'
                );
            }

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'nip' => 'Kombinasi NIP atau Kata Sandi salah, atau akun tidak aktif.',
        ])->withInput($request->only('nip'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari Portal ERP.');
    }
}
