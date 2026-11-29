# syntax=docker/dockerfile:1.7
#
# A3DS Laravel Stack — application image (PHP-FPM).
# One image is shared by app, queue and scheduler services.
#
# Targets:
#   dev  : PHP-FPM + Composer + Xdebug (disabled by default), source is bind-mounted.
#   prod : PHP-FPM + Composer-installed vendor + built Vite assets baked in.
#
# Build args:
#   PHP_VERSION       PHP minor version (Laravel 13 requires >= 8.3).
#   COMPOSER_VERSION  Composer minor version.
#   NODE_VERSION      Node.js major version (used only to build assets for prod).
#   HOST_UID/HOST_GID UID/GID of the runtime user; match the Ubuntu user so
#                     files written in bind mounts keep the right ownership.

ARG PHP_VERSION=8.5
ARG COMPOSER_VERSION=2.11
ARG NODE_VERSION=24

FROM composer:${COMPOSER_VERSION} AS composer_bin
FROM mlocati/php-extension-installer:2 AS ext_installer

# ---------------------------------------------------------------------------
# base: runtime shared by every target
# ---------------------------------------------------------------------------
FROM php:${PHP_VERSION}-fpm-alpine AS base

ARG HOST_UID=1000
ARG HOST_GID=1000

COPY --from=ext_installer /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer_bin /usr/bin/composer /usr/local/bin/composer

# fcgi    : cgi-fcgi binary for the PHP-FPM healthcheck
# git/unzip: needed by Composer to fetch packages
# apk upgrade: pull Alpine security fixes newer than the base image tag
RUN apk upgrade --no-cache \
    && apk add --no-cache fcgi git unzip \
    && install-php-extensions bcmath exif gd intl opcache pcntl pdo_mysql pdo_pgsql redis zip \
    && addgroup -g "${HOST_GID}" app \
    && adduser -D -u "${HOST_UID}" -G app -h /home/app -s /bin/sh app \
    && mkdir -p /var/www/html /home/app/.composer \
    && chown -R app:app /var/www/html /home/app

COPY php/fpm-pool.conf /usr/local/etc/php-fpm.d/zz-a3ds.conf
COPY php/entrypoint.sh /usr/local/bin/a3ds-entrypoint
COPY php/healthcheck.sh /usr/local/bin/a3ds-healthcheck
RUN chmod 0755 /usr/local/bin/a3ds-entrypoint /usr/local/bin/a3ds-healthcheck

ENV COMPOSER_HOME=/home/app/.composer \
    COMPOSER_NO_INTERACTION=1

WORKDIR /var/www/html
EXPOSE 9000

ENTRYPOINT ["a3ds-entrypoint"]
CMD ["php-fpm"]

# ---------------------------------------------------------------------------
# dev: Xdebug installed but OFF unless XDEBUG_MODE is set
# ---------------------------------------------------------------------------
FROM base AS dev

RUN install-php-extensions xdebug
COPY php/php.ini /usr/local/etc/php/conf.d/zz-a3ds.ini
COPY php/php-dev.ini /usr/local/etc/php/conf.d/zz-a3ds-dev.ini

# APP_ENV sengaja TIDAK di-set di sini: Laravel membacanya dari .env proyek, dan variabel sistem
# akan mengalahkan APP_ENV=testing dari phpunit.xml (test Filament/Livewire jadi gagal).
ENV XDEBUG_MODE=off

USER app

# ---------------------------------------------------------------------------
# source: clean copy of the project (build context "app").
# A dev checkout may contain vendor/ with dev packages, node_modules/, .env
# files with secrets, logs and uploaded user files: none of it may reach the
# production image. This stage is never part of the final image.
# ---------------------------------------------------------------------------
FROM base AS source
USER root
COPY --from=app . /src
RUN cd /src \
    && rm -rf vendor node_modules .git tests docker .claude .phpunit.result.cache public/hot public/build public/uploads \
              storage/logs/* storage/framework/cache/data/* storage/framework/sessions/* \
              storage/framework/views/* bootstrap/cache/*.php \
    && find . -maxdepth 1 -name '.env*' ! -name '.env.example' -exec rm -rf {} + \
    && find database -maxdepth 1 -name '*.sqlite*' -delete 2>/dev/null; \
    chown -R app:app /src

# ---------------------------------------------------------------------------
# assets: build Vite assets for production
# ---------------------------------------------------------------------------
FROM node:${NODE_VERSION}-alpine AS assets
WORKDIR /app
COPY --from=source /src/package*.json ./
RUN if [ -f package-lock.json ]; then npm ci --no-audit --no-fund; \
    elif [ -f package.json ]; then npm install --no-audit --no-fund; fi
COPY --from=source /src .
RUN if [ -f package.json ]; then npm run build; fi && mkdir -p public/build

# ---------------------------------------------------------------------------
# vendor: production Composer dependencies (no dev packages)
# ---------------------------------------------------------------------------
FROM base AS vendor
USER app
COPY --chown=app:app --from=source /src/composer.json /src/composer.lock* ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-progress

# ---------------------------------------------------------------------------
# prod: immutable application image
# ---------------------------------------------------------------------------
FROM base AS prod

COPY php/php.ini /usr/local/etc/php/conf.d/zz-a3ds.ini
COPY php/php-prod.ini /usr/local/etc/php/conf.d/zz-a3ds-prod.ini

ENV APP_ENV=production

COPY --chown=app:app --from=source /src /var/www/html
COPY --chown=app:app --from=vendor /var/www/html/vendor /var/www/html/vendor
COPY --chown=app:app --from=assets /app/public/build /var/www/html/public/build

USER app
# filament:assets: aset panel admin (public/js|css|fonts/filament) di-.gitignore, jadi
# dibuat di sini agar admin tampil benar saat proyek di-clone dari Git ke VPS.
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
                storage/logs storage/app/public bootstrap/cache public/uploads \
    && APP_KEY=base64:$(head -c 32 /dev/urandom | base64) php artisan filament:assets --no-interaction \
    && rm -f bootstrap/cache/*.php

# ---------------------------------------------------------------------------
# web: production Nginx image with the app's public/ directory baked in
# ---------------------------------------------------------------------------
FROM nginx:1.30-alpine AS web
COPY nginx/nginx.conf /etc/nginx/nginx.conf
COPY nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=prod /var/www/html/public /var/www/html/public
