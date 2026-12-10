#!/usr/bin/env bash
# Instala el paquete del sitio temporal en un WordPress recién creado en SiteGround (o similar con WP-CLI).
# Se corre EN EL SERVIDOR, dentro de la carpeta del sitio (la que tiene wp-config.php), con:
#   bash install-staging.sh https://preview.ejemplo.com /ruta/lauke-staging-files.tar.gz /ruta/lauke-staging.sql.gz
# Conserva las credenciales de base de datos del wp-config.php que creó el hosting. No toca ningún otro sitio.
set -euo pipefail

URL="${1:?Falta la URL del sitio temporal (https://…)}"
FILES="${2:?Falta el .tar.gz de archivos}"
DB="${3:?Falta el .sql.gz de la base}"
ADMIN_EMAIL="${4:-revision@example.com}"

[ -f wp-config.php ] || { echo "Correr dentro de la carpeta del sitio (no hay wp-config.php)"; exit 1; }
command -v wp >/dev/null || { echo "Falta WP-CLI"; exit 1; }

STAMP="$(date +%Y%m%d-%H%M%S)"
echo "1/7 Respaldo del wp-config.php del hosting y limpieza del WordPress vacío"
cp wp-config.php "../wp-config.hosting.$STAMP.php"
find . -mindepth 1 -maxdepth 1 ! -name 'wp-config.php' ! -name '.htaccess' -exec rm -rf {} +

echo "2/7 Archivos"
tar -xzf "$FILES" -C .

echo "3/7 wp-config: prefijo de tablas del paquete y modo temporal"
wp config set table_prefix wp_ --type=variable
wp config set LAUKE_STAGING true --raw --type=constant
wp config set WP_ENVIRONMENT_TYPE staging --type=constant
wp config set WP_DEBUG false --raw --type=constant
wp config set DISALLOW_FILE_EDIT true --raw --type=constant

echo "4/7 Base de datos"
wp db reset --yes
gunzip -c "$DB" | wp db import -

LOCAL_HOST="${LOCAL_HOST:-lauke.local}" # dominio del sitio en Local
echo "5/7 URLs ($LOCAL_HOST → $URL)"
HOST="$(echo "$URL" | sed -E 's#^https?://##; s#/.*$##')"
wp search-replace "http://$LOCAL_HOST" "$URL" --all-tables --precise --skip-columns=guid --report-changed-only
wp search-replace "//$LOCAL_HOST" "//$HOST" --all-tables --precise --skip-columns=guid --report-changed-only

echo "6/7 Usuario para el equipo"
# `head` corta la tubería (SIGPIPE en tr): con pipefail eso cortaba el script, de ahí el `|| true`.
PASS="$( (LC_ALL=C tr -dc 'A-Za-z0-9' </dev/urandom | head -c 20) || true )"
if wp user get revision >/dev/null 2>&1; then wp user update revision --user_pass="$PASS" --skip-email; else wp user create revision "$ADMIN_EMAIL" --role=administrator --user_pass="$PASS" --display_name="Revisión"; fi

echo "7/7 Cachés y reglas"
wp rewrite flush --hard
wp elementor flush-css >/dev/null 2>&1 || true
wp cache flush >/dev/null 2>&1 || true

echo
echo "Listo: $URL"
echo "Admin: $URL/wp-admin  usuario: revision  contraseña: $PASS"
