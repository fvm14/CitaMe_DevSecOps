<?php

namespace App\Providers;

use App\Listeners\LogAuthenticationEvents;
use App\Models\User;
use App\Observers\UserAuditObserver;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [];

    /** Registro de eventos de autenticacion (H2). */
    protected $subscribe = [
        LogAuthenticationEvents::class,
    ];

    public function boot(): void
    {
        User::observe(UserAuditObserver::class);
    }

    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
