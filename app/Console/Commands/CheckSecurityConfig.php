<?php

namespace App\Console\Commands;

use App\Support\SecurityLog;
use Illuminate\Console\Command;

/**
 * Verifica la configuracion insegura descrita en H5 y H6.
 * Se ejecuta en cada despliegue (deploy.sh) y en el pipeline.
 * Devuelve codigo 1 si encuentra algun problema, para cortar el despliegue.
 */
class CheckSecurityConfig extends Command
{
    protected $signature = 'security:check-config {--production : Aplica las reglas de produccion aunque APP_ENV sea otro}
                            {--connection= : Conexion de base de datos a revisar (por defecto la configurada)}';

    protected $description = 'Revisa APP_DEBUG, usuario de base de datos, APP_KEY filtrada, HTTPS y cookies';

    public function handle(): int
    {
        $production = $this->option('production') || app()->environment('production');
        $db = config('database.connections.'.($this->option('connection') ?: config('database.default')));
        $problems = [];

        $key = (string) config('app.key');
        if ($key === '') {
            $problems[] = 'APP_KEY esta vacia (php artisan key:generate).';
        } elseif (in_array(hash('sha256', $key), config('security.leaked_app_key_sha256'), true)) {
            $problems[] = 'APP_KEY coincide con la clave publicada en el historial de Git (H6). Genera una nueva.';
        }

        if ($production) {
            if (config('app.debug')) {
                $problems[] = 'APP_DEBUG=true en produccion (H5).';
            }
            if (($db['driver'] ?? null) === 'mysql') {
                if (($db['username'] ?? '') === 'root') {
                    $problems[] = 'La aplicacion se conecta a MySQL como root (H5). Usa un usuario con permisos minimos.';
                }
                if (($db['password'] ?? '') === '') {
                    $problems[] = 'La conexion a MySQL no tiene contrasena (H5).';
                }
            }
            if (! str_starts_with((string) config('app.url'), 'https://')) {
                $problems[] = 'APP_URL no usa https:// (Fase 1).';
            }
            if (! config('session.secure')) {
                $problems[] = 'SESSION_SECURE_COOKIE no esta en true.';
            }
            if (! config('security.two_factor.enforce')) {
                $problems[] = 'El segundo factor esta desactivado (TWO_FACTOR_ENFORCE=false).';
            }
        }

        if ($problems === []) {
            $this->info('Configuracion de seguridad OK.');

            return self::SUCCESS;
        }

        foreach ($problems as $problem) {
            $this->error('- '.$problem);
        }

        SecurityLog::critical('config.insecure', [
            'outcome' => 'failure',
            'problems' => count($problems),
            'details' => implode(' | ', $problems),
        ]);

        return self::FAILURE;
    }
}
