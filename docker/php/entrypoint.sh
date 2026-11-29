#!/bin/sh
# A3DS application entrypoint (app, queue, scheduler).
# - Never runs migrations automatically (destructive operations need a human).
# - Creates Laravel's writable directories when a project is mounted.
# - In production, optionally caches config/routes/views (A3DS_OPTIMIZE=true).
set -eu

if [ -f artisan ]; then
    for dir in storage/framework/cache/data storage/framework/sessions \
               storage/framework/views storage/logs bootstrap/cache; do
        [ -d "$dir" ] || mkdir -p "$dir" 2>/dev/null || true
    done

    if [ "${APP_ENV:-local}" = "production" ] && [ "${A3DS_OPTIMIZE:-false}" = "true" ] \
        && [ "${1:-}" = "php-fpm" ]; then
        php artisan optimize --no-interaction || echo "[a3ds] artisan optimize failed" >&2
    fi
elif [ "${1:-}" = "php-fpm" ]; then
    echo "[a3ds] No Laravel project found in /var/www/html (APP_PATH is empty)." >&2
    echo "[a3ds] Create one with: make new NAME=myapp   or   make import REPO=<git-url>" >&2
fi

exec "$@"
