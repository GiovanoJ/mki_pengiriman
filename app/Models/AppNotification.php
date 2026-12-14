<?php

namespace App\Models;

use App\Mail\AppNotificationMail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AppNotification extends Model
{
    protected $fillable = ['user_id', 'title', 'body', 'url', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function user() { return $this->belongsTo(User::class); }

    public static function send(User $user, string $title, string $body, ?string $url = null): self
    {
        $notification = static::create([
            'user_id' => $user->id,
            'title' => $title,
            'body' => $body,
            'url' => $url,
        ]);

        if ($user->email) {
            try {

                Mail::to($user->email)->queue(new AppNotificationMail($title, $body, $url));
            } catch (\Throwable $e) {
                Log::error("Gagal memasukkan email notifikasi ke antrian untuk {$user->email}: {$e->getMessage()}");
            }
        }

        return $notification;
    }

    public function markRead(): void
    {
        if (! $this->read_at) {
            $this->update(['read_at' => now()]);
        }
    }
}