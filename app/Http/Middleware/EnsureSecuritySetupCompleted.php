<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSecuritySetupCompleted
{
    /**
     * Pastikan akun telah menetapkan PIN keamanan 6 digit dan mengganti kata sandi awal
     * sebelum mengakses fitur portal ERP.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login');
        }

        $user->unsetRelation('userPin');

        if ($user->needsPinSetup()) {
            return redirect()->route('security.pin.show')->with(
                'info',
                'Sebagai langkah keamanan awal, silakan buat PIN keamanan 6 digit angka terlebih dahulu.'
            );
        }

        if ($user->needsInitialPasswordChange()) {
            return redirect()->route('security.password.show')->with(
                'info',
                'PIN keamanan sudah aktif. Silakan ganti kata sandi awal Anda dengan konfirmasi PIN.'
            );
        }

        return $next($request);
    }
}
