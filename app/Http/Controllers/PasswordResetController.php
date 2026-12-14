<?php

namespace App\Http\Controllers;

use App\Mail\OtpMail;
use App\Models\ActivityLog;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public function showForgotForm()
    {
        return view('auth.forgot-password');
    }

    public function sendOtp(Request $request)
    {
        $validated = $request->validate(['email' => 'required|email']);

        $user = User::where('email', $validated['email'])->first();

        if ($user) {
            $key = 'password-reset-request:' . $user->id;

            if (! RateLimiter::tooManyAttempts($key, 5)) {
                RateLimiter::hit($key, 300);

                $otp = OtpCode::generateFor($user, 'password_reset');

                $actionUrl = route('password.reset.form', [
                    'email' => $user->email,
                ]);

                try {
                    Mail::to($user->email)->send(new OtpMail($otp->code, 'password_reset', $actionUrl));
                } catch (\Throwable $e) {
                    Log::error("Gagal mengirim OTP reset password ke {$user->email}: {$e->getMessage()}");
                }
            }
        }

        return back()->with('success', 'Jika email terdaftar, tautan dan kode OTP untuk ganti kata sandi telah dikirim. Kode berlaku selama 5 menit.');
    }

    public function showResetForm(Request $request)
    {
        $email = $request->query('email');

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Email tidak valid. Silakan mulai dari awal.']);
        }

        return view('auth.reset-password', [
            'email' => $email,
            'resetToken' => (string) Str::uuid(),
        ]);
    }

    public function reset(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'otp' => 'required|string|size:6',
            'password' => 'required|string|min:8|confirmed',
            'reset_token' => 'nullable|string',
        ]);

        $throttleKey = 'password-reset-attempt:' . strtolower($validated['email']);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);

            return back()->withErrors([
                'otp' => "Terlalu banyak percobaan salah. Coba lagi dalam {$minutes} menit.",
            ])->onlyInput('email', ['email' => $validated['email']]);
        }

        $resetToken = $validated['reset_token'] ?? (string) Str::uuid();
        $outcomeKey = 'password-reset-outcome:' . $resetToken;

        if ($cached = Cache::get($outcomeKey)) {
            return $this->respondFromOutcome($cached, $validated['email']);
        }

        $outcome = Cache::lock('password-reset-lock:' . $resetToken, 10)
            ->block(5, function () use ($validated, $outcomeKey) {
                if ($cached = Cache::get($outcomeKey)) {
                    return $cached;
                }

                $result = $this->processReset($validated);

                Cache::put($outcomeKey, $result, now()->addMinutes(2));

                return $result;
            });

        if ($outcome === 'success') {
            RateLimiter::clear($throttleKey);
        } else {
            RateLimiter::hit($throttleKey, 900);
        }

        return $this->respondFromOutcome($outcome, $validated['email']);
    }

    private function processReset(array $validated): string
    {
        $user = User::where('email', $validated['email'])->first();

        if (! $user) {
            return 'invalid';
        }

        return DB::transaction(function () use ($user, $validated) {
            $otpRecord = $user->otpCodes()
                ->where('purpose', 'password_reset')
                ->where('code', $validated['otp'])
                ->latest()
                ->lockForUpdate()
                ->first();

            if (! $otpRecord || $otpRecord->isUsed() || $otpRecord->isExpired()) {
                return 'invalid';
            }

            // Ganti password + putar remember_token (membatalkan cookie "ingat saya"
            // dan cookie "ingat OTP" Super Admin yang lama)
            $user->forceFill([
                'password' => Hash::make($validated['password']),
                'remember_token' => Str::random(60),
            ])->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }

            $otpRecord->markUsed();

            ActivityLog::record('user.password_reset', "{$user->name} mengganti kata sandi lewat OTP (semua sesi lama dikeluarkan).", $user);

            return 'success';
        });
    }

    private function respondFromOutcome(string $outcome, string $email)
    {
        if ($outcome === 'success') {
            session()->forget('errors');

            return redirect()->route('login')
                ->with('success', 'Kata sandi berhasil diganti. Silakan masuk dengan kata sandi baru Anda.');
        }

        session()->forget('success');

        return back()->withErrors([
            'otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa (berlaku 5 menit). Silakan minta kode baru.',
        ])->onlyInput('email', ['email' => $email]);
    }
}