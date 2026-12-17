FROM composer:2 AS dependencias
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

FROM php:8.4-apache-bookworm
RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev libzip-dev \
    && docker-php-ext-install -j"$(nproc)" intl pdo_mysql zip \
    && a2enmod rewrite headers expires deflate remoteip \
    && rm -rf /var/lib/apt/lists/*
COPY docker/php.ini /usr/local/etc/php/conf.d/portal.ini
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/iniciar.sh /usr/local/bin/iniciar
RUN echo 'Listen 8080' > /etc/apache2/ports.conf && chmod 755 /usr/local/bin/iniciar

WORKDIR /var/www/html
COPY --from=dependencias /app /var/www/html
RUN mkdir -p storage/app/excel storage/framework/cache/data storage/framework/cache/paginas storage/framework/cache/locks storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

# Sin root: Apache escucha en el 8080.
USER www-data
EXPOSE 8080
ENTRYPOINT ["iniciar"]
CMD ["apache2-foreground"]
