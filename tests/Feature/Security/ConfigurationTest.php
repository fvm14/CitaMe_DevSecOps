<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Database\Seeders\UsersTableSeeder;
use Illuminate\Support\Facades\Hash;

/**
 * H3, H5 y H6 - credenciales iniciales, configuracion insegura y clave filtrada.
 */
class ConfigurationTest extends SecurityTestCase
{
    public function test_check_config_detecta_debug_y_root_en_produccion(): void
    {
        config([
            'app.debug' => true,
            'app.url' => 'http://citame.lab',
            'database.connections.mysql.username' => 'root',
            'database.connections.mysql.password' => '',
        ]);

        $this->artisan('security:check-config', ['--production' => true, '--connection' => 'mysql'])
            ->expectsOutputToContain('APP_DEBUG=true')
            ->expectsOutputToContain('root')
            ->assertExitCode(1);

        $this->assertNotEmpty($this->securityEvents('config.insecure'));
    }

    public function test_check_config_detecta_la_app_key_filtrada(): void
    {
        config(['app.key' => 'base64:SZ9GXm9sVMS2y1xRxzIk/F1xwJyY/ey5rFAECgQdZs0=']);

        $this->artisan('security:check-config')
            ->expectsOutputToContain('historial de Git')
            ->assertExitCode(1);
    }

    public function test_check_config_pasa_con_configuracion_segura(): void
    {
        config([
            'app.debug' => false,
            'app.url' => 'https://citame.lab',
            'session.secure' => true,
            'database.connections.mysql.username' => 'citame_app',
            'database.connections.mysql.password' => 'una-clave-larga',
        ]);

        $this->artisan('security:check-config', ['--production' => true, '--connection' => 'mysql'])->assertExitCode(0);
    }

    public function test_seeder_no_crea_cuentas_con_contrasena_predecible(): void
    {
        $this->seed(UsersTableSeeder::class);

        foreach (config('security.legacy_seed_accounts') as $email) {
            $this->assertDatabaseMissing('users', ['email' => $email]);
        }

        foreach (User::whereIn('role', ['admin', 'doctor', 'paciente'])->take(5)->get() as $user) {
            $this->assertFalse(Hash::check($user->email, $user->password), "La contrasena de {$user->email} es su correo");
        }
    }

    public function test_purga_cuentas_del_seeder_original(): void
    {
        $this->makeUser('admin', ['email' => 'ulloadeifheltsteven@gmail.com']);

        $this->artisan('security:purge-seed-accounts', ['--force' => true])->assertExitCode(0);

        $this->assertDatabaseMissing('users', ['email' => 'ulloadeifheltsteven@gmail.com']);
    }

    public function test_cabeceras_de_seguridad(): void
    {
        $this->get('/login')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_politica_de_contrasenas_en_registro(): void
    {
        $this->post('/register', [
            'name' => 'Paciente Nuevo',
            'email' => 'nuevo@citame.test',
            'password' => 'nuevo@citame.test',
            'password_confirmation' => 'nuevo@citame.test',
        ])->assertSessionHasErrors('password');
    }

    public function test_contener_cuenta_cambia_clave_y_reinicia_2fa(): void
    {
        $doctor = $this->makeUser('doctor', ['password' => bcrypt('Vieja#Clave2026')]);
        $doctor->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();

        $this->artisan('security:contain-account', ['email' => $doctor->email])->assertExitCode(0);

        $doctor->refresh();
        $this->assertFalse(Hash::check('Vieja#Clave2026', $doctor->password));
        $this->assertFalse($doctor->hasTwoFactorEnabled());
        $this->assertNotEmpty($this->securityEvents('security.account_contained'));
    }
}
