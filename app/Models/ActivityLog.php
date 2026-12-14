<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'description', 'meta', 'ip_address'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function user() { return $this->belongsTo(User::class); }
    public function subject() { return $this->morphTo(); }


    public static function record(string $action, string $description, ?Model $subject = null, array $meta = []): self
    {
        return static::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject?->id,
            'description' => $description,
            'meta' => $meta,
            'ip_address' => request()->ip(),
        ]);
    }

    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByRole($query, string $role)
    {
        return $query->whereHas('user', fn ($q) => $q->where('role', $role));
    }

    public function scopeVisibleTo($query, User $viewer)
    {
        if ($viewer->isSuperAdmin()) {
            return $query;
        }

        // Hanya Super Admin yang memantau OTP & percobaan login gagal/terkunci
        $query->whereNotIn('action', ['auth.otp_verified', 'auth.login_failed', 'auth.login_locked']);

        if (! $viewer->isAdmin()) {
            return $query->where('user_id', $viewer->id);
        }

        return $query->where(function ($q) {
            $q->whereDoesntHave('user', fn ($u) => $u->where('role', 'super_admin'))
                ->orWhereNull('user_id');
        });
    }
}