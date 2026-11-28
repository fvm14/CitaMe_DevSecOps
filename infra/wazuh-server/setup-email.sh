#!/usr/bin/env bash
# Avisos por correo de Wazuh (alertas de nivel 10 o mas, y las marcadas con alert_by_email).
#
# Wazuh envia el correo a un servidor SMTP sin autenticacion, por eso se usa
# Postfix en el mismo servidor de monitoreo:
#   MAIL_MODE=local  (por defecto) el correo queda en el buzon local: sudo mail -f /var/mail/vagrant
#   MAIL_MODE=gmail  Postfix reenvia por Gmail. Requiere GMAIL_USER y GMAIL_APP_PASSWORD
#                    (contrasena de aplicacion de Google, no la contrasena normal).
set -euo pipefail
MAIL_MODE="${MAIL_MODE:-local}"
ALERT_EMAIL="${ALERT_EMAIL:-vagrant@localhost}"
OSSEC=/var/ossec
export DEBIAN_FRONTEND=noninteractive

debconf-set-selections <<< "postfix postfix/main_mailer_type string 'Internet Site'"
debconf-set-selections <<< "postfix postfix/mailname string $(hostname -f)"
apt-get -y -q install postfix mailutils libsasl2-modules

postconf -e "inet_interfaces = loopback-only"
postconf -e "mydestination = \$myhostname, localhost.\$mydomain, localhost"

if [[ "$MAIL_MODE" == "gmail" ]]; then
  : "${GMAIL_USER:?Define GMAIL_USER}" "${GMAIL_APP_PASSWORD:?Define GMAIL_APP_PASSWORD}"
  postconf -e "relayhost = [smtp.gmail.com]:587"
  postconf -e "smtp_sasl_auth_enable = yes"
  postconf -e "smtp_sasl_password_maps = hash:/etc/postfix/sasl_passwd"
  postconf -e "smtp_sasl_security_options = noanonymous"
  postconf -e "smtp_tls_security_level = encrypt"
  postconf -e "smtp_tls_CAfile = /etc/ssl/certs/ca-certificates.crt"
  umask 077
  echo "[smtp.gmail.com]:587 ${GMAIL_USER}:${GMAIL_APP_PASSWORD}" > /etc/postfix/sasl_passwd
  postmap /etc/postfix/sasl_passwd
  chmod 600 /etc/postfix/sasl_passwd /etc/postfix/sasl_passwd.db
else
  postconf -e "relayhost ="
fi
systemctl restart postfix

# Configuracion de correo en el bloque <global> y <alerts> principal de ossec.conf
sed -i \
  -e "0,/<email_notification>.*<\/email_notification>/s//<email_notification>yes<\/email_notification>/" \
  -e "0,/<smtp_server>.*<\/smtp_server>/s//<smtp_server>localhost<\/smtp_server>/" \
  -e "0,/<email_from>.*<\/email_from>/s//<email_from>wazuh@$(hostname -f)<\/email_from>/" \
  -e "0,/<email_to>.*<\/email_to>/s//<email_to>${ALERT_EMAIL}<\/email_to>/" \
  -e "0,/<email_maxperhour>.*<\/email_maxperhour>/s//<email_maxperhour>30<\/email_maxperhour>/" \
  -e "0,/<email_alert_level>.*<\/email_alert_level>/s//<email_alert_level>10<\/email_alert_level>/" \
  "$OSSEC/etc/ossec.conf"

grep -E "email_notification|smtp_server|email_to|email_alert_level" "$OSSEC/etc/ossec.conf" | head -5
echo "[email] Modo ${MAIL_MODE}, avisos a ${ALERT_EMAIL}"
