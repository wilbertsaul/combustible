# Combustible Perú

Portal público con el último precio de combustible declarado por cada grifo del Perú. Datos de Osinergmin, actualizados solos.

Laravel 13, PHP 8.4, MySQL 8.4 y Docker. Sin cookies, sin registro y sin panel de administración.

## Verlo en tu PC

Con Docker Desktop abierto, dentro de esta carpeta:

    docker compose -f docker-compose.local.yml up -d --build

Espera a que termine la carga de precios y abre http://localhost:8080. Para apagarlo:

    docker compose -f docker-compose.local.yml down

## Instalación en Contabo

El portal vive en `/var/www/combustible/portal`, junto a la carpeta `historial`. Crea tres contenedores propios (`combustible_app`, `combustible_importador`, `combustible_db`), una red y dos volúmenes. No abre puertos y no toca otros proyectos hasta el paso 6.

### 1. Configurar

    cd /var/www/combustible/portal
    cp .env.example .env && chmod 600 .env
    sed -i "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|; s|^DB_PASSWORD=.*|DB_PASSWORD=$(openssl rand -hex 24)|; s|^MYSQL_ROOT_PASSWORD=.*|MYSQL_ROOT_PASSWORD=$(openssl rand -hex 24)|" .env

Las contraseñas se generan solas y quedan únicamente en `.env`. No lo subas a GitHub.

Comprueba en qué red está tu Nginx y, si no es `jemigra_jemigra_net`, cambia `RED_PROXY` en `.env`:

    docker inspect jemigra_web -f '{{range $k, $v := .NetworkSettings.Networks}}{{$k}} {{end}}'

Antes de publicar, completa también `SITIO_RESPONSABLE` y `SITIO_CORREO`.

### 2. Construir y encender

    docker compose up -d --build

La primera vez tarda varios minutos.

### 3. Crear las tablas

    docker compose exec app php artisan migrate --force

### 4. Cargar los precios

    docker compose exec importador php artisan combustible:actualizar

Carga en orden las copias de `historial` y luego el archivo actual. Puede tardar unos 30 segundos por copia. Después se repite solo, en los minutos 6 y 36 de cada hora.

### 5. Comprobar

    docker compose ps
    docker compose exec app curl -s http://127.0.0.1:8080/estado

Debe responder `"estado":"ok"`. Cuando lo confirmes, `guardar_excel.sh` ya no hace falta: quita su línea con `crontab -e`.

### 6. Publicar el dominio

Es el único paso que toca algo compartido: el Nginx que atiende a todos tus sitios.

1. Crea el registro DNS: tipo `A`, nombre `combustible`, valor la IP del servidor.
2. Obtén el certificado con el mismo método que usan tus otros dominios.
3. Copia `docker/nginx-combustible.conf` a la carpeta de configuración de ese Nginx. Revisa antes las rutas de certificados.
4. Valida y, **solo si dice `test is successful`**, recarga:

        docker exec jemigra_web nginx -t
        docker exec jemigra_web nginx -s reload

Para revertir, quita ese archivo, valida y recarga otra vez.

## Operación

| Tarea | Comando (en `/var/www/combustible/portal`) |
|---|---|
| Ver el estado | `docker compose ps` |
| Ver las importaciones | `docker compose logs --tail 50 importador` |
| Actualizar los precios ahora | `docker compose exec importador php artisan combustible:actualizar` |
| Aplicar un cambio de `.env` | `docker compose up -d` |
| Instalar una versión nueva | `docker compose up -d --build` y `docker compose exec app php artisan migrate --force` |
| Detener el portal | `docker compose stop` |

No uses `docker compose down -v` ni `docker system prune --volumes`: borran la base de datos y el historial.

### Vigilancia

`/estado` responde 200 si los precios están al día y 503 si pasaron más de 6 horas sin revisar la fuente. Configura un servicio de monitoreo que visite `https://combustible.jemigra.com/estado` y te avise. Uno externo detecta también la caída del servidor y el certificado vencido.

Para recibir además un correo cuando falle una importación, completa `ALERTA_CORREO` y los datos `MAIL_` en `.env`, con `MAIL_MAILER=smtp`.

### Respaldos

Copia diaria a las 03:40, hora del servidor. Conserva 14 días en `/var/www/combustible/respaldos`:

    (crontab -l 2>/dev/null; echo '40 3 * * * bash /var/www/combustible/portal/docker/respaldar.sh >/dev/null 2>&1') | crontab -

Prueba que se puedan restaurar, al instalar y una vez al mes:

    bash docker/respaldar.sh
    bash docker/probar-respaldo.sh

Guarda copias fuera del servidor. Desde tu PC, en PowerShell:

    scp "root@TU_SERVIDOR:/var/www/combustible/respaldos/*.gz" .

## Fallas

| Síntoma | Qué hacer |
|---|---|
| «Estamos cargando los precios» | Ejecuta el paso 4 |
| Aviso de precios desactualizados | Mira `docker compose logs importador`. Los precios anteriores se conservan |
| «Osinergmin respondió 403» | La fuente bloquea al servidor. No intentes esquivarlo: escribe a Osinergmin |
| «Faltan columnas en el Excel» | Cambió el formato del archivo. Hay que ajustar `app/Importador/LectorExcel.php` |
| Error 502 en el dominio | `docker compose ps`; si está detenido, `docker compose up -d` |
| `network ... not found` al encender | Corrige `RED_PROXY` en `.env` |

## Desarrollo

Las reglas de los datos (30 días, 40 %, 3 grifos) y los combustibles están en `config/combustible.php`.

    composer install
    php vendor/bin/phpunit

Las pruebas necesitan PHP 8.3 o superior y una base MySQL vacía llamada `combustible_pruebas`.

Tipografía Barlow, con licencia SIL Open Font (`public/fuentes/LICENCIA.txt`).
