#!/usr/bin/env bash
# Restaura la última copia en una base temporal, la compara y la elimina. No toca la base del sitio.
set -euo pipefail
cd "$(dirname "$0")/.."
copia=$(ls -1 ../respaldos/combustible_*.sql.gz 2>/dev/null | tail -1 || true)
[ -n "$copia" ] || { echo "No hay copias en ../respaldos" >&2; exit 1; }
sql() { docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -uroot -N "$@"' _ "$@"; }
trap 'sql -e "drop database if exists prueba_respaldo"' EXIT
sql -e "drop database if exists prueba_respaldo; create database prueba_respaldo"
gzip -dc "$copia" | sql prueba_respaldo
echo "Copia: $copia"
for t in grifos precios historial_precios resumen_diario; do
    echo "$t: $(sql -e "select count(*) from prueba_respaldo.$t") filas restauradas"
done
