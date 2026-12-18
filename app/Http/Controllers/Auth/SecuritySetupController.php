<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Security\InitialChangePasswordRequest;
use App\Http\Requests\Security\SetupPinRequest;
use App\Models\User;
use App\Services\SecurityPinService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SecuritySetupController extends Controller
{
    public function __construct(protected SecurityPinService $securityPinService)
    {
    }

    public function showPinSetup(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user()->load('userPin');

        if (! $user->needsPinSetup()) {
            return $user->needsInitialPasswordChange()
                ? redirect()->route('security.password.show')
                : redirect()->route('dashboard');
        }

        return view('auth.setup-pin', compact('user'));
    }

    public function storePinSetup(SetupPinRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user()->load('userPin');

        try {
            $this->securityPinService->setInitialPin($user, (string) $request->validated('pin'));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $user->refresh()->load('userPin');

        if ($user->needsInitialPasswordChange()) {
            return redirect()->route('security.password.show')->with(
                'success',
                'PIN keamanan 6 digit berhasil ditetapkan. Langkah selanjutnya: ganti kata sandi awal Anda dan konfirmasi dengan PIN.'
            );
        }

        return redirect()->route('dashboard')->with(
            'success',
            'PIN keamanan baru 6 digit berhasil disimpan.'
        );
    }

    public function showPasswordChange(): View|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user()->load('userPin');

        if ($user->needsPinSetup()) {
            return redirect()->route('security.pin.show');
        }

        if (! $user->needsInitialPasswordChange()) {
            return redirect()->route('dashboard');
        }

        return view('auth.change-initial-password', compact('user'));
    }

    public function storePasswordChange(InitialChangePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user()->load('userPin');

        if ($user->needsPinSetup()) {
            return redirect()->route('security.pin.show');
        }

        if (! $user->needsInitialPasswordChange()) {
            return redirect()->route('dashboard');
        }

        try {
            $this->securityPinService->completeInitialPasswordChange(
                $user,
                (string) $request->validated('security_pin'),
                (string) $request->validated('password')
            );
        } catch (DomainException $e) {
            return back()->withErrors(['security_pin' => $e->getMessage()])->withInput($request->except(['password', 'password_confirmation', 'security_pin']));
        }

        return redirect()->route('dashboard')->with(
            'success',
            'Selamat datang! PIN keamanan dan kata sandi baru Anda sudah aktif.'
        );
    }
}
