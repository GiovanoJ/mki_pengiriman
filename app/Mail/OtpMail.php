<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $code,
        public string $purpose, // 'login' atau 'password_reset'
        public ?string $actionUrl = null,
    ) {}

    public function build(): self
    {
        $subject = $this->purpose === 'password_reset'
            ? 'Kode OTP Ganti Kata Sandi'
            : 'Kode OTP Verifikasi Login';

        return $this->subject($subject)
            ->view('emails.otp')
            ->with([
                'code' => $this->code,
                'purpose' => $this->purpose,
                'actionUrl' => $this->actionUrl,
            ]);
    }
}
