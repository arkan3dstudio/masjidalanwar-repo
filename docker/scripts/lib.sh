#!/usr/bin/env bash
# Helper bersama untuk script di docker/scripts/ (diturunkan dari A3DS Laravel Stack).
# Semua script berjalan dari folder docker/; proyek Laravel = folder induknya.
# shellcheck disable=SC2034

set -Eeuo pipefail

A3DS_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PROJECT_DIR="$(cd "$A3DS_ROOT/.." && pwd)"
cd "$A3DS_ROOT"

if [ -t 1 ]; then
    C_RED=$'\e[31m'; C_GRN=$'\e[32m'; C_YLW=$'\e[33m'; C_BLU=$'\e[34m'; C_OFF=$'\e[0m'
else
    C_RED=''; C_GRN=''; C_YLW=''; C_BLU=''; C_OFF=''
fi

info()  { printf '%s[masjid]%s %s\n' "$C_BLU" "$C_OFF" "$*"; }
ok()    { printf '%s[  ok  ]%s %s\n' "$C_GRN" "$C_OFF" "$*"; }
warn()  { printf '%s[ warn ]%s %s\n' "$C_YLW" "$C_OFF" "$*" >&2; }
die()   { printf '%s[ fail ]%s %s\n' "$C_RED" "$C_OFF" "$*" >&2; exit 1; }

trap 'die "Perintah gagal (baris $LINENO): $BASH_COMMAND"' ERR

require_docker() {
    command -v docker >/dev/null 2>&1 || die "Docker belum terpasang."
    docker info >/dev/null 2>&1 || die "Docker daemon tidak terjangkau (sudah jalan? user ada di grup 'docker'?)."
    docker compose version >/dev/null 2>&1 || die "Plugin Docker Compose V2 tidak ditemukan."
}

require_env_file() {
    [ -f .env ] || die "docker/.env belum ada. Jalankan: make setup"
}

# env_get KEY [FILE] -> nilai tanpa tanda kutip
env_get() {
    local key="$1" file="${2:-.env}"
    [ -f "$file" ] || return 0
    awk -F= -v k="$key" '$1==k { sub(/^[^=]*=/, ""); gsub(/^"|"$/, ""); v=$0 } END { if (v!="") print v }' "$file"
}

# env_set KEY VALUE [FILE] -> ganti atau tambah KEY=VALUE (nilai harus aman untuk shell)
env_set() {
    local key="$1" value="$2" file="${3:-.env}" tmp
    tmp="$(mktemp "${file}.XXXXXX")"
    awk -v k="$key" -v v="$value" -F= '
        BEGIN { done=0 }
        $1==k { print k "=" v; done=1; next }
        { print }
        END { if (!done) print k "=" v }
    ' "$file" > "$tmp"
    chmod --reference="$file" "$tmp" 2>/dev/null || true
    mv "$tmp" "$file"
}

random_secret() {
    # 32 karakter alfanumerik. Tanpa `tr </dev/urandom | head` (SIGPIPE + pipefail).
    local len="${1:-32}" pool=""
    while [ "${#pool}" -lt "$len" ]; do
        pool+="$(head -c 512 /dev/urandom | LC_ALL=C tr -dc 'A-Za-z0-9')"
    done
    printf '%s' "${pool:0:$len}"
}

dc() { docker compose "$@"; }

# Dipakai healthcheck/security-scan/backup: path proyek relatif ke docker/.
app_path() { printf '%s' "$PROJECT_DIR"; }

app_image() {
    local img
    img="$(env_get APP_IMAGE)"
    printf '%s:%s-%s' "${img:-masjidalanwar/php}" "$(env_get PHP_VERSION)" "$(env_get APP_TARGET)"
}

mysql_running() {
    [ -n "$(dc ps --status running -q mysql 2>/dev/null)" ]
}

ensure_mysql() {
    if ! mysql_running; then
        info "Menyalakan MySQL..."
        dc up -d --wait mysql
    fi
}

# Arahkan .env Laravel (root proyek) ke service Docker. .env asli dicadangkan sekali.
configure_laravel_env() {
    local envfile="$PROJECT_DIR/.env"

    if [ ! -f "$envfile" ]; then
        cp "$PROJECT_DIR/.env.example" "$envfile"
        info "Membuat .env dari .env.example"
    elif [ ! -f "$PROJECT_DIR/.env.docker-backup" ]; then
        cp -p "$envfile" "$PROJECT_DIR/.env.docker-backup"
        info ".env asli dicadangkan ke .env.docker-backup"
    fi
    chmod 600 "$envfile"

    env_set APP_URL "http://localhost:$(env_get HTTP_PORT)" "$envfile"
    env_set DB_CONNECTION mysql "$envfile"
    env_set DB_HOST mysql "$envfile"
    env_set DB_PORT 3306 "$envfile"
    env_set DB_DATABASE "$(env_get DB_DATABASE)" "$envfile"
    env_set DB_USERNAME "$(env_get DB_USERNAME)" "$envfile"
    env_set DB_PASSWORD "$(cat secrets/db_password)" "$envfile"
    env_set REDIS_HOST redis "$envfile"
    env_set REDIS_PORT 6379 "$envfile"
    env_set REDIS_PASSWORD "$(cat secrets/redis_password)" "$envfile"
    env_set MAIL_MAILER smtp "$envfile"
    env_set MAIL_HOST mailpit "$envfile"
    env_set MAIL_PORT 1025 "$envfile"
    env_set MAIL_SCHEME null "$envfile"
    ok ".env Laravel diarahkan ke Docker (database: $(env_get DB_DATABASE))."
}
