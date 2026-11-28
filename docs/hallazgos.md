# Hallazgos y correcciones

Cada hallazgo del Capítulo 3 tiene una corrección en el código o en la infraestructura y una forma de comprobarla. Las comprobaciones automáticas corren en el pipeline (`.github/workflows/devsecops.yml`) y en cada despliegue (`infra/citame-server/deploy.sh`).

| N.° | Hallazgo | Corrección | Dónde | Cómo se comprueba |
|---|---|---|---|---|
| H1 | Acceso a citas ajenas (A01) | `AppointmentPolicy` en ver, cancelar y confirmar; todo acceso denegado se registra | `app/Policies/AppointmentPolicy.php`, `AppointmentController` | `AppointmentAuthorizationTest` (7 pruebas), reglas 100120 y 100121 |
| H2 | Sin registro de eventos (A09) | Canal `security` en JSON: inicios de sesión, fallos, bloqueos, 2FA, acciones sobre citas, auditoría de usuarios | `app/Support/SecurityLog.php`, `app/Listeners`, `app/Observers` | `AuthenticationLoggingTest`, el agente Wazuh lee `storage/logs/security.log` |
| H3 | Contraseñas predecibles (A07) | Seeder sin contraseñas predecibles, política de contraseñas (12+ caracteres), segundo factor TOTP para admin y médico, comando de purga | `database/seeders/UsersTableSeeder.php`, `TwoFactorController`, `security:purge-seed-accounts` | `ConfigurationTest`, `TwoFactorTest`, regla 100112 |
| H4 | Laravel 8 sin soporte (A03) | Actualización a Laravel 12 sobre PHP 8.3; se quitaron dependencias sin uso; revisión semanal con composer audit, Trivy y Dependabot | `composer.json`, `.github/dependabot.yml` | Job `sca` del pipeline, puerta 1 de `deploy.sh` |
| H5 | Configuración insegura (A02) | `.env.example` con `APP_DEBUG=false` y usuario `citame_app`; MySQL solo en localhost; comando `security:check-config` | `.env.example`, `infra/citame-server/mysql/` | `ConfigurationTest`, puerta 3 de `deploy.sh`, regla 100150 |
| H6 | Clave en el historial (A02) | APP_KEY nueva en cada instalación; la clave publicada queda en una lista de rechazo; gitleaks en pre-commit y en el pipeline | `config/security.php`, `.gitleaks.toml`, `scripts/hooks/pre-commit` | Job `secrets` del pipeline, paso "APP_KEY filtrada" del job `tests` |

## Hallazgos adicionales encontrados durante la implementación

Al levantar la aplicación en Linux aparecieron dos fallas que el informe no menciona, ambas corregidas:

1. Las rutas usaban `admin\` y `doctor\` en minúscula mientras las carpetas son `Admin` y `Doctor`. En Windows funciona, pero en Linux (sistema de archivos sensible a mayúsculas) los controladores no cargan.
2. El menú del rol `paciente` buscaba `menu/paciente.blade.php`, pero el archivo se llamaba `pacient.blade.php`, por lo que la vista de los pacientes fallaba con error 500.

Además, el CRUD de médicos y pacientes no validaba la contraseña ni que el correo fuera único. Ahora aplica la misma política de contraseñas.

## H6: qué hacer con el historial de Git

La clave publicada no se puede borrar del historial del repositorio original, porque es público y otras personas ya lo clonaron. Por eso la medida principal es **rotarla**: cada instalación genera una APP_KEY nueva (`php artisan key:generate`) y `security:check-config` rechaza la clave antigua. Si el grupo publica su propia copia y quiere limpiar el historial, puede hacerlo con `git filter-repo --path .env --invert-paths` y forzar el push; en ese caso hay que retirar la lista de commits permitidos de `.gitleaks.toml`.
