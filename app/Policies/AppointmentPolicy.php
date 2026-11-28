<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

/**
 * Correccion del hallazgo H1 (OWASP A01 Broken Access Control).
 *
 * Antes, cualquier usuario autenticado podia ver, cancelar o confirmar
 * cualquier cita cambiando el identificador en la URL (/miscitas/{id}).
 * Ahora cada accion comprueba que la cita pertenece al usuario.
 */
class AppointmentPolicy
{
    private function isOwner(User $user, Appointment $appointment): bool
    {
        return (int) $appointment->patient_id === (int) $user->id
            || (int) $appointment->doctor_id === (int) $user->id;
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $user->role === 'admin' || $this->isOwner($user, $appointment);
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        return $user->role === 'admin' || $this->isOwner($user, $appointment);
    }

    /** Solo el medico asignado o un administrador confirman. */
    public function confirm(User $user, Appointment $appointment): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'doctor' && (int) $appointment->doctor_id === (int) $user->id);
    }
}
