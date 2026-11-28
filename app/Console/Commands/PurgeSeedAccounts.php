<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\SecurityLog;
use Illuminate\Console\Command;

/**
 * Hallazgo H3: elimina de una base existente las cuentas creadas por el
 * seeder original, cuya contrasena era su propio correo.
 */
class PurgeSeedAccounts extends Command
{
    protected $signature = 'security:purge-seed-accounts {--force : No pedir confirmacion}';

    protected $description = 'Elimina las cuentas con credenciales predecibles del seeder original';

    public function handle(): int
    {
        $emails = config('security.legacy_seed_accounts');
        $users = User::whereIn('email', $emails)->get();

        if ($users->isEmpty()) {
            $this->info('No hay cuentas del seeder original.');

            return self::SUCCESS;
        }

        $this->table(['id', 'email', 'rol'], $users->map(fn ($u) => [$u->id, $u->email, $u->role]));

        if (! $this->option('force') && ! $this->confirm('Eliminar estas cuentas?')) {
            return self::FAILURE;
        }

        foreach ($users as $user) {
            $user->delete();
        }

        SecurityLog::warning('security.seed_accounts_purged', ['count' => $users->count()]);
        $this->info("Se eliminaron {$users->count()} cuentas.");

        return self::SUCCESS;
    }
}
