<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Specialty;
use App\Models\User;
use App\Support\PasswordGenerator;
use Illuminate\Database\Seeder;

/**
 * Datos para la demostracion del laboratorio SecOps (scripts/simulate-attacks.sh).
 *
 *   medico.demo@citame.lab     medico con 2FA obligatorio
 *   paciente.victima@...       paciente con 10 citas (objetivo del acceso a citas ajenas)
 *   paciente.atacante@...      paciente con 40 citas propias (consulta excesiva)
 *
 * Las contrasenas se generan al azar y se muestran una sola vez.
 * Uso: php artisan db:seed --class=DemoLabSeeder --force
 */
class DemoLabSeeder extends Seeder
{
    public function run(): void
    {
        // getenv y no env(): con la configuracion en cache, env() devuelve null.
        if (app()->environment('production') && ! getenv('DEMO_LAB')) {
            $this->command?->error('DemoLabSeeder crea cuentas de prueba. En produccion requiere DEMO_LAB=1.');

            return;
        }

        $specialty = Specialty::firstOrCreate(['name' => 'Medicina general']);
        $domain = parse_url(config('app.url'), PHP_URL_HOST) ?: 'citame.lab';

        $doctor = $this->user('doctor', "medico.demo@{$domain}", 'Medico Demo');
        $doctor->specialties()->syncWithoutDetaching([$specialty->id]);
        $victim = $this->user('paciente', "paciente.victima@{$domain}", 'Paciente Victima');
        $attacker = $this->user('paciente', "paciente.atacante@{$domain}", 'Paciente Atacante');

        foreach ([[$victim, 10], [$attacker, 40]] as [$patient, $count]) {
            for ($i = 0; $i < $count; $i++) {
                (new Appointment())->forceFill([
                    'scheduled_date' => now()->addDays($i % 20 + 1)->toDateString(),
                    'scheduled_time' => sprintf('%02d:00:00', 8 + $i % 9),
                    'type' => 'Consulta',
                    'description' => 'Dato de prueba (no real)',
                    'doctor_id' => $doctor->id,
                    'patient_id' => $patient->id,
                    'specialty_id' => $specialty->id,
                    'status' => 'Reservada',
                ])->save();
            }
        }

        $ids = Appointment::where('patient_id', $victim->id)->pluck('id')->implode(',');
        $this->command?->info("IDs de citas de la victima: {$ids}");
    }

    private function user(string $role, string $email, string $name): User
    {
        $password = PasswordGenerator::make(16);
        $user = User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'password' => bcrypt($password),
            'identity_card' => (string) random_int(10000000, 99999999),
            'address' => 'Direccion de prueba 123',
            'phone' => '+51 9'.random_int(10000000, 99999999),
            'role' => $role,
        ]);
        $this->command?->warn("{$role}: {$email} / {$password}");

        return $user;
    }
}
