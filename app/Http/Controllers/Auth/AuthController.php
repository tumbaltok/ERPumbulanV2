<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Role;
use App\Models\Station;
use App\Models\User;
use App\Services\ScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(protected ScheduleService $scheduleService)
    {
    }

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
        $daftarJobTitle = User::registerableJobTitles();

        return view('auth.register', compact('daftarStasiun', 'daftarJobTitle'));
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $karyawanRole = Role::where('slug', Role::SLUG_KARYAWAN)->firstOrFail();

        $scheduleType = $validated['schedule_type'];
        $normalWorkDays = null;
        $normalCheckIn = null;
        $normalCheckOut = null;
        $rosterStartDate = null;

        if ($scheduleType === User::SCHEDULE_NORMAL) {
            $normalWorkDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
            $normalCheckIn = '07:00:00';
            $normalCheckOut = '16:00:00';
        } else {
            $rosterStartDate = $this->scheduleService->resolveRosterAnchorDate(
                (string) $validated['current_shift_choice']
            );
        }

        DB::transaction(function () use (
            $validated,
            $karyawanRole,
            $scheduleType,
            $normalWorkDays,
            $normalCheckIn,
            $normalCheckOut,
            $rosterStartDate
        ): void {
            User::create([
                'nip' => ! empty($validated['nip']) ? $validated['nip'] : null,
                'name' => $validated['name'],
                'email' => strtolower(trim((string) $validated['email'])),
                'email_verified_at' => now(),
                'password' => Hash::make($validated['password']),
                'job_title' => $validated['job_title'],
                'gender' => $validated['gender'],
                'role_id' => $karyawanRole->id,
                'station_id' => $validated['station_id'],
                'tmt_bekerja' => null,
                'schedule_type' => $scheduleType,
                'normal_work_days' => $normalWorkDays,
                'normal_check_in' => $normalCheckIn,
                'normal_check_out' => $normalCheckOut,
                'roster_start_date' => $rosterStartDate,
                'sisa_cuti_tahun_lalu' => 0,
                'kuota_cuti_tahun_berjalan' => User::DEFAULT_ANNUAL_QUOTA,
                'sisa_cuti_tahun_berjalan' => User::DEFAULT_ANNUAL_QUOTA,
                'cuti_quota_year' => (int) now()->year,
                'is_active' => true,
            ]);
        });

        return redirect()->route('login')->with(
            'success',
            'Akun kepegawaian berhasil didaftarkan sebagai Karyawan dengan kuota cuti tahunan default 12 hari. Silakan masuk.'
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
