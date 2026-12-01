# Production images, built from the repository root:
#   docker build -f deploy/Dockerfile --target app .   PHP-FPM, queue, scheduler
#   docker build -f deploy/Dockerfile --target web .   nginx with the public files

# --- PHP with the extensions the app needs -----------------------------------
FROM php:8.4-fpm-alpine AS php

RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS linux-headers \
    # bcmath: prices; pcntl: queue:work timeouts and graceful stop.
    && docker-php-ext-install -j"$(nproc)" bcmath pdo_mysql pcntl opcache \
    && apk del .build-deps

WORKDIR /var/www/html

# --- Composer packages -------------------------------------------------------
FROM php AS vendor

RUN apk add --no-cache git unzip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts \
    && php artisan package:discover --ansi

# --- Frontend ----------------------------------------------------------------
FROM node:22-alpine AS assets

WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund

COPY . .
# Tailwind scans the pagination views of the framework.
COPY --from=vendor /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination ./vendor/laravel/framework/src/Illuminate/Pagination
RUN npm run build

# --- App ---------------------------------------------------------------------
FROM php AS app

COPY deploy/php/php.ini /usr/local/etc/php/conf.d/app.ini
COPY deploy/php/fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY --chmod=755 deploy/php/entrypoint.sh /usr/local/bin/app-entrypoint

COPY --chown=www-data:www-data --from=vendor /var/www/html ./
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build

# Compiled config and views are written on start.
RUN install -d -o www-data -g www-data storage/app/private \
        storage/framework/cache/data storage/framework/sessions storage/framework/views \
        storage/logs bootstrap/cache \
    && chown www-data:www-data /var/www/html

USER www-data

ENTRYPOINT ["app-entrypoint"]
CMD ["php-fpm"]

# --- Web ---------------------------------------------------------------------
FROM nginx:stable-alpine AS web

COPY deploy/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
