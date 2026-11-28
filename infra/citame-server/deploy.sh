#!/usr/bin/env bash
# =============================================================================
# Despliegue de CitaMe (primera vez y actualizaciones).
#
# Puertas de seguridad antes de publicar (si alguna falla, el despliegue se corta):
#   1. composer audit           -> no se publican librerias con fallas conocidas (H4)
#   2. php artisan test         -> las pruebas de seguridad siguen pasando (H1, H2, H3, H5)
#   3. security:check-config    -> APP_DEBUG, usuario de BD, APP_KEY filtrada, HTTPS (H5, H6)
#
# Uso: sudo bash deploy.sh            (desde la VM; lee el codigo de CITAME_SRC)
# =============================================================================
set -euo pipefail

CITAME_SRC="${CITAME_SRC:-/opt/citame-src}"
CITAME_DIR="${CITAME_DIR:-/var/www/citame}"
CITAME_DOMAIN="${CITAME_DOMAIN:-citame.lab}"
SECRETS_FILE="${SECRETS_FILE:-/root/citame-secrets.env}"
# shellcheck disable=SC1090
source "$SECRETS_FILE"
export COMPOSER_ALLOW_SUPERUSER=1

BUILD_DIR="$(mktemp -d /tmp/citame-build.XXXXXX)"
trap 'rm -rf "$BUILD_DIR"' EXIT
RSYNC_EXCLUDES=(--exclude .git --exclude vendor --exclude node_modules --exclude .env
  --exclude 'storage/logs/*' --exclude 'storage/framework/sessions/*'
  --exclude 'storage/framework/cache/*' --exclude 'storage/framework/views/*'
  --exclude 'bootstrap/cache/*.php' --exclude infra --exclude build --exclude backups)

# Etapa de construccion: copia limpia, sin .env ni cache, separada de produccion.
# Asi las pruebas nunca tocan la base de datos real.
echo "[deploy] Construyendo en ${BUILD_DIR}"
rsync -a "${RSYNC_EXCLUDES[@]}" "$CITAME_SRC"/ "$BUILD_DIR"/
cd "$BUILD_DIR"
composer install --no-interaction --prefer-dist --no-progress

echo "[deploy] Puerta 1: composer audit"
composer audit --locked --no-dev

echo "[deploy] Puerta 2: pruebas de seguridad"
vendor/bin/phpunit --no-progress

# Etapa de publicacion
echo "[deploy] Publicando en ${CITAME_DIR}"
mkdir -p "$CITAME_DIR"
rsync -a --delete "${RSYNC_EXCLUDES[@]}" "$BUILD_DIR"/ "$CITAME_DIR"/
cd "$CITAME_DIR"
composer install --no-interaction --prefer-dist --no-progress --no-dev --optimize-autoloader
# La cache de configuracion anterior impediria usar el usuario de migraciones
php artisan config:clear >/dev/null

if [[ ! -f .env ]]; then
  echo "[deploy] Creando .env seguro con una APP_KEY nueva (H6: nunca reutilizar la del historial)"
  cp .env.example .env
  sed -i \
    -e "s#^APP_URL=.*#APP_URL=https://${CITAME_DOMAIN}#" \
    -e "s#^DB_PASSWORD=.*#DB_PASSWORD=${DB_APP_PASSWORD}#" \
    -e "s#^SEED_ADMIN_EMAIL=.*#SEED_ADMIN_EMAIL=admin@${CITAME_DOMAIN}#" \
    -e "s#^SECURITY_LOG_PATH=.*#SECURITY_LOG_PATH=${CITAME_DIR}/storage/logs/security.log#" \
    .env
  php artisan key:generate --force
  FIRST_DEPLOY=1
fi

echo "[deploy] Permisos: el codigo es de root, www-data solo escribe en storage y cache"
chown -R root:root "$CITAME_DIR"
chown -R www-data:www-data storage bootstrap/cache
find "$CITAME_DIR" -type d -exec chmod 755 {} +
find "$CITAME_DIR" -type f -exec chmod 644 {} +
chown root:www-data .env && chmod 640 .env
mkdir -p storage/logs && touch storage/logs/security.log storage/logs/laravel.log
chown www-data:www-data storage/logs/*.log && chmod 640 storage/logs/*.log

echo "[deploy] Migraciones con el usuario citame_migrator (el usuario de la app no puede alterar tablas)"
DB_USERNAME=citame_migrator DB_PASSWORD="$DB_MIGRATOR_PASSWORD" php artisan migrate --force
# Se siembra si la tabla de usuarios esta vacia (tambien cubre un primer despliegue interrumpido)
USERS_COUNT="$(mysql --protocol=socket -uroot -N -e 'SELECT COUNT(*) FROM citame.users' 2>/dev/null || echo 0)"
if [[ "${USERS_COUNT}" == "0" ]]; then
  DB_USERNAME=citame_migrator DB_PASSWORD="$DB_MIGRATOR_PASSWORD" \
    SEED_ADMIN_PASSWORD="$SEED_ADMIN_PASSWORD" php artisan db:seed --force --class=Database\\Seeders\\UsersTableSeeder
  DB_USERNAME=citame_migrator DB_PASSWORD="$DB_MIGRATOR_PASSWORD" php artisan db:seed --force --class=Database\\Seeders\\SpecialtiesTableSeeder
fi
# H3 en bases que vienen del sistema original
DB_USERNAME=citame_migrator DB_PASSWORD="$DB_MIGRATOR_PASSWORD" php artisan security:purge-seed-accounts --force

chown -R www-data:www-data storage bootstrap/cache

echo "[deploy] Puerta 3: configuracion de seguridad"
sudo -u www-data php artisan security:check-config

sudo -u www-data php artisan config:cache
sudo -u www-data php artisan route:cache
sudo -u www-data php artisan view:cache
systemctl reload apache2 2>/dev/null || true
echo "[deploy] OK"
