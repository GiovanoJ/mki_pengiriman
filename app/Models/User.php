<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'status'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime'];
    }

    public function isSuperAdmin(): bool { return $this->role === 'super_admin'; }
    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isSales(): bool { return $this->role === 'sales'; }
    public function isGudang(): bool { return $this->role === 'gudang'; }
    public function isPabrik(): bool { return $this->role === 'pabrik'; }
    public function isActive(): bool { return $this->status === 'active'; }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'super_admin' => 'Super Admin',
            'admin' => 'Admin',
            'sales' => 'Sales',
            'gudang' => 'Gudang',
            'pabrik' => 'Pabrik',
            default => ucfirst($this->role),
        };
    }


    public function initials(): string
    {
        $initials = Str::of($this->name)
            ->squish()
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : '?';
    }

    public function shipments()
    {
        return $this->hasMany(Shipment::class, 'sales_id');
    }

    public function notificationsApp()
    {
        return $this->hasMany(AppNotification::class)->latest();
    }

    public function otpCodes()
    {
        return $this->hasMany(OtpCode::class);
    }

    public function unreadNotificationsCount(): int
    {
        return $this->notificationsApp()->whereNull('read_at')->count();
    }
}