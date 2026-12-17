#!/usr/bin/env bash
# Guarda cada versión distinta del Excel EVPC. Solo escribe en la carpeta historial, junto a este script.
set -euo pipefail
DESTINO="${DESTINO:-$(cd "$(dirname "$0")" && pwd)/historial}"
export TZ=America/Lima
URL="${URL:-https://www.osinergmin.gob.pe/seccion/centro_documental/hidrocarburos/SCOP/SCOP-DOCS/$(date +%Y)/Registro-precios/Ultimos-Precios-Registrados-EVPC.xlsx}"
mkdir -p "$DESTINO"; cd "$DESTINO"
exec 9>.bloqueo; flock -n 9 || exit 0
[ -f versiones.csv ] || echo "consultado_lima,resultado,last_modified,sha256" > versiones.csv
anotar() { echo "$(date '+%F %T'),$1,\"${2:-}\",${3:-}" >> versiones.csv; echo "$1"; }
trap 'rm -f descarga.tmp cabeceras.tmp' EXIT

if [ "$(df -Pk . | awk 'NR==2{print $4}')" -lt 2097152 ]; then anotar "error: menos de 2 GB libres"; exit 1; fi
codigo=$(curl -sS --max-time 120 --max-filesize 31457280 -A "Mozilla/5.0" -D cabeceras.tmp -o descarga.tmp -w '%{http_code}' "$URL") || codigo="fallo"
if [ "$codigo" != 200 ]; then anotar "error: respuesta $codigo"; exit 1; fi
modificado=$(tr -d '\r' < cabeceras.tmp | sed -n 's/^[Ll]ast-[Mm]odified: //p' | tail -1)
if [ "$(head -c 2 descarga.tmp)" != PK ] || [ "$(stat -c %s descarga.tmp)" -lt 100000 ]; then
  anotar "error: no es un Excel válido" "$modificado"; exit 1
fi
hash=$(sha256sum descarga.tmp | cut -c1-64)
if compgen -G "evpc_*_${hash:0:8}.xlsx" > /dev/null; then anotar "mismo contenido" "$modificado" "$hash"
else mv descarga.tmp "evpc_$(date +%Y%m%d_%H%M%S)_${hash:0:8}.xlsx"; anotar "versión nueva" "$modificado" "$hash"; fi
