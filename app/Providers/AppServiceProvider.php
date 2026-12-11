<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            $host = request()->getHost();

            // Saat diakses dari domain publik / Cloudflare Tunnel (bukan localhost),
            // abaikan public/hot agar CSS & JS selalu dimuat dari public/build/ via HTTPS.
            if (! in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
                Vite::useHotFile(storage_path('framework/vite-hot-disabled'));
            }
        }
    }
}
