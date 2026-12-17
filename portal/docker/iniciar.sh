#!/bin/sh
# Prepara la configuración con las variables del contenedor y arranca el servicio.
set -e
cd /var/www/html
php artisan package:discover --quiet
php artisan config:cache --quiet
php artisan route:cache --quiet
# Una versión nueva del sitio no debe mostrar páginas guardadas por la anterior.
if [ "$1" = "apache2-foreground" ]; then
    php artisan view:cache --quiet
    php artisan cache:clear paginas --quiet || true
fi
exec "$@"
