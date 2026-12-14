<?php

namespace App\Providers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {

    }

    public function boot(): void
    {
        if (! $this->app->isProduction()) {
            return;
        }

        URL::forceScheme('https');

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            Log::critical('MAIL_MAILER masih "' . config('mail.default') . '" di production: OTP & email notifikasi TIDAK terkirim.');
        }

        if (config('app.debug')) {
            Log::critical('APP_DEBUG=true di production: detail error & konfigurasi bisa bocor.');
        }
    }
}