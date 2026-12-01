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

    // Inisialisasi skema HTTPS dan sinkronisasi nama akun admin bawaan
    public function boot(): void
    {
        // Paksa skema HTTPS jika aplikasi diakses melalui HTTPS / reverse proxy SSL
        // untuk mencegah error "Insecure download blocked" dan mixed-content di browser
        if (
            str_starts_with((string) config('app.url'), 'https://')
            || request()->isSecure()
            || strtolower((string) request()->header('X-Forwarded-Proto')) === 'https'
        ) {
            URL::forceScheme('https');
        }

        // Pastikan nama akun admin bawaan konsisten sebagai 'Admin'
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
                \App\Models\User::where('email', 'admin@workleave.test')
                    ->where('name', '!=', 'Admin')
                    ->update(['name' => 'Admin']);
            }
        } catch (\Throwable $e) {
            // Abaikan saat setup CLI atau migrasi
        }
    }
}
