#!/usr/bin/env bash
# Respaldo diario cifrado de la base de datos de CitaMe.
# Copia local en /var/backups/citame y copia en otro lugar (BACKUP_REMOTE_DIR).
# En el laboratorio "otro lugar" es la carpeta compartida con la laptop;
# en produccion debe ser un almacenamiento externo (otro servidor o la nube).
set -euo pipefail
LOCAL_DIR=/var/backups/citame
REMOTE_DIR="${BACKUP_REMOTE_DIR:-/opt/citame-src/backups}"
KEY_FILE=/root/citame-backup.key
STAMP=$(date +%Y%m%d-%H%M%S)
FILE="citame-${STAMP}.sql.gz.enc"

umask 077
mkdir -p "$LOCAL_DIR"
[[ -f "$KEY_FILE" ]] || openssl rand -base64 48 > "$KEY_FILE"

mysqldump --protocol=socket -uroot --single-transaction --routines --no-tablespaces citame \
  | gzip -9 \
  | openssl enc -aes-256-cbc -pbkdf2 -salt -pass "file:${KEY_FILE}" -out "${LOCAL_DIR}/${FILE}"

sha256sum "${LOCAL_DIR}/${FILE}" > "${LOCAL_DIR}/${FILE}.sha256"
if [[ -d "$(dirname "$REMOTE_DIR")" ]]; then
  mkdir -p "$REMOTE_DIR" && cp "${LOCAL_DIR}/${FILE}"* "$REMOTE_DIR"/
fi
find "$LOCAL_DIR" -name 'citame-*.enc*' -mtime +14 -delete
logger -t citame-backup "Respaldo OK ${FILE}"
echo "$(date -Is) respaldo ${FILE}"
# Restaurar:
#   openssl enc -d -aes-256-cbc -pbkdf2 -pass file:/root/citame-backup.key -in ARCHIVO | gunzip | mysql citame
