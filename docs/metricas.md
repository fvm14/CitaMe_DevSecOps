# Indicadores y cómo medirlos

| Indicador | Meta | Cómo se mide en el laboratorio |
|---|---|---|
| Hallazgos corregidos | 6 de 6 | Tabla de `docs/hallazgos.md` y pruebas en verde en el pipeline |
| Partes del sistema vigiladas | Aplicación, servidor web, base de datos y sistema operativo | Dashboard de Wazuh > Agents > citame > Logs: deben aparecer `security.log`, `citame_access.log`, `mysql/error.log` y `auth.log` |
| Acciones registradas | Inicios de sesión, fallos, bloqueos, cancelaciones y consultas de citas | Discover con el filtro `rule.groups: citame` |
| Tiempo para detectar un ataque (MTTD) | Pocos minutos | Diferencia entre la hora del primer `auth.login.failed` y la alerta 100110; en el laboratorio es de segundos |
| Tiempo para responder (MTTR) | Mismo día | Bloqueo automático: hora de la alerta 100110 contra la entrada en `/var/ossec/logs/active-responses.log` del agente. Casos manuales: tiempo registrado en el reporte del playbook |
| Fallas conocidas en librerías | Revisión semanal, graves corregidas lo antes posible | Job semanal `sca` (lunes) y Dependabot; Wazuh > Vulnerability Detection para paquetes del sistema |
| Falsos positivos | Bajan mes a mes | Revisión mensual: alertas cerradas como falso positivo sobre el total de alertas de nivel 10 o mayor |

Consultas útiles en el Discover de Wazuh:

- Fuerza bruta: `rule.id: (100109 or 100110 or 100104)`
- Accesos a citas ajenas: `rule.id: (100120 or 100121)`
- Todo lo que hizo una cuenta: `data.account: "paciente.atacante@citame.lab"`
- Todo lo que hizo una IP: `data.srcip: "192.168.56.1"`
