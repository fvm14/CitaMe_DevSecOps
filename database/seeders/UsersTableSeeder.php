<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\PasswordGenerator;
use Illuminate\Database\Seeder;

/**
 * Correccion del hallazgo H3.
 *
 * El seeder original creaba un administrador, un medico y un paciente cuya
 * contrasena era su propio correo. Ahora:
 *  - En produccion solo se crea el administrador inicial, con el correo y la
 *    contrasena definidos en variables de entorno (SEED_ADMIN_EMAIL y
 *    SEED_ADMIN_PASSWORD). Si no hay contrasena, se genera una aleatoria y se
 *    muestra una sola vez en consola.
 *  - Las cuentas de demostracion (medico, paciente y 50 pacientes falsos)
 *    solo se crean en local o testing, siempre con contrasenas aleatorias.
 */
class UsersTableSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = env('SEED_ADMIN_EMAIL', 'admin@citame.test');
        $adminPassword = env('SEED_ADMIN_PASSWORD') ?: PasswordGenerator::make(20);

        User::create([
            'name' => 'Administrador CitaMe',
            'email' => $adminEmail,
            'email_verified_at' => now(),
            'password' => bcrypt($adminPassword),
            'identity_card' => '00000000',
            'address' => 'Sede principal',
            'phone' => '+51 000000000',
            'role' => 'admin',
        ]);

        $this->report('admin', $adminEmail, env('SEED_ADMIN_PASSWORD') ? null : $adminPassword);

        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        foreach ([['doctor', 'medico@citame.test', 'Medico Demo'], ['paciente', 'paciente@citame.test', 'Paciente Demo']] as [$role, $email, $name]) {
            $password = PasswordGenerator::make(16);
            User::create([
                'name' => $name,
                'email' => $email,
                'email_verified_at' => now(),
                'password' => bcrypt($password),
                'identity_card' => (string) random_int(10000000, 99999999),
                'address' => 'Direccion de prueba 123',
                'phone' => '+51 9'.random_int(10000000, 99999999),
                'role' => $role,
            ]);
            $this->report($role, $email, $password);
        }

        User::factory()->count(50)->state(['role' => 'paciente'])->create();
    }

    private function report(string $role, string $email, ?string $password): void
    {
        if (! $this->command) {
            return;
        }

        $this->command->warn($password
            ? "Cuenta {$role}: {$email} / contrasena generada: {$password} (guardala ahora, no se vuelve a mostrar)"
            : "Cuenta {$role}: {$email} / contrasena tomada de SEED_ADMIN_PASSWORD");
    }
}
