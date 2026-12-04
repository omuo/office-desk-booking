# syntax=docker/dockerfile:1.7
# Imagen de la aplicación (PHP 8.4-FPM + Laravel) y del servidor web (nginx con los estáticos).
#   docker compose build            → construye ambas
# La misma imagen "app" hace tres papeles según el comando: app (PHP-FPM), queue (correos) y scheduler (tareas).

ARG PHP_VERSION=8.4

# ---------- base: PHP con las extensiones necesarias ----------
FROM php:${PHP_VERSION}-fpm-bookworm AS base
# Solo para construir detrás de un proxy con certificado propio (no se usa en producción)
RUN --mount=type=secret,id=build_ca,required=false \
    if [ -f /run/secrets/build_ca ]; then cp /run/secrets/build_ca /usr/local/share/ca-certificates/build-ca.crt && update-ca-certificates; fi \
    && sed -i 's|http://deb.debian.org|https://deb.debian.org|g' /etc/apt/sources.list.d/debian.sources
ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/download/2.9.27/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql gd intl zip bcmath opcache pcntl exif
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-reservas.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-reservas.conf
WORKDIR /var/www/html

# ---------- dependencias de Composer (sin las de desarrollo) ----------
FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

# ---------- aplicación ----------
FROM base AS app
COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /var/www/html/vendor ./vendor
RUN --mount=type=bind,from=composer:2,source=/usr/bin/composer,target=/usr/bin/composer \
    composer dump-autoload --optimize --classmap-authoritative --no-dev \
    && mkdir -p storage/app/plans storage/app/audit storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
COPY --chmod=0755 docker/php/entrypoint.sh /usr/local/bin/reservas-entrypoint
USER www-data
ENTRYPOINT ["reservas-entrypoint"]
CMD ["app"]

# ---------- servidor web: nginx con los ficheros públicos ----------
FROM nginx:1.29-alpine AS web
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
