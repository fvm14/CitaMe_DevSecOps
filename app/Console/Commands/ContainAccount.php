<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\PasswordGenerator;
use App\Support\SecurityLog;
use Illuminate\Console\Command;

/**
 * Playbook 1 (cuenta robada), pasos 3 y 5: nueva contrasena, cierre de las
 * otras sesiones (AuthenticateSession) y reinicio del segundo factor.
 */
class ContainAccount extends Command
{
    protected $signature = 'security:contain-account {email : Correo de la cuenta afectada}';

    protected $description = 'Cambia la contrasena, invalida sesiones y reinicia el 2FA de una cuenta comprometida';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No existe esa cuenta.');

            return self::FAILURE;
        }

        $password = PasswordGenerator::make(16);
        $user->forceFill([
            'password' => bcrypt($password),
            'remember_token' => null,
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        SecurityLog::warning('security.account_contained', [
            'target_user_id' => $user->id,
            'target_account' => $user->email,
        ]);

        $this->info("Cuenta contenida. Nueva contrasena temporal: {$password}");
        $this->line('Las sesiones abiertas quedan invalidas. Si el rol usa 2FA, debera configurarlo de nuevo.');

        return self::SUCCESS;
    }
}
