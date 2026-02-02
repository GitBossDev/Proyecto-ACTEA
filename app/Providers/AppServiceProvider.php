<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        // Confiar en los proxies (Traefik/Coolify)
        // No forzar scheme aquí, dejar que TrustProxies maneje esto
        
        // Solo forzar HTTPS si APP_URL explícitamente es https Y no estamos en local
        if (!$this->app->environment('local') && str_starts_with(config('app.url'), 'https://')) {
            // Verificar que el request realmente viene por HTTPS
            if (request()->header('X-Forwarded-Proto') === 'https') {
                URL::forceScheme('https');
            }
        }
    }
}
