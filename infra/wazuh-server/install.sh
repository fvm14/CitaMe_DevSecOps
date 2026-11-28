#!/usr/bin/env bash
# =============================================================================
# Servidor de monitoreo (VM 2): Wazuh todo en uno + reglas de CitaMe
#
# Fase 3 (centralizar y vigilar):
#   - Wazuh indexer, manager y dashboard en un solo servidor (instalador oficial)
#   - Grupo de agentes "citame" con configuracion centralizada (agent.conf)
#   - Reglas propias 100100-100199, avisos por correo y respuesta activa
#
# Uso (lo ejecuta Vagrant, o a mano como root):
#   bash install.sh
# Variables opcionales:
#   WAZUH_INSTALLER  version del instalador oficial (por defecto 4.14)
#   ALERT_EMAIL    destinatario de los avisos (por defecto vagrant@localhost)
#   MAIL_MODE      local | gmail  (ver setup-email.sh)
#   CITAME_SRC     carpeta del repositorio (por defecto /opt/citame-src)
# Es idempotente: si Wazuh ya esta instalado, solo actualiza reglas y configuracion.
# =============================================================================
set -euo pipefail
timedatectl set-timezone "${LAB_TIMEZONE:-America/Lima}" || true


CITAME_SRC="${CITAME_SRC:-/opt/citame-src}"
HERE="${CITAME_SRC}/infra/wazuh-server"
[[ -d "$HERE" ]] || HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
WAZUH_IP="${WAZUH_IP:-$(hostname -I | tr ' ' '\n' | grep -m1 '^192\.168\.' || hostname -I | awk '{print $1}')}"
OSSEC=/var/ossec
export DEBIAN_FRONTEND=noninteractive

log() { printf '\n\033[1;35m[wazuh]\033[0m %s\n' "$*"; }
[[ $EUID -eq 0 ]] || { echo "Ejecuta como root (sudo)"; exit 1; }

log "1/6 Paquetes base"
apt-get update -q
apt-get -y -q install curl tar gnupg apt-transport-https ufw unattended-upgrades python3

log "2/6 Instalacion de Wazuh (indexer + manager + dashboard)"
if [[ ! -d "$OSSEC/bin" ]]; then
  cd /root
  curl -fsSLO "https://packages.wazuh.com/${WAZUH_INSTALLER:-4.14}/wazuh-install.sh"
  # -a: todo en uno   -i: no cortar si la VM tiene menos recursos que el minimo recomendado
  bash wazuh-install.sh -a -i | tee /root/wazuh-install.log
  tar -O -xf wazuh-install-files.tar wazuh-install-files/wazuh-passwords.txt > /root/wazuh-passwords.txt
  chmod 600 /root/wazuh-passwords.txt /root/wazuh-install-files.tar
  # No actualizar Wazuh sin planificarlo (indexer, manager y agentes deben ir en la misma version)
  apt-mark hold wazuh-indexer wazuh-manager wazuh-dashboard filebeat >/dev/null 2>&1 || true
fi

log "3/6 Reglas propias de CitaMe"
install -o wazuh -g wazuh -m 0660 "$HERE/rules/citame_rules.xml" "$OSSEC/etc/rules/citame_rules.xml"

log "4/6 Grupo de agentes 'citame' y su configuracion centralizada"
"$OSSEC/bin/agent_groups" -l 2>/dev/null | grep -qw citame || "$OSSEC/bin/agent_groups" -a -g citame -q
install -o wazuh -g wazuh -m 0660 "$HERE/shared/citame/agent.conf" "$OSSEC/etc/shared/citame/agent.conf"
"$OSSEC/bin/verify-agent-conf" -f "$OSSEC/etc/shared/citame/agent.conf"

log "5/6 Respuesta activa, lista blanca y correo"
if ! grep -q "CITAME-SECOPS" "$OSSEC/etc/ossec.conf"; then
  sed "s/__WAZUH_IP__/${WAZUH_IP}/" "$HERE/ossec-citame.conf" >> "$OSSEC/etc/ossec.conf"
fi
bash "$HERE/setup-email.sh"

log "6/6 Firewall del servidor de monitoreo"
ufw --force reset >/dev/null
ufw default deny incoming
ufw default allow outgoing
ufw allow from "${CITAME_SUBNET:-192.168.56.0/24}" to any port 1514 proto tcp comment 'Agentes Wazuh (eventos)'
ufw allow from "${CITAME_SUBNET:-192.168.56.0/24}" to any port 1515 proto tcp comment 'Agentes Wazuh (enrolamiento)'
ufw allow from "${CITAME_SUBNET:-192.168.56.0/24}" to any port 443 proto tcp comment 'Dashboard'
ufw allow from "${CITAME_SUBNET:-192.168.56.0/24}" to any port 22 proto tcp comment 'SSH'
# SSH de Vagrant: entra por la interfaz NAT (eth0), solo alcanzable desde 127.0.0.1:2222 de la laptop
if ip -o link show eth0 >/dev/null 2>&1; then
  ufw allow in on eth0 to any port 22 proto tcp comment 'SSH de Vagrant (NAT)'
fi
ufw --force enable

log "Validando reglas y reiniciando el manager"
"$OSSEC/bin/wazuh-analysisd" -t
systemctl restart wazuh-manager

log "Listo."
echo "  Dashboard:  https://${WAZUH_IP}   usuario: admin"
echo "  Contrasena: sudo grep -A1 \"'admin'\" /root/wazuh-passwords.txt"
echo "  Probar reglas: sudo bash ${HERE}/tests/run-logtest.sh"
