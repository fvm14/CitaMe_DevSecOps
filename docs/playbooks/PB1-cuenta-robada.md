# Playbook 1: Cuenta robada

**Se activa con:** regla 100111 (ingreso después de varios fallos), 100108 (5 códigos 2FA incorrectos) o 100112 (cuenta inicial del script), o un aviso del Administrador de CitaMe.
**Severidad:** alta. **Objetivo:** contener el mismo día.

| Paso | Acción | Quién | Cómo |
|---|---|---|---|
| 1 | Confirmar en el panel que la dirección no es conocida y que sí hubo un ingreso | Analista | Discover: `data.account: "<correo>"` y `data.srcip: "<ip>"`; buscar `auth.login.success` |
| 2 | Bloquear la dirección | Administrador del sistema | En el servidor CitaMe: `sudo ufw insert 1 deny from <ip>` |
| 3 | Desactivar la cuenta y cerrar sus sesiones | Administrador del sistema | En el servidor CitaMe: `cd /var/www/citame && sudo -u www-data php artisan security:contain-account <correo>`. Cambia la contraseña, invalida las sesiones abiertas y reinicia el 2FA |
| 4 | Revisar qué citas y datos vio la persona | Analista | Discover: `data.user_id: <id> and data.event: appointment.*` desde la hora del ingreso |
| 5 | Entregar la contraseña temporal y avisar al dueño de la cuenta | Administrador de CitaMe | Usar la contraseña que mostró el paso 3, por un canal distinto al correo. Si es admin o médico, configura el 2FA otra vez en su próximo ingreso |
| 6 | Si se vieron datos de salud, avisar al responsable de datos personales | Analista | Adjuntar la lista de `appointment_id` del paso 4 |
| 7 | Anotar lo ocurrido y mejorar las reglas | Responsable de seguridad | Completar el reporte de incidente (abajo) y revisarlo en la reunión mensual |

## Reporte de incidente

```
Fecha y hora de la alerta:
Regla que disparó:
Cuenta afectada / IP de origen:
¿Hubo ingreso real? (sí/no):
Citas consultadas (ids):
¿Hubo datos de salud expuestos? (sí/no) / Aviso a datos personales (hora):
Hora de contención:
Causa raíz:
Mejora propuesta (regla, control o capacitación):
```
