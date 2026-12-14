<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SuperAdminOtp extends Command
{
    protected $signature = 'superadmin:otp
                            {email : Email akun Super Admin}
                            {--minutes=10 : Masa berlaku kode (menit)}
                            {--reset-password : Ganti kata sandi alih-alih membuat OTP}';

    protected $description = 'Pemulihan Super Admin: buat kode OTP login baru atau reset kata sandi (tanpa email).';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user || ! $user->isSuperAdmin()) {
            $this->error('Akun Super Admin dengan email tersebut tidak ditemukan.');

            return self::FAILURE;
        }

        if (! $user->isActive()) {
            $this->error('Akun ini nonaktif. Aktifkan dulu lewat database/tinker.');

            return self::FAILURE;
        }

        if ($this->option('reset-password')) {
            return $this->resetPassword($user);
        }

        $minutes = max(1, min(60, (int) $this->option('minutes')));

        $otp = OtpCode::generateFor($user, 'login');
        $otp->update(['expires_at' => now()->addMinutes($minutes)]);

        ActivityLog::record(
            'auth.otp_cli_generated',
            "Kode OTP login untuk {$user->name} dibuat lewat artisan (pemulihan).",
            $user,
            ['minutes' => $minutes]
        );

        $this->newLine();
        $this->info("Kode OTP untuk {$user->email}:");
        $this->line("   <fg=yellow;options=bold>{$otp->code}</>");
        $this->line("Berlaku {$minutes} menit. Login dengan kata sandi, lalu masukkan kode ini di halaman verifikasi.");
        $this->newLine();

        return self::SUCCESS;
    }

    private function resetPassword(User $user): int
    {
        $password = $this->secret('Kata sandi baru (min. 8 karakter)');

        if (! is_string($password) || mb_strlen($password) < 8) {
            $this->error('Kata sandi minimal 8 karakter.');

            return self::FAILURE;
        }

        if ($password !== $this->secret('Ulangi kata sandi baru')) {
            $this->error('Konfirmasi kata sandi tidak sama.');

            return self::FAILURE;
        }

        $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
        ])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        ActivityLog::record(
            'user.password_reset_cli',
            "Kata sandi {$user->name} direset lewat artisan (pemulihan, semua sesi lama dikeluarkan).",
            $user
        );

        $this->info('Kata sandi berhasil diganti dan semua sesi lama dikeluarkan.');

        return self::SUCCESS;
    }
}