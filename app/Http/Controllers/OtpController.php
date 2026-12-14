<?php

namespace App\Http\Controllers;

use App\Mail\OtpMail;
use App\Models\ActivityLog;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class OtpController extends Controller
{
    private const OTP_REMEMBER_MINUTES = 60 * 24 * 365 * 5; // 5 tahun

    public function show(Request $request)
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->isSuperAdmin()) {
            return redirect()->route('dashboard');
        }

        if ($request->session()->get('otp_verified')) {
            return redirect()->intended(route('dashboard'));
        }

        $latest = $user->otpCodes()
            ->where('purpose', 'login')
            ->whereNull('used_at')
            ->latest()
            ->first();

        return view('otp.verify', [
            'email' => $user->email,
            'expiresAt' => $latest?->expires_at,
        ]);
    }

    public function verify(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 403);

        if (! $user->isSuperAdmin()) {
            return redirect()->route('dashboard');
        }

        if ($request->session()->get('otp_verified')) {
            return redirect()->intended(route('dashboard'));
        }

        $validated = $request->validate([
            'code' => 'required|string|size:6',
        ]);

        $key = 'otp-verify:' . $user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withErrors([
                'code' => "Terlalu banyak percobaan salah. Coba lagi dalam {$minutes} menit.",
            ]);
        }

        $otp = $user->otpCodes()
            ->where('purpose', 'login')
            ->whereNull('used_at')
            ->latest()
            ->first();

        if (! $otp || $otp->isExpired()) {
            RateLimiter::hit($key, 900);

            return back()->withErrors([
                'code' => 'Kode OTP sudah kedaluwarsa (berlaku 5 menit). Silakan minta kode baru.',
            ]);
        }

        if ($otp->code !== $validated['code']) {
            RateLimiter::hit($key, 900);

            return back()->withErrors([
                'code' => 'Kode OTP salah. Silakan periksa kembali email Anda.',
            ]);
        }

        RateLimiter::clear($key);
        $otp->markUsed();

        $request->session()->put('otp_verified', true);

        if ($request->session()->pull('login_remember')) {
            $this->rememberOtpVerification($user);
        }

        ActivityLog::record('auth.otp_verified', "{$user->name} berhasil verifikasi OTP login.", $user);

        return redirect()->intended(route('dashboard'));
    }

    public function resend(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 403);

        if (! $user->isSuperAdmin()) {
            return redirect()->route('dashboard');
        }

        $key = 'otp-resend:' . $user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withErrors([
                'code' => "Terlalu sering meminta kode baru. Coba lagi dalam {$minutes} menit.",
            ]);
        }
        RateLimiter::hit($key, 300);

        $otp = OtpCode::generateFor($user, 'login');

        // FIX: jangan tampilkan "kode terkirim" kalau pengiriman email gagal.
        try {
            Mail::to($user->email)->send(new OtpMail($otp->code, 'login'));
        } catch (\Throwable $e) {
            Log::error("Gagal mengirim OTP login ke {$user->email}: {$e->getMessage()}");

            ActivityLog::record(
                'auth.otp_send_failed',
                "Email OTP login (kirim ulang) ke {$user->email} gagal dikirim.",
                $user,
                ['error' => Str::limit($e->getMessage(), 300)]
            );

            return back()->withErrors([
                'code' => 'Kode OTP GAGAL dikirim (masalah pengiriman email di server). '
                    . 'Coba lagi beberapa saat, atau minta pengelola server menjalankan perintah pemulihan: '
                    . 'php artisan superadmin:otp ' . $user->email,
            ]);
        }

        return back()->with('success', 'Kode OTP baru telah dikirim ke email Anda. Berlaku selama 5 menit.');
    }

    private function rememberOtpVerification(User $user): void
    {
        if (! $user->remember_token) {
            return;
        }

        Cookie::queue(
            'otp_remember_' . $user->id,
            hash_hmac('sha256', $user->remember_token, config('app.key')),
            self::OTP_REMEMBER_MINUTES
        );
    }
}