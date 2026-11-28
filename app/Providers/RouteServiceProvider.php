<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * Ruta a la que se redirige tras iniciar sesion.
     */
    public const HOME = '/home';

    public function boot(): void
    {
        $this->configureRateLimiting();

        // La API de Sanctum se elimino porque no la usaba ninguna vista
        // (reduccion de superficie de ataque).
        $this->routes(function () {
            Route::middleware('web')->group(base_path('routes/web.php'));
        });
    }

    protected function configureRateLimiting(): void
    {
        // Limite general para endpoints JSON internos usados por los formularios.
        RateLimiter::for('ajax', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Limite para consultas de citas: frena la enumeracion masiva.
        RateLimiter::for('appointments', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });
    }
}
