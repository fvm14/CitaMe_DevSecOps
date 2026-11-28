# Respuesta automática (bloqueo de IP)

Wazuh bloquea por 10 minutos, con `firewall-drop` en el servidor CitaMe, la IP que dispara alguna de estas reglas:

| Regla | Caso |
|---|---|
| 100110 | 10 inicios de sesión fallidos en 2 minutos |
| 100104 | 3 bloqueos de Laravel en 10 minutos |
| 100181 | 300 peticiones en 1 minuto |

Solo estos casos se automatizan porque son claros y su efecto es temporal. Las situaciones que pueden afectar la atención de pacientes (citas ajenas, consulta excesiva, ingreso sospechoso) las decide una persona con los playbooks 1 y 2.

**Ver qué está bloqueado** (servidor CitaMe):

```bash
sudo iptables -S | grep DROP
sudo tail /var/ossec/logs/active-responses.log
```

**Desbloquear antes de tiempo** (por ejemplo, un falso positivo con la IP de la recepción):

```bash
sudo iptables -D INPUT -s <ip> -j DROP
sudo iptables -D FORWARD -s <ip> -j DROP
```

Si una IP legítima se bloquea seguido, se agrega a `<white_list>` en `infra/wazuh-server/ossec-citame.conf` y se vuelve a ejecutar `install.sh` en el servidor Wazuh.
