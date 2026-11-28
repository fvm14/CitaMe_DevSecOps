# Playbook 2: Intento de acceso a citas ajenas

**Se activa con:** regla 100120 (un intento) o 100121 (5 o más en 5 minutos), y 100131 (consulta excesiva de citas).
**Severidad:** media; alta si es 100121 o 100131.

| Paso | Acción | Quién | Cómo |
|---|---|---|---|
| 1 | Revisar qué usuario intentó acceder y a cuántas citas | Analista | Discover: `rule.id: 100120 and data.user_id: <id>`; contar los `appointment_id` distintos |
| 2 | Confirmar que el sistema rechazó el acceso | Analista | Cada evento tiene `outcome: denied`. En Apache, las mismas URL deben tener código 403 en `citame_access.log` |
| 3 | Si fueron muchos intentos, desactivar la cuenta temporalmente y contactar al usuario | Administrador del sistema / Administrador de CitaMe | Cambiar la contraseña de la cuenta y llamar al paciente para confirmar si fue él |
| 4 | Si se descubre que sí se vieron datos, seguir los pasos 4 a 7 del Playbook 1 | Analista | Buscar `appointment.viewed` del mismo usuario con `appointment_id` que no le pertenecen. Desde la corrección H1 no debería ocurrir; si ocurre, es una regresión y se abre un incidente de código |

Para la regla 100131 (consulta excesiva) la cuenta sí tenía permiso sobre las citas, así que se revisa si el volumen es normal para ese rol: un médico revisando su agenda del día no es lo mismo que un paciente abriendo decenas de citas en segundos.
