#!/usr/bin/env bash
# Arma el paquete liviano del sitio temporal a partir del sitio local, SIN tocarlo:
# copia la base a `lauke_staging`, la limpia (sin datos de clientes ni credenciales) y junta solo los archivos
# necesarios. Resultado en app/staging-build/. Ver README.md.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
P="$(cd "$HERE/../.." && pwd)"                      # app/public
OUT_ROOT="$(cd "$P/.." && pwd)/staging-build"
BIN="${MYSQL_BIN:-$(ls -d "$HOME/Library/Application Support/Local/lightning-services"/mysql-*/bin/darwin*/bin | head -1)}"
SITE_HOST="${SITE_HOST:-lauke.local}"
# Hay varios sitios de Local en la máquina: se usa el MySQL cuyo siteurl es este sitio (nunca "el primero").
if [ -z "${SOCK:-}" ]; then
	while IFS= read -r s; do
		url="$("$BIN/mysql" --socket="$s" -uroot -proot -N -e "SELECT option_value FROM local.wp_options WHERE option_name='siteurl'" 2>/dev/null || true)"
		case "$url" in *"//$SITE_HOST"*) SOCK="$s"; break ;; esac
	done < <(find "$HOME/Library/Application Support/Local/run" -name mysqld.sock 2>/dev/null)
fi
[ -n "${SOCK:-}" ] || { echo "No encontré el MySQL de $SITE_HOST (¿está iniciado en Local?)"; exit 1; }
echo "MySQL de $SITE_HOST: $SOCK"
M=( "$BIN/mysql" --socket="$SOCK" -uroot -proot )

echo "1/5 Copia de la base local → lauke_staging (la base local no se modifica)"
"${M[@]}" -e "DROP DATABASE IF EXISTS lauke_staging; CREATE DATABASE lauke_staging DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" 2>/dev/null
"$BIN/mysqldump" --socket="$SOCK" -uroot -proot --single-transaction --quick local 2>/dev/null | "${M[@]}" lauke_staging 2>/dev/null

echo "2/5 Limpieza: clientes, pedidos, reservas, logs, revisiones, credenciales; plugins con efectos externos desactivados"
"${M[@]}" lauke_staging < "$HERE/clean-db.sql" 2>/dev/null
mkdir -p "$OUT_ROOT"
php "$HERE/clean-options.php" "$SOCK" "$OUT_ROOT/active-plugins.txt"

echo "3/5 Exportación de la base"
"$BIN/mysqldump" --socket="$SOCK" -uroot -proot --single-transaction --quick --no-tablespaces --default-character-set=utf8mb4 lauke_staging 2>/dev/null | gzip -9 > "$OUT_ROOT/lauke-staging.sql.gz"
"${M[@]}" -e "DROP DATABASE lauke_staging;" 2>/dev/null

echo "4/5 Archivos"
F="$OUT_ROOT/files"; rm -rf "$F"; mkdir -p "$F/wp-content/plugins" "$F/wp-content/themes" "$F/wp-content/mu-plugins" "$F/wp-content/uploads/elementor"
rsync -a --exclude 'wp-config.php' --exclude 'wp-config-sample.php' --exclude 'local-xdebuginfo.php' --include 'wp-admin/***' --include 'wp-includes/***' --include '/*.php' --include '/license.txt' --exclude '*' "$P/" "$F/"
for p in $(cut -d/ -f1 "$OUT_ROOT/active-plugins.txt" | sort -u); do rsync -a --exclude '.git' --exclude 'node_modules' "$P/wp-content/plugins/$p" "$F/wp-content/plugins/"; done
rsync -a --exclude '.git' "$P/wp-content/themes/lauke-tours" "$P/wp-content/themes/hello-elementor" "$F/wp-content/themes/"
rsync -a "$P/wp-content/mu-plugins/lauke-local-safety.php" "$P/wp-content/mu-plugins/lauke-bookings-view.php" "$F/wp-content/mu-plugins/"
cp "$HERE/lauke-staging-guard.php" "$F/wp-content/mu-plugins/"
rsync -a "$P/wp-content/languages" "$F/wp-content/"
rsync -a "$P/wp-content/uploads/2026" "$P/wp-content/uploads/fonts" "$F/wp-content/uploads/"
rsync -a "$P/wp-content/uploads/elementor/css" "$P/wp-content/uploads/elementor/google-fonts" "$P/wp-content/uploads/elementor/custom-icons" "$F/wp-content/uploads/elementor/"
cp "$HERE/uploads.htaccess" "$F/wp-content/uploads/.htaccess"

echo "5/5 Comprimido"
( cd "$OUT_ROOT" && COPYFILE_DISABLE=1 tar --exclude '.DS_Store' -czf lauke-staging-files.tar.gz -C files . && cp "$HERE/install-staging.sh" . )
ls -lh "$OUT_ROOT"/lauke-staging-*
