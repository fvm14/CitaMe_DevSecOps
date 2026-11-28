# Roles y responsabilidades

En una clínica pequeña una misma persona puede cumplir más de un rol. La tabla indica quién **R**ealiza la tarea, quién **A**prueba, a quién se **C**onsulta y a quién se **I**nforma.

| Actividad | Responsable de seguridad | Administrador del sistema | Desarrollador | Analista de seguridad | Responsable de datos personales | Administrador de CitaMe |
|---|---|---|---|---|---|---|
| Definir y aprobar reglas de Wazuh | A | C | C | R | I | |
| Instalar y mantener Wazuh y los servidores | I | R | | C | | |
| Corregir hallazgos y actualizar librerías | A | C | R | C | | |
| Revisar alertas y clasificarlas (real o falso positivo) | I | C | | R | | |
| Ejecutar Playbook 1 (cuenta robada) | A | R | | R | C | C |
| Ejecutar Playbook 2 (citas ajenas) | A | R | | R | C | C |
| Ejecutar Playbook 3 (falla en librería) | A | C | R | I | | |
| Evaluar impacto en datos de salud (Ley N.° 29733) | C | | | C | R | |
| Respaldos diarios y prueba de restauración mensual | I | R | | | I | |
| Revisión mensual de indicadores y reglas | R | C | C | R | I | |
| Simulacro trimestral | A | R | R | R | C | C |
