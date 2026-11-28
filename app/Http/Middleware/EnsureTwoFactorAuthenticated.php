<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige el segundo factor a los roles con mas privilegios (propuesta H3:
 * "pedir un segundo codigo al iniciar sesion").
 */
class EnsureTwoFactorAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! config('security.two_factor.enforce') || ! $user || ! $user->requiresTwoFactor()) {
            return $next($request);
        }

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('2fa.setup');
        }

        if (! $request->session()->get('two_factor_passed')) {
            return redirect()->route('2fa.challenge');
        }

        return $next($request);
    }
}
