#!/usr/bin/env bash
# Instala el agente de Wazuh en el servidor CitaMe y lo enrola en el grupo
# "citame". La configuracion de que registros leer y que archivos vigilar
# NO vive aqui: el manager la envia (infra/wazuh-server/shared/citame/agent.conf),
# asi se cambia en un solo lugar y queda versionada en Git.
set -euo pipefail
WAZUH_MANAGER="${WAZUH_MANAGER:?Define WAZUH_MANAGER (IP del servidor Wazuh)}"
WAZUH_REPO="${WAZUH_REPO:-4.x}"
export DEBIAN_FRONTEND=noninteractive

if ! dpkg -s wazuh-agent >/dev/null 2>&1; then
  apt-get -y -q install gnupg apt-transport-https curl
  curl -fsSL https://packages.wazuh.com/key/GPG-KEY-WAZUH \
    | gpg --dearmor -o /usr/share/keyrings/wazuh.gpg
  chmod 644 /usr/share/keyrings/wazuh.gpg
  echo "deb [signed-by=/usr/share/keyrings/wazuh.gpg] https://packages.wazuh.com/${WAZUH_REPO}/apt/ stable main" \
    > /etc/apt/sources.list.d/wazuh.list
  apt-get update -q
  WAZUH_MANAGER="$WAZUH_MANAGER" \
  WAZUH_AGENT_NAME="$(hostname)" \
  WAZUH_AGENT_GROUP="citame" \
  WAZUH_REGISTRATION_PASSWORD="${WAZUH_REGISTRATION_PASSWORD:-}" \
    apt-get -y -q install wazuh-agent
  # El agente no debe actualizarse a una version mayor que la del manager.
  apt-mark hold wazuh-agent
fi

# El agente lee los logs de Apache y MySQL; el de Laravel ya es legible (0640 www-data)
# porque wazuh-agent corre como root para la lectura de logs.
systemctl daemon-reload
systemctl enable --now wazuh-agent
systemctl restart wazuh-agent
sleep 5
grep -E "Connected to the server|Valid key received|ERROR" /var/ossec/logs/ossec.log | tail -5 || true
echo "[wazuh-agent] Enrolado contra ${WAZUH_MANAGER} en el grupo citame"
