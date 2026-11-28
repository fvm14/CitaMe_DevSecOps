# CitaMe SecOps

Implementación de la propuesta del **Grupo 03 (DevOps, Universidad de Lima)** sobre [CitaMe](https://github.com/StevenU21/CitaMe), un sistema web de citas médicas en Laravel. El repositorio contiene la aplicación corregida y todo lo necesario para levantar el laboratorio en una laptop: dos máquinas virtuales, Wazuh con reglas propias, un pipeline DevSecOps, playbooks de respuesta y un script para simular los ataques en la exposición.

| Fase | Qué se implementó | Dónde |
|---|---|---|
| 1. Corregir y reforzar | H1, H3, H4, H5 y H6 corregidos; Laravel 12; HTTPS; MySQL solo local con permisos mínimos; SSH con llaves; firewall; 2FA para admin y médico | `app/`, `infra/citame-server/` |
| 2. Registrar lo importante | H2: eventos de seguridad en JSON (quién, qué, desde qué IP, cuándo), sin contraseñas ni síntomas | `app/Support/SecurityLog.php` |
| 3. Centralizar y vigilar | Wazuh todo en uno, agente con configuración centralizada, 26 reglas, avisos por correo, vigilancia de archivos | `infra/wazuh-server/` |
| 4. Responder y aprender | Bloqueo automático de fuerza bruta y tráfico anormal, 3 playbooks, roles, indicadores | `docs/` |
| DevSecOps | pre-commit, gitleaks, composer audit, Trivy, SBOM, PHPUnit, SonarQube, ZAP, puertas en el despliegue | `.github/workflows/`, `scripts/` |

Detalle de cada hallazgo y cómo se comprueba: [`docs/hallazgos.md`](docs/hallazgos.md).

## Arquitectura del laboratorio

```
 Laptop (192.168.56.1)                       red privada 192.168.56.0/24
 ├─ navegador ──── https://citame.lab ─────► VM citame 192.168.56.10  (2 vCPU, 4 GB)
 │                                            Apache (solo HTTPS) · PHP 8.3 · Laravel 12
 │                                            MySQL (127.0.0.1) · UFW · agente Wazuh
 │                                                     │ registros por 1514/TLS
 │                                                     ▼          ▲ bloqueo de IP (firewall-drop)
 └─ navegador ──── https://wazuh.lab ──────► VM wazuh  192.168.56.20  (4 vCPU, 8 GB)
                                              manager (reglas) · indexer · dashboard · Postfix
```

## Requisitos

- Laptop con al menos 16 GB de RAM (el laboratorio usa 12 GB) y unos 80 GB libres en disco.
- [VirtualBox 7](https://www.virtualbox.org/) y [Vagrant 2.4+](https://developer.hashicorp.com/vagrant/install). En Windows, si tienes Hyper-V o WSL2 activos, VirtualBox funciona más lento; VMware Workstation con el plugin `vagrant-vmware-desktop` también sirve.
- Git. En Windows, clona con `git config --global core.autocrlf input` para que los scripts mantengan saltos de línea LF (el archivo `.gitattributes` ya lo fuerza).
- Conexión a internet durante la instalación (paquetes de Ubuntu, Composer y Wazuh).

## Implementación paso a paso

### 1. Levantar el servidor de monitoreo (unos 15 minutos)

```bash
cd infra
vagrant up wazuh
vagrant ssh wazuh -c "sudo grep -A1 \"'admin'\" /root/wazuh-passwords.txt"
```

Prueba las reglas antes de seguir. Debe terminar con `0 con falla`:

```bash
vagrant ssh wazuh -c "sudo bash /opt/citame-src/infra/wazuh-server/tests/run-logtest.sh"
```

### 2. Levantar CitaMe (unos 10 minutos)

```bash
vagrant up citame
vagrant ssh citame -c "sudo cat /root/citame-secrets.env"   # contraseña del admin inicial
```

El despliegue se detiene solo si falla `composer audit`, alguna prueba de seguridad o `security:check-config`.

### 3. Nombres en la laptop

Agrega al archivo hosts (`C:\Windows\System32\drivers\etc\hosts` como administrador, o `/etc/hosts`):

```
192.168.56.10  citame.lab
192.168.56.20  wazuh.lab
```

Abre `https://citame.lab`. El certificado es autofirmado, así que el navegador mostrará una advertencia que debes aceptar. Entra con `admin@citame.lab` y la contraseña del paso 2. Al ser administrador, te pedirá configurar el segundo factor: escanea el QR con Google Authenticator, Microsoft Authenticator o Aegis.

Abre `https://wazuh.lab` con el usuario `admin`. En **Agents** debe aparecer `citame` activo en el grupo `citame`.

### 4. Datos para la demostración

```bash
vagrant ssh citame -c "cd /var/www/citame && sudo -u www-data DEMO_LAB=1 php artisan db:seed --class=DemoLabSeeder --force"
```

Guarda las contraseñas que se muestran y los IDs de las citas de la víctima.

### 5. Simular los ataques (desde la laptop, en Git Bash o una terminal)

```bash
export ATTACKER_EMAIL=paciente.atacante@citame.lab ATTACKER_PASSWORD='<contraseña del paso 4>'
export VICTIM_IDS="1 2 3 4 5 6"

bash scripts/simulate-attacks.sh legacy      # regla 100112
bash scripts/simulate-attacks.sh idor        # 100120 y 100121 (todas las respuestas en 403)
bash scripts/simulate-attacks.sh exfil       # 100131
bash scripts/simulate-attacks.sh web         # 100180
bash scripts/simulate-attacks.sh suspicious  # 100109 y 100111
bash scripts/simulate-attacks.sh brute       # 100110 y bloqueo de tu IP por 10 minutos
```

Para mostrar la vigilancia de archivos, modifica el `.env` y mira la alerta 100170:

```bash
vagrant ssh citame -c "echo '# prueba FIM' | sudo tee -a /var/www/citame/.env"
```

En el dashboard: **Threat Hunting**, con el filtro `rule.groups: citame`. Los avisos de nivel 10 o mayor llegan por correo. En el modo local se leen con `vagrant ssh wazuh -c "sudo mail -f /var/mail/vagrant"`. Para recibirlos en Gmail, ejecuta `MAIL_MODE=gmail GMAIL_USER=... GMAIL_APP_PASSWORD=... ALERT_EMAIL=... vagrant provision wazuh`.

### 6. Pipeline DevSecOps

Sube el repositorio a GitHub y sigue [`docs/devsecops.md`](docs/devsecops.md). Para trabajar en local: `composer install && composer run hooks:install && vendor/bin/phpunit`.

## Operación

| Necesito... | Documento |
|---|---|
| Responder a una cuenta robada | [`docs/playbooks/PB1-cuenta-robada.md`](docs/playbooks/PB1-cuenta-robada.md) |
| Responder a accesos a citas ajenas | [`docs/playbooks/PB2-citas-ajenas.md`](docs/playbooks/PB2-citas-ajenas.md) |
| Corregir una librería vulnerable | [`docs/playbooks/PB3-falla-libreria.md`](docs/playbooks/PB3-falla-libreria.md) |
| Ver o quitar un bloqueo automático | [`docs/respuesta-automatica.md`](docs/respuesta-automatica.md) |
| Saber quién hace qué | [`docs/roles.md`](docs/roles.md) |
| Medir los indicadores | [`docs/metricas.md`](docs/metricas.md) |
| Desplegar un cambio | `vagrant ssh citame -c "sudo bash /opt/citame-src/infra/citame-server/deploy.sh"` |

Comandos de seguridad de la aplicación (en `/var/www/citame`, como `www-data`):

```bash
php artisan security:check-config                 # H5/H6: debug, usuario de BD, APP_KEY filtrada, HTTPS
php artisan security:purge-seed-accounts --force  # H3: elimina las cuentas del seeder original
php artisan security:contain-account <correo>     # Playbook 1: nueva contraseña, cierra sesiones, reinicia 2FA
```

## Formato del registro de seguridad

Una línea JSON por evento en `storage/logs/security.log`:

```json
{"timestamp":"2026-11-28T12:40:01.123-05:00","app":"citame","event":"appointment.access_denied","severity":"warning","outcome":"denied","srcip":"192.168.56.1","user_id":54,"account":"paciente.atacante@citame.lab","role":"paciente","method":"GET","path":"/miscitas/3","ability":"view","appointment_id":3}
```

Eventos: `auth.login.success`, `auth.login.failed`, `auth.lockout`, `auth.logout`, `auth.password.reset`, `auth.2fa.*`, `appointment.created|viewed|cancelled|confirmed|access_denied`, `admin.user.created|updated|password_changed|deleted`, `config.insecure`, `security.*`.

## Limitaciones conocidas

- Para el laboratorio el certificado es autofirmado y los respaldos se copian a la carpeta del proyecto en la laptop. En producción se usaría Let's Encrypt y un almacenamiento externo.
- La Content Security Policy no está activa, porque la plantilla Argon carga recursos de CDN. Queda como mejora y ZAP la reporta como advertencia.
- El instalador de Wazuh toma la última versión 4.x. Si se actualiza, el agente y el manager deben quedar en la misma versión (por eso los paquetes se congelan con `apt-mark hold`).

## Créditos

Aplicación original: Steven Ulloa ([StevenU21/CitaMe](https://github.com/StevenU21/CitaMe), licencia MIT). Propuesta SecOps: Grupo 03, curso de DevOps, Universidad de Lima.
