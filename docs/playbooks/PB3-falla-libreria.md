# Playbook 3: Falla grave en una librería

**Se activa con:** el job `sca` del pipeline falla (composer audit o Trivy con severidad HIGH o CRITICAL), un PR de Dependabot marcado como seguridad, o una alerta de Vulnerability Detection en Wazuh.

| Paso | Acción | Quién | Cómo |
|---|---|---|---|
| 1 | Trivy o composer audit encuentra una falla grave en una librería que usa CitaMe | Pipeline | Reporte en GitHub > Security > Code scanning y en el artefacto `sbom` |
| 2 | Revisar si esa parte de la librería se usa en el sistema | Desarrollador | Leer el aviso (CVE/GHSA) y buscar la función afectada en `app/`. Si no se usa y no hay versión corregida, registrar la excepción en `.trivyignore` con justificación y fecha de revisión |
| 3 | Actualizar la librería y probar que todo siga funcionando | Desarrollador | `composer update <paquete> --with-dependencies` y `vendor/bin/phpunit` |
| 4 | Subir el cambio y volver a revisar para confirmar que la falla ya no está | Desarrollador | Abrir PR; el pipeline debe quedar en verde. Desplegar con `sudo bash /opt/citame-src/infra/citame-server/deploy.sh` (vuelve a ejecutar composer audit antes de publicar) |

Plazos de referencia: crítica en 48 horas, alta en 7 días, media en la siguiente revisión semanal.
