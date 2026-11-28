<?php

namespace App\Listeners;

use App\Models\User;
use App\Support\SecurityLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Events\Dispatcher;

/**
 * Registra los eventos de autenticacion que el sistema original ignoraba.
 * Alimenta las reglas de Wazuh de fuerza bruta e ingreso sospechoso.
 */
class LogAuthenticationEvents
{
    public function handleLogin(Login $event): void
    {
        // Cada inicio de sesion exige volver a pasar el segundo factor.
        if (request()->hasSession()) {
            request()->session()->forget('two_factor_passed');
        }

        SecurityLog::info('auth.login.success', [], $event->user instanceof User ? $event->user : null);
    }

    public function handleFailed(Failed $event): void
    {
        SecurityLog::warning('auth.login.failed', [
            'outcome' => 'failure',
            'account' => mb_substr((string) ($event->credentials['email'] ?? ''), 0, 120),
            'user_exists' => $event->user !== null,
        ], null);
    }

    public function handleLockout(Lockout $event): void
    {
        SecurityLog::warning('auth.lockout', [
            'outcome' => 'blocked',
            'account' => mb_substr((string) $event->request->input('email', ''), 0, 120),
        ], null);
    }

    public function handleLogout(Logout $event): void
    {
        SecurityLog::info('auth.logout', [], $event->user instanceof User ? $event->user : null);
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        SecurityLog::notice('auth.password.reset', [], $event->user instanceof User ? $event->user : null);
    }

    public function handleRegistered(Registered $event): void
    {
        SecurityLog::info('auth.user.registered', [], $event->user instanceof User ? $event->user : null);
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'handleLogin',
            Failed::class => 'handleFailed',
            Lockout::class => 'handleLockout',
            Logout::class => 'handleLogout',
            PasswordReset::class => 'handlePasswordReset',
            Registered::class => 'handleRegistered',
        ];
    }
}
