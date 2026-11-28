#!/usr/bin/env bash
# =============================================================================
# Provision del servidor CitaMe (VM 1) - Ubuntu Server 24.04
#
# Fase 1 (corregir y reforzar):
#   - Apache solo con HTTPS (el puerto 80 redirige), cabeceras de seguridad
#   - MySQL escuchando solo en 127.0.0.1, usuarios con permisos minimos (H5)
#   - SSH solo con llaves, sin root
#   - Firewall UFW, actualizaciones automaticas de seguridad
# Fase 2 (registrar lo importante): ruta y permisos del security.log
# Fase 3 (centralizar y vigilar): agente Wazuh enrolado en el grupo "citame"
#
# Uso (lo ejecuta Vagrant, o a mano como root):
#   WAZUH_MANAGER=192.168.56.20 bash provision.sh
# Variables opcionales:
#   CITAME_SRC      carpeta con el codigo (por defecto /opt/citame-src)
#   CITAME_DOMAIN   nombre del sitio (por defecto citame.lab)
#   CITAME_SUBNET   red desde la que se permite SSH (por defecto 192.168.56.0/24)
#   SKIP_WAZUH=1    no instalar el agente
# Es idempotente: se puede volver a ejecutar sin romper nada.
# =============================================================================
set -euo pipefail
timedatectl set-timezone "${LAB_TIMEZONE:-America/Lima}" || true

CITAME_SRC="${CITAME_SRC:-/opt/citame-src}"
CITAME_DIR="/var/www/citame"
CITAME_DOMAIN="${CITAME_DOMAIN:-citame.lab}"
CITAME_SUBNET="${CITAME_SUBNET:-192.168.56.0/24}"
WAZUH_MANAGER="${WAZUH_MANAGER:-192.168.56.20}"
SECRETS_FILE="/root/citame-secrets.env"
LAB_IP="$(hostname -I | tr ' ' '\n' | grep -m1 '^192\.168\.' || hostname -I | awk '{print $1}')"
HERE="${CITAME_SRC}/infra/citame-server"
[[ -d "$HERE" ]] || HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
export DEBIAN_FRONTEND=noninteractive

log() { printf '\n\033[1;34m[citame]\033[0m %s\n' "$*"; }

[[ $EUID -eq 0 ]] || { echo "Ejecuta como root (sudo)"; exit 1; }

# ---------------------------------------------------------------------------
log "1/9 Paquetes base y actualizaciones automaticas de seguridad"
apt-get update -q
apt-get -y -q upgrade
apt-get -y -q install apache2 mysql-server \
  php8.3 php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip \
  php8.3-bcmath php8.3-intl php8.3-sqlite3 libapache2-mod-php8.3 \
  composer git unzip rsync openssl ufw iptables unattended-upgrades acl logrotate
dpkg-reconfigure -f noninteractive unattended-upgrades

# ---------------------------------------------------------------------------
log "2/9 Secretos locales (contrasenas de BD y del administrador inicial)"
if [[ ! -f "$SECRETS_FILE" ]]; then
  umask 077
  cat > "$SECRETS_FILE" <<EOF
DB_APP_PASSWORD=$(openssl rand -base64 30 | tr -d '/+=' | cut -c1-32)
DB_MIGRATOR_PASSWORD=$(openssl rand -base64 30 | tr -d '/+=' | cut -c1-32)
SEED_ADMIN_PASSWORD=$(openssl rand -base64 24 | tr -d '/+=' | cut -c1-18)Aa1!
EOF
fi
# shellcheck disable=SC1090
source "$SECRETS_FILE"

# ---------------------------------------------------------------------------
log "3/9 MySQL: solo localhost y usuarios con permisos minimos (H5)"
install -m 0644 "$HERE/mysql/99-citame-hardening.cnf" /etc/mysql/mysql.conf.d/99-citame-hardening.cnf
systemctl restart mysql
sed -e "s/__DB_APP_PASSWORD__/${DB_APP_PASSWORD}/" \
    -e "s/__DB_MIGRATOR_PASSWORD__/${DB_MIGRATOR_PASSWORD}/" \
    "$HERE/mysql/hardening.sql" | mysql --protocol=socket -uroot

# ---------------------------------------------------------------------------
log "4/9 PHP: sin exponer version ni errores"
install -m 0644 "$HERE/php/99-citame-security.ini" /etc/php/8.3/apache2/conf.d/99-citame-security.ini
install -m 0644 "$HERE/php/99-citame-security.ini" /etc/php/8.3/cli/conf.d/99-citame-security.ini

# ---------------------------------------------------------------------------
log "5/9 Despliegue de la aplicacion"
CITAME_SRC="$CITAME_SRC" CITAME_DIR="$CITAME_DIR" CITAME_DOMAIN="$CITAME_DOMAIN" \
  SECRETS_FILE="$SECRETS_FILE" bash "$HERE/deploy.sh"

# ---------------------------------------------------------------------------
log "6/9 Apache solo con HTTPS (Fase 1)"
CERT_DIR=/etc/ssl/citame
if [[ ! -f "$CERT_DIR/citame.crt" ]]; then
  mkdir -p "$CERT_DIR" && chmod 750 "$CERT_DIR"
  # Certificado autofirmado para el laboratorio. En produccion: Let's Encrypt (certbot).
  openssl req -x509 -nodes -newkey rsa:3072 -days 825 \
    -keyout "$CERT_DIR/citame.key" -out "$CERT_DIR/citame.crt" \
    -subj "/C=PE/L=Lima/O=CitaMe Lab/CN=${CITAME_DOMAIN}" \
    -addext "subjectAltName=DNS:${CITAME_DOMAIN},IP:${LAB_IP}"
  chmod 600 "$CERT_DIR/citame.key"
fi
a2enmod -q ssl headers rewrite >/dev/null
a2dismod -q -f status autoindex >/dev/null 2>&1 || true
sed "s/__DOMAIN__/${CITAME_DOMAIN}/g" "$HERE/apache/citame.conf" > /etc/apache2/sites-available/citame.conf
install -m 0644 "$HERE/apache/security-hardening.conf" /etc/apache2/conf-available/citame-hardening.conf
a2enconf -q citame-hardening >/dev/null
a2dissite -q 000-default >/dev/null 2>&1 || true
a2ensite -q citame >/dev/null
apache2ctl configtest
systemctl reload apache2

# ---------------------------------------------------------------------------
log "7/9 SSH solo con llaves y firewall"
if [[ -s /home/vagrant/.ssh/authorized_keys || -s /root/.ssh/authorized_keys ]] || compgen -G "/home/*/.ssh/authorized_keys" >/dev/null; then
  install -m 0644 "$HERE/sshd-hardening.conf" /etc/ssh/sshd_config.d/99-citame-hardening.conf
  sshd -t && systemctl reload ssh
else
  echo "AVISO: no hay authorized_keys; no se desactiva el acceso con contrasena para no dejarte fuera."
fi

ufw --force reset >/dev/null
ufw default deny incoming
ufw default allow outgoing
ufw allow from "$CITAME_SUBNET" to any port 22 proto tcp comment 'SSH solo desde la red del laboratorio'
# SSH de Vagrant: entra por la interfaz NAT (eth0), solo alcanzable desde 127.0.0.1:2222 de la laptop
if ip -o link show eth0 >/dev/null 2>&1; then
  ufw allow in on eth0 to any port 22 proto tcp comment 'SSH de Vagrant (NAT)'
fi
ufw allow 80/tcp comment 'Redireccion a HTTPS'
ufw allow 443/tcp comment 'CitaMe HTTPS'
# 3306 no se abre: la base de datos no es accesible desde la red (H5 / capa red interna)
ufw --force enable

# ---------------------------------------------------------------------------
log "8/9 Rotacion del registro de seguridad y respaldos diarios"
install -m 0644 "$HERE/logrotate-citame" /etc/logrotate.d/citame
install -m 0750 "$HERE/backup.sh" /usr/local/sbin/citame-backup
cat > /etc/cron.d/citame-backup <<'EOF'
# Respaldo diario de la base de datos (capa de datos de la defensa en profundidad)
30 2 * * * root /usr/local/sbin/citame-backup >> /var/log/citame-backup.log 2>&1
EOF
cat > /etc/cron.d/citame-scheduler <<'EOF'
* * * * * www-data cd /var/www/citame && php artisan schedule:run >> /dev/null 2>&1
EOF

# ---------------------------------------------------------------------------
if [[ "${SKIP_WAZUH:-0}" != "1" ]]; then
  log "9/9 Agente Wazuh (Fase 3)"
  WAZUH_MANAGER="$WAZUH_MANAGER" bash "$HERE/wazuh-agent.sh"
fi

log "Listo."
echo "  Sitio:        https://${CITAME_DOMAIN}  (agrega '${LAB_IP} ${CITAME_DOMAIN}' al archivo hosts de tu laptop)"
echo "  Admin:        $(grep SEED_ADMIN_EMAIL "$CITAME_DIR/.env" | cut -d= -f2)"
echo "  Contrasenas:  sudo cat ${SECRETS_FILE}"
