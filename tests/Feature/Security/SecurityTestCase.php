<?php

namespace Tests\Feature\Security;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ReadsSecurityLog;
use Tests\TestCase;

abstract class SecurityTestCase extends TestCase
{
    use RefreshDatabase, ReadsSecurityLog;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resetSecurityLog();
        DB::table('specialties')->insert(['id' => 1, 'name' => 'Medicina general', 'created_at' => now(), 'updated_at' => now()]);
    }

    protected function makeUser(string $role, array $attributes = []): User
    {
        return User::factory()->create(['role' => $role] + $attributes);
    }

    protected function makeAppointment(User $patient, User $doctor, string $status = 'Reservada'): Appointment
    {
        $appointment = new Appointment();
        $appointment->forceFill([
            'scheduled_date' => now()->addDay()->toDateString(),
            'scheduled_time' => '09:00:00',
            'type' => 'Consulta',
            'description' => 'Dolor de cabeza persistente',
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'specialty_id' => 1,
            'status' => $status,
        ])->save();

        return $appointment;
    }

    /** Simula un admin o medico que ya paso el segundo factor. */
    protected function actingWithTwoFactor(User $user): static
    {
        if ($user->requiresTwoFactor()) {
            $user->forceFill([
                'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
                'two_factor_confirmed_at' => now(),
            ])->save();
        }

        // Sesion limpia por usuario: AuthenticateSession invalida la sesion
        // si cambia el usuario (o su contrasena) dentro de la misma sesion.
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        return $this->actingAs($user)->withSession(['two_factor_passed' => true]);
    }
}
