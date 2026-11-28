<?php

namespace Tests\Feature\Security;

/**
 * H1 - Acceso a citas ajenas (OWASP A01).
 */
class AppointmentAuthorizationTest extends SecurityTestCase
{
    public function test_paciente_ve_su_propia_cita_y_queda_registrado(): void
    {
        $patient = $this->makeUser('paciente');
        $doctor = $this->makeUser('doctor');
        $appointment = $this->makeAppointment($patient, $doctor);

        $this->actingWithTwoFactor($patient)->get("/miscitas/{$appointment->id}")->assertOk();

        $viewed = $this->securityEvents('appointment.viewed');
        $this->assertCount(1, $viewed);
        $this->assertSame($appointment->id, $viewed[0]['appointment_id']);
        $this->assertSame($patient->id, $viewed[0]['user_id']);
        $this->assertArrayHasKey('srcip', $viewed[0]);
        $this->assertStringNotContainsString('Dolor de cabeza', json_encode($viewed[0]), 'Los sintomas no deben registrarse');
    }

    public function test_paciente_no_puede_ver_cita_ajena(): void
    {
        $owner = $this->makeUser('paciente');
        $attacker = $this->makeUser('paciente');
        $appointment = $this->makeAppointment($owner, $this->makeUser('doctor'));

        $this->actingWithTwoFactor($attacker)->get("/miscitas/{$appointment->id}")->assertForbidden();

        $denied = $this->securityEvents('appointment.access_denied');
        $this->assertCount(1, $denied);
        $this->assertSame('view', $denied[0]['ability']);
        $this->assertSame($attacker->id, $denied[0]['user_id']);
        $this->assertSame('denied', $denied[0]['outcome']);
    }

    public function test_paciente_no_puede_cancelar_cita_ajena(): void
    {
        $owner = $this->makeUser('paciente');
        $attacker = $this->makeUser('paciente');
        $appointment = $this->makeAppointment($owner, $this->makeUser('doctor'));

        $this->actingWithTwoFactor($attacker)->post("/miscitas/{$appointment->id}/cancel")->assertForbidden();
        $this->actingWithTwoFactor($attacker)->get("/miscitas/{$appointment->id}/cancel")->assertForbidden();

        $this->assertSame('Reservada', $appointment->fresh()->status);
    }

    public function test_paciente_no_puede_confirmar_ni_su_propia_cita(): void
    {
        $patient = $this->makeUser('paciente');
        $appointment = $this->makeAppointment($patient, $this->makeUser('doctor'));

        $this->actingWithTwoFactor($patient)->post("/miscitas/{$appointment->id}/confirm")->assertForbidden();
        $this->assertSame('Reservada', $appointment->fresh()->status);
    }

    public function test_solo_el_medico_asignado_confirma(): void
    {
        $doctor = $this->makeUser('doctor');
        $otherDoctor = $this->makeUser('doctor');
        $appointment = $this->makeAppointment($this->makeUser('paciente'), $doctor);

        $this->actingWithTwoFactor($otherDoctor)->post("/miscitas/{$appointment->id}/confirm")->assertForbidden();
        $this->assertSame('Reservada', $appointment->fresh()->status);

        $this->actingWithTwoFactor($doctor)->post("/miscitas/{$appointment->id}/confirm")->assertRedirect('/miscitas');
        $this->assertSame('Confirmada', $appointment->fresh()->status);
        $this->assertCount(1, $this->securityEvents('appointment.confirmed'));
    }

    public function test_paciente_cancela_su_cita_y_queda_registrado(): void
    {
        $patient = $this->makeUser('paciente');
        $appointment = $this->makeAppointment($patient, $this->makeUser('doctor'));

        $this->actingWithTwoFactor($patient)->post("/miscitas/{$appointment->id}/cancel")->assertRedirect('/miscitas');

        $this->assertSame('Cancelada', $appointment->fresh()->status);
        $cancelled = $this->securityEvents('appointment.cancelled');
        $this->assertCount(1, $cancelled);
        $this->assertSame('Reservada', $cancelled[0]['previous_status']);
    }

    public function test_admin_puede_ver_cualquier_cita(): void
    {
        $admin = $this->makeUser('admin');
        $appointment = $this->makeAppointment($this->makeUser('paciente'), $this->makeUser('doctor'));

        $this->actingWithTwoFactor($admin)->get("/miscitas/{$appointment->id}")->assertOk();
    }
}
