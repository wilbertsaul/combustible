#!/usr/bin/env bash
# Fase 0: revisión del servidor SOLO EN LECTURA. No instala, reinicia, cambia ni borra nada.
# No muestra variables de entorno ni secretos de los contenedores.
#   Desde tu PC:  ssh TU_USUARIO@TU_SERVIDOR 'sudo bash -s' < fase0_servidor.sh > servidor.txt
t() { printf '\n== %s ==\n' "$1"; }
hay() { command -v "$1" >/dev/null 2>&1; }

t "Sistema";            grep PRETTY_NAME /etc/os-release; uname -rm; uptime; nproc
t "Memoria y swap";     free -h
t "Disco";              df -hT -x tmpfs -x devtmpfs -x overlay; df -i /
t "Reinicio pendiente"; [ -f /var/run/reboot-required ] && echo "sí" || echo "no"
t "Puertos a la escucha"; ss -tlnp 2>/dev/null

if hay docker; then
  t "Docker";           docker version --format 'Servidor {{.Server.Version}}'; docker compose version
  t "Contenedores";     docker ps -a --format 'table {{.Names}}\t{{.Image}}\t{{.Status}}\t{{.Ports}}'
  t "Proyectos Compose"; docker compose ls -a
  t "Uso actual";       docker stats --no-stream --format 'table {{.Name}}\t{{.CPUPerc}}\t{{.MemUsage}}'
  t "Redes";            docker network ls
  t "Volúmenes";        docker volume ls
  t "Espacio de Docker"; docker system df
else
  t "Docker"; echo "no está instalado"
fi

t "Proxy inverso en el sistema"
for s in nginx apache2 caddy traefik haproxy; do
  hay systemctl && systemctl is-active --quiet "$s" && echo "$s activo"
done
hay nginx && nginx -T 2>/dev/null | grep -E '^\s*(server_name|listen|proxy_pass)\b' | sort -u

t "Cortafuegos";        hay ufw && ufw status || echo "ufw no disponible"

t "Acceso al archivo de Osinergmin (solo cabeceras)"
U="https://www.osinergmin.gob.pe/seccion/centro_documental/hidrocarburos/SCOP/SCOP-DOCS/$(TZ=America/Lima date +%Y)/Registro-precios/Ultimos-Precios-Registrados-EVPC.xlsx"
for a in "combustible.jemigra.com" "Mozilla/5.0"; do
  echo "-- identificado como $a"
  curl -sSI -m 30 -A "$a" "$U" 2>&1 | grep -iE '^(HTTP|last-modified|etag|content-length|content-type|curl)' || true
done
