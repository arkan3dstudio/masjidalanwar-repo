#!/bin/sh
# A3DS Vite dev server (HMR). Installs JS dependencies only when missing,
# using the lockfile when present, then starts Vite.
set -eu
cd /var/www/html

if [ ! -f package.json ]; then
    echo "[a3ds] package.json not found in APP_PATH; Vite dev server not started." >&2
    exec sleep infinity
fi

if [ ! -d node_modules ] || [ package.json -nt node_modules ] \
    || { [ -f package-lock.json ] && [ package-lock.json -nt node_modules ]; }; then
    if [ -f package-lock.json ]; then
        echo "[a3ds] npm ci (lockfile found)"
        npm ci --no-audit --no-fund
    else
        echo "[a3ds] npm install (no lockfile)"
        npm install --no-audit --no-fund
    fi
    touch node_modules
    # The npm cache lives on a tmpfs (counted as container RAM): drop it.
    rm -rf "${npm_config_cache:-/tmp/.npm}"
fi

# LARAVEL_SAIL=1 makes laravel-vite-plugin listen on 0.0.0.0 inside the
# container while writing http://localhost:<port> into public/hot.
exec npm run dev
