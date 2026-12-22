<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckAbility
{
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        /** @var User|null $user */
        $user = Auth::user();

        if (! $user || ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Akun Anda tidak aktif. Silakan hubungi administrator.');
        }

        $allowed = match ($ability) {
            'submit_cuti' => $user->canSubmitCuti(),
            'submit_car' => $user->canSubmitCar(),
            'submit_mpr' => $user->canSubmitMpr(),
            'review_cuti' => $user->canReviewCuti(),
            'review_car' => $user->canAccessCarReview(),
            'review_mpr' => $user->canReviewMpr(),
            'manage_schedule' => $user->canManageSchedule(),
            'manage_accounts' => $user->canManageAccounts(),
            'manage_traffic' => $user->canManageTraffic(),
            'view_reports' => $user->canViewReports(),
            default => false,
        };

        if (! $allowed) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Akses ditolak. Role akun Anda tidak memiliki wewenang untuk fitur ini.',
                ], 403);
            }

            abort(403, 'Akses ditolak: Role akun Anda tidak memiliki wewenang untuk mengakses halaman atau aksi ini.');
        }

        return $next($request);
    }
}
