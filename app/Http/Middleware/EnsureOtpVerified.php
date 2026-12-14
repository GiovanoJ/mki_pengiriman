<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureOtpVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun Anda sedang nonaktif. Hubungi Super Admin.']);
        }

        if ($user && ! $user->isSuperAdmin()) {
            return $next($request);
        }

        if ($user && ! $request->session()->get('otp_verified')) {
            if ($this->hasValidRememberCookie($request, $user)) {
                $request->session()->put('otp_verified', true);
            } else {
                return redirect()->route('otp.verify.show');
            }
        }

        return $next($request);
    }

    protected function hasValidRememberCookie(Request $request, User $user): bool
    {
        $cookieValue = $request->cookie('otp_remember_' . $user->id);

        if (! $cookieValue || ! $user->remember_token) {
            return false;
        }

        return hash_equals(
            hash_hmac('sha256', $user->remember_token, config('app.key')),
            $cookieValue
        );
    }
}