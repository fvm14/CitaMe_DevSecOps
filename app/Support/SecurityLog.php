<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Punto unico para registrar eventos de seguridad (hallazgo H2).
 *
 * Reglas del registro:
 * - Quien (user_id, user, role), que (event, outcome), desde donde (srcip,
 *   user_agent, method, path) y cuando (timestamp).
 * - Nunca se registran contrasenas, codigos 2FA ni los sintomas de la cita
 *   (datos sensibles segun la Ley N.° 29733).
 */
class SecurityLog
{
    /** Claves que jamas deben llegar al registro. */
    private const FORBIDDEN_KEYS = ['password', 'password_confirmation', 'code', 'otp', 'description', 'token', 'two_factor_secret'];

    public static function info(string $event, array $context = [], ?User $user = null): void
    {
        self::write('info', $event, $context, $user);
    }

    public static function notice(string $event, array $context = [], ?User $user = null): void
    {
        self::write('notice', $event, $context, $user);
    }

    public static function warning(string $event, array $context = [], ?User $user = null): void
    {
        self::write('warning', $event, $context, $user);
    }

    public static function critical(string $event, array $context = [], ?User $user = null): void
    {
        self::write('critical', $event, $context, $user);
    }

    private static function write(string $level, string $event, array $context, ?User $user): void
    {
        $user ??= auth()->user();
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        $base = [
            'outcome' => $context['outcome'] ?? 'success',
            'srcip' => $request?->ip(),
            'user_id' => $user?->id,
            'account' => $user?->email ?? ($context['account'] ?? null),
            'role' => $user?->role,
            'method' => $request?->method(),
            'path' => $request ? '/'.ltrim($request->path(), '/') : null,
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 200) : null,
            'session' => $request && $request->hasSession() ? substr(hash('sha256', $request->session()->getId()), 0, 16) : null,
        ];

        foreach (self::FORBIDDEN_KEYS as $key) {
            unset($context[$key]);
        }

        Log::channel('security')->log($level, $event, array_filter(
            array_merge($base, $context),
            fn ($value) => $value !== null
        ));
    }
}
