<?php

namespace App\Http\Middleware;

use App\Services\SecurityPinService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class VerifySecurityPin
{
    public function __construct(protected SecurityPinService $securityPinService)
    {
    }

    /**
     * Memastikan tindakan sensitif menyertakan PIN keamanan 6 digit yang valid.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login');
        }

        $pin = trim((string) $request->input('security_pin', ''));

        if ($pin === '') {
            throw ValidationException::withMessages([
                'security_pin' => 'PIN keamanan 6 digit wajib dimasukkan untuk konfirmasi tindakan ini.',
            ]);
        }

        if (! preg_match('/^\d{6}$/', $pin)) {
            throw ValidationException::withMessages([
                'security_pin' => 'PIN keamanan harus berupa tepat 6 digit angka.',
            ]);
        }

        $result = $this->securityPinService->verify($user, $pin);

        if (! $result['valid']) {
            throw ValidationException::withMessages([
                'security_pin' => $result['message'] ?? 'PIN keamanan tidak valid.',
            ]);
        }

        return $next($request);
    }
}
