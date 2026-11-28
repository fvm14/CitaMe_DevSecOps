<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.bootstrap-4');

        // Politica de contrasenas (H3): minimo 12 caracteres con mayusculas,
        // minusculas, numeros y simbolos. Se aplica en registro y en el CRUD
        // de medicos y pacientes.
        Password::defaults(fn () => Password::min(12)->mixedCase()->numbers()->symbols());

        // En produccion todas las URL se generan con https (Fase 1: HTTPS).
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
