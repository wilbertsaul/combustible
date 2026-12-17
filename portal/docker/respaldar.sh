#!/usr/bin/env bash
# Copia diaria de la base de datos. Conserva 14 días en la carpeta "respaldos", junto a "portal".
set -euo pipefail
cd "$(dirname "$0")/.."
DESTINO="$(cd .. && pwd)/respaldos"
umask 077
mkdir -p "$DESTINO"
archivo="$DESTINO/combustible_$(TZ=America/Lima date +%Y%m%d_%H%M).sql.gz"
trap 'rm -f "$archivo.tmp"' EXIT
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysqldump --no-tablespaces --single-transaction --quick -u"$MYSQL_USER" "$MYSQL_DATABASE"' | gzip > "$archivo.tmp"
# Un volcado completo termina siempre con esta línea.
if ! gzip -dc "$archivo.tmp" | tail -1 | grep -q 'Dump completed'; then
    echo "error: la copia quedó incompleta" >&2
    exit 1
fi
mv "$archivo.tmp" "$archivo"
find "$DESTINO" -name 'combustible_*.sql.gz' -mtime +14 -delete
echo "Copia guardada: $archivo"
