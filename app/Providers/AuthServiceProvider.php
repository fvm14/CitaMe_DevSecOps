<?php

namespace App\Providers;

use App\Models\Appointment;
use App\Models\User;
use App\Policies\AppointmentPolicy;
use App\Support\SecurityLog;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Appointment::class => AppointmentPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        // Todo acceso denegado a una cita queda registrado (regla Wazuh 100120).
        Gate::after(function (?User $user, string $ability, ?bool $result, array $arguments) {
            $target = $arguments[0] ?? null;

            if ($result === false && $target instanceof Appointment) {
                SecurityLog::warning('appointment.access_denied', [
                    'outcome' => 'denied',
                    'ability' => $ability,
                    'appointment_id' => $target->id,
                    'appointment_patient_id' => $target->patient_id,
                    'appointment_doctor_id' => $target->doctor_id,
                ], $user);
            }
        });
    }
}
