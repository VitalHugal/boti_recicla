# syntax=docker/dockerfile:1

############################
# Base: PHP-FPM + extensions
############################
FROM php:8.3-fpm-alpine AS base

RUN apk add --no-cache fcgi libpq zabbix-utils \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS postgresql-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pdo_mysql bcmath opcache pcntl \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-www.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint

ENV PHP_OPCACHE_VALIDATE_TIMESTAMPS=1 \
    COMPOSER_HOME=/tmp/composer

WORKDIR /var/www/html

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]

############################
# Development: source is bind-mounted, vendor lives in a named volume.
# www-data is remapped to the host UID/GID so files written in the
# container (logs, reports, vendor) stay editable on the host.
############################
FROM base AS development

ARG UID=1000
ARG GID=1000

RUN apk add --no-cache shadow \
    && groupmod -o -g "${GID}" www-data \
    && usermod -o -u "${UID}" -g "${GID}" www-data

COPY --chown=www-data:www-data composer.json composer.lock ./
RUN mkdir -p vendor node_modules && chown www-data:www-data vendor node_modules /var/www/html

USER www-data

# Pre-filled so a fresh `vendor` volume is populated from the image.
RUN composer install --no-interaction --no-scripts --prefer-dist \
    && md5sum composer.lock | cut -d' ' -f1 > vendor/.composer-lock.md5

############################
# Production: immutable image, no dev deps
############################
FROM base AS production

ENV APP_ENV=production \
    APP_DEBUG=false \
    PHP_OPCACHE_VALIDATE_TIMESTAMPS=0

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist

COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev \
    && php artisan package:discover --ansi \
    && php artisan l5-swagger:generate \
    && chown -R www-data:www-data storage bootstrap/cache

############################
# Web (production): Nginx serving /public and proxying PHP to FPM
############################
FROM nginx:1.27-alpine AS web

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=production /var/www/html/public /var/www/html/public
