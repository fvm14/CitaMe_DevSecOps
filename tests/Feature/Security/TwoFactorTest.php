<?php

namespace Tests\Feature\Security;

use PragmaRX\Google2FA\Google2FA;

/**
 * H3 - Segundo codigo al iniciar sesion para cuentas con mas permisos.
 */
class TwoFactorTest extends SecurityTestCase
{
    public function test_admin_sin_2fa_es_enviado_a_configurarlo(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get('/home')->assertRedirect(route('2fa.setup'));
        $this->actingAs($admin)->get('/medicos')->assertRedirect(route('2fa.setup'));
    }

    public function test_admin_activa_2fa_con_codigo_valido(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get(route('2fa.setup'))->assertOk()->assertSee('<svg', false);
        $secret = session('two_factor_pending_secret');
        $code = (new Google2FA())->getCurrentOtp($secret);

        $this->actingAs($admin)->post(route('2fa.enable'), ['code' => $code])->assertRedirect('/home');

        $this->assertTrue($admin->fresh()->hasTwoFactorEnabled());
        $this->assertNotSame($secret, $admin->fresh()->getRawOriginal('two_factor_secret'), 'El secreto debe guardarse cifrado');
        $this->assertNotEmpty($this->securityEvents('auth.2fa.enabled'));
    }

    public function test_medico_con_2fa_debe_pasar_el_desafio(): void
    {
        $doctor = $this->makeUser('doctor');
        $secret = (new Google2FA())->generateSecretKey(32);
        $doctor->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();

        $this->actingAs($doctor)->get('/horario')->assertRedirect(route('2fa.challenge'));

        $this->actingAs($doctor)->post(route('2fa.verify'), ['code' => '000000']);
        $this->assertNotEmpty($this->securityEvents('auth.2fa.failed'));

        $code = (new Google2FA())->getCurrentOtp($secret);
        $this->actingAs($doctor)->post(route('2fa.verify'), ['code' => $code])->assertRedirect('/home');
        $this->assertTrue(session('two_factor_passed'));
    }

    public function test_paciente_no_necesita_2fa(): void
    {
        $patient = $this->makeUser('paciente');

        $this->actingAs($patient)->get('/miscitas')->assertOk();
    }
}
