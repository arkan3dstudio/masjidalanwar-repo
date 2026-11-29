#!/usr/bin/env bash
# Setup pertama (aman diulang): docker/.env, secret, .env Laravel, vendor, APP_KEY.
# Tidak pernah menimpa docker/.env atau secret yang sudah ada. Tidak menjalankan migrasi.
source "$(dirname "$0")/lib.sh"

require_docker

if [ -f .env ]; then
    ok "docker/.env sudah ada (dipertahankan)."
else
    cp .env.example .env
    chmod 600 .env
    env_set HOST_UID "$(id -u)"
    env_set HOST_GID "$(id -g)"
    ok "docker/.env dibuat (HOST_UID=$(id -u), HOST_GID=$(id -g))."
fi

# Folder 0700 (hanya Anda); file 0644 agar user non-root di container (mysql/redis uid 999) bisa membaca.
mkdir -p secrets backups reports
chmod 700 secrets backups
for name in db_password db_root_password redis_password; do
    if [ -s "secrets/$name" ]; then
        ok "secrets/$name sudah ada (dipertahankan)."
    else
        random_secret 32 > "secrets/$name"
        ok "secrets/$name dibuat"
    fi
    chmod 644 "secrets/$name"
done

# Mode prod: konfigurasi Laravel = docker/secrets/app.env (tanpa .env di image).
# Dibuat otomatis sekali (APP_KEY baru, DEBUG mati, password DB dari secret); tidak pernah ditimpa.
if [ "$(env_get APP_TARGET)" = prod ] && [ ! -s secrets/app.env ]; then
    url="$(env_get APP_URL)"
    url="${url:-http://localhost:$(env_get HTTP_PORT)}"
    aman_cookie=false
    [[ "$url" == https://* ]] && aman_cookie=true
    umask 077
    cat > secrets/app.env <<ENV
APP_NAME="Masjid Al-Anwar"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:$(head -c 32 /dev/urandom | base64)
APP_URL=$url
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
LOG_CHANNEL=stderr
LOG_LEVEL=warning
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=$(env_get DB_DATABASE)
DB_USERNAME=$(env_get DB_USERNAME)
DB_PASSWORD=$(cat secrets/db_password)
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=$aman_cookie
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=log
ENV
    umask 022
    ok "secrets/app.env dibuat (APP_KEY baru, APP_URL=$url). Simpan cadangannya di tempat aman."
fi

dc config --quiet && ok "Konfigurasi Compose valid."

if [ "$(env_get APP_TARGET)" = prod ]; then
    ok "Mode prod siap. Lanjut: make build && make start && make artisan CMD=\"migrate --force\""
    exit 0
fi

configure_laravel_env

image="$(app_image)"
docker image inspect "$image" >/dev/null 2>&1 || { info "Build image $image (sekali saja)..."; dc build app; }

if [ ! -d "$PROJECT_DIR/vendor" ]; then
    info "composer install..."
    dc run --rm --no-deps -T app composer install --no-interaction --prefer-dist --no-progress
fi
if ! grep -q '^APP_KEY=base64:' "$PROJECT_DIR/.env"; then
    dc run --rm --no-deps -T app php artisan key:generate --no-interaction
fi

ok "Setup selesai. Lanjut: make start, lalu (sekali) make migrate && make seed"
