<?php

namespace App\Http\Controllers;

use App\Mail\OtpMail;
use App\Models\ActivityLog;
use App\Models\OtpCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    protected const MAX_ATTEMPTS = 7;
    protected const LOCKOUT_SECONDS = 900; // 15 menit

    public function showLogin()
    {
        return view('auth.login');
    }

    protected function throttleKey(Request $request): string
    {
        return Str::lower($request->input('email', '')) . '|' . $request->ip();
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $key = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            ActivityLog::record('auth.login_locked', "Login untuk email {$credentials['email']} ditolak karena akun terkunci sementara.", null, ['email' => $credentials['email']]);

            return back()->withErrors([
                'email' => "Terlalu banyak percobaan login yang gagal. Silakan coba lagi dalam {$minutes} menit.",
            ])->onlyInput('email');
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, self::LOCKOUT_SECONDS);
            $remaining = RateLimiter::remaining($key, self::MAX_ATTEMPTS);

            ActivityLog::record('auth.login_failed', "Percobaan login gagal untuk email {$credentials['email']} (sisa percobaan: {$remaining}).", null, ['email' => $credentials['email'], 'remaining' => $remaining]);

            if ($remaining <= 0) {
                return back()->withErrors([
                    'email' => 'Percobaan login gagal sudah mencapai batas maksimal (7 kali). Akun dikunci sementara selama 15 menit.',
                ])->onlyInput('email');
            }

            return back()->withErrors([
                'email' => "Email atau kata sandi salah. Sisa percobaan Anda: {$remaining} kali lagi sebelum dikunci selama 15 menit.",
            ])->onlyInput('email');
        }

        $user = Auth::user();

        if (! $user->isActive()) {
            ActivityLog::record('auth.login_blocked', "{$user->name} mencoba login tetapi akunnya nonaktif.", $user);

            Auth::logout();
            return back()->withErrors(['email' => 'Akun Anda sedang nonaktif. Hubungi Super Admin.']);
        }

        RateLimiter::clear($key);

        $request->session()->regenerate();

        ActivityLog::record('auth.login', "{$user->name} ({$user->roleLabel()}) berhasil login.", $user, ['remember' => $request->boolean('remember')]);

        if (! $user->isSuperAdmin()) {
            return redirect()->intended(route('dashboard'));
        }

        $request->session()->put('otp_verified', false);

        $request->session()->put('login_remember', $request->boolean('remember'));

        $otp = OtpCode::generateFor($user, 'login');

        // FIX: error pengiriman tidak lagi ditelan. Kalau SMTP gagal, user
        // diarahkan ke halaman OTP dengan pesan error yang jelas (bukan
        // dibiarkan menunggu email yang tidak pernah datang).
        try {
            Mail::to($user->email)->send(new OtpMail($otp->code, 'login'));
        } catch (\Throwable $e) {
            Log::error("Gagal mengirim OTP login ke {$user->email}: {$e->getMessage()}");

            ActivityLog::record(
                'auth.otp_send_failed',
                "Email OTP login ke {$user->email} gagal dikirim.",
                $user,
                ['error' => Str::limit($e->getMessage(), 300)]
            );

            return redirect()->route('otp.verify.show')->withErrors([
                'code' => 'Kode OTP GAGAL dikirim ke email Anda (masalah pengiriman email di server). '
                    . 'Coba klik "Kirim ulang kode OTP". Jika tetap gagal, minta pengelola server menjalankan '
                    . 'perintah pemulihan: php artisan superadmin:otp ' . $user->email,
            ]);
        }

        return redirect()->route('otp.verify.show');
    }

    public function logout(Request $request)
    {
        $user = Auth::user();

        if ($user) {
            ActivityLog::record('auth.logout', "{$user->name} ({$user->roleLabel()}) logout.", $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($user) {
            Cookie::queue(Cookie::forget('otp_remember_' . $user->id));
        }

        return redirect()->route('login');
    }
}