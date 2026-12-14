<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtpCode extends Model
{
    protected $fillable = ['user_id', 'code', 'purpose', 'expires_at', 'used_at'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return now()->greaterThan($this->expires_at);
    }

    public function isUsed(): bool
    {
        return ! is_null($this->used_at);
    }

    public function markUsed(): void
    {
        $this->update(['used_at' => now()]);
    }

    /**
     * Generate kode OTP baru (6 digit, berlaku 5 menit) untuk user & tujuan
     * tertentu ('login' atau 'password_reset'). Kode lama yang masih aktif
     * untuk tujuan yang sama otomatis dianggap kedaluwarsa, supaya hanya
     * kode paling baru yang bisa dipakai.
     */
    public static function generateFor(User $user, string $purpose): self
    {
        $user->otpCodes()
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->update(['expires_at' => now()]);

        return static::create([
            'user_id' => $user->id,
            'code' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'purpose' => $purpose,
            'expires_at' => now()->addMinutes(5),
        ]);
    }
}
