<?php

namespace Tests\Feature\Security;

/**
 * H2 - Registro de eventos de autenticacion (OWASP A09).
 */
class AuthenticationLoggingTest extends SecurityTestCase
{
    public function test_login_fallido_se_registra_sin_la_contrasena(): void
    {
        $user = $this->makeUser('paciente', ['email' => 'ana@citame.test']);

        $this->post('/login', ['email' => 'ana@citame.test', 'password' => 'ClaveIncorrecta#123'], ['REMOTE_ADDR' => '10.0.0.66']);

        $failed = $this->securityEvents('auth.login.failed');
        $this->assertCount(1, $failed);
        $this->assertSame('ana@citame.test', $failed[0]['account']);
        $this->assertSame('10.0.0.66', $failed[0]['srcip']);
        $this->assertSame('failure', $failed[0]['outcome']);
        $this->assertTrue($failed[0]['user_exists']);
        $this->assertStringNotContainsString('ClaveIncorrecta', file_get_contents($this->securityLogPath()));
    }

    public function test_login_exitoso_se_registra(): void
    {
        $user = $this->makeUser('paciente', ['password' => bcrypt('Correcta#2026xyz')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'Correcta#2026xyz'])->assertRedirect('/home');

        $success = $this->securityEvents('auth.login.success');
        $this->assertCount(1, $success);
        $this->assertSame($user->id, $success[0]['user_id']);
        $this->assertSame('paciente', $success[0]['role']);
    }

    public function test_bloqueo_por_intentos_se_registra(): void
    {
        $this->makeUser('paciente', ['email' => 'victima@citame.test']);

        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => 'victima@citame.test', 'password' => "mala-{$i}"]);
        }

        $this->assertCount(5, $this->securityEvents('auth.login.failed'));
        $this->assertNotEmpty($this->securityEvents('auth.lockout'));
    }

    public function test_cada_linea_es_json_valido_con_campos_minimos(): void
    {
        $this->post('/login', ['email' => 'nadie@citame.test', 'password' => 'x']);

        foreach ($this->securityEvents() as $event) {
            foreach (['timestamp', 'app', 'event', 'severity', 'outcome', 'srcip'] as $field) {
                $this->assertArrayHasKey($field, $event);
            }
            $this->assertSame('citame', $event['app']);
        }
    }

    public function test_cambios_de_usuarios_se_auditan_sin_valores(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingWithTwoFactor($admin);

        $patient = $this->makeUser('paciente');
        $patient->update(['password' => bcrypt('Otra#Clave2026')]);
        $patient->delete();

        $this->assertNotEmpty($this->securityEvents('admin.user.created'));
        $changed = $this->securityEvents('admin.user.password_changed');
        $this->assertNotEmpty($changed);
        $this->assertStringNotContainsString('$2y$', json_encode($changed));
        $this->assertNotEmpty($this->securityEvents('admin.user.deleted'));
    }
}
