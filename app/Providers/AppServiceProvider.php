<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    // Registrasi service aplikasi jika diperlukan
    public function register(): void
    {
        //
    }

    // Inisialisasi skema HTTPS saat aplikasi berjalan di balik reverse proxy SSL (kecuali localhost)
    public function boot(): void
    {
        $host = strtolower((string) request()->getHost());
        $isLocalHost = in_array($host, ['127.0.0.1', 'localhost', '::1'], true);

        if (
            !$isLocalHost
            && (
                str_starts_with((string) config('app.url'), 'https://')
                || request()->isSecure()
                || strtolower((string) request()->header('X-Forwarded-Proto')) === 'https'
            )
        ) {
            URL::forceScheme('https');
        }
    }
}
