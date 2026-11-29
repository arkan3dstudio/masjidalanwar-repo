#!/usr/bin/env bash
# Backup database + file upload ke docker/backups/.
#   backup.sh            -> dump DB + arsip file (storage/app, public/uploads)
#   backup.sh --db-only
# File hasil chmod 600 karena bisa berisi data pribadi.
source "$(dirname "$0")/lib.sh"

require_docker
require_env_file

db="$(env_get DB_DATABASE)"
name="masjidalanwar"
stamp="$(date +%Y%m%d-%H%M%S)"
umask 077
mkdir -p backups

ensure_mysql

dump="backups/${name}-db-${stamp}.sql.gz"
info "Dump database '$db' -> $dump"
dc exec -T mysql sh -c 'MYSQL_PWD="$(cat /run/secrets/db_root_password)" exec mysqldump -uroot \
    --single-transaction --quick --routines --triggers --events --no-tablespaces --set-gtid-purged=OFF "$1"' \
    mysqldump "$db" | gzip -9 > "$dump"
gzip -t "$dump" || die "File backup rusak: $dump"
[ "$(gzip -dc "$dump" | head -c 4096 | wc -c)" -gt 0 ] || die "Backup kosong: $dump"
ok "Backup database: $dump ($(du -h "$dump" | cut -f1))"

if [ "${1:-}" != "--db-only" ]; then
    if [ "$(env_get APP_TARGET)" = prod ]; then
        files="backups/${name}-files-${stamp}.tar.gz"
        dc exec -T app tar -czf - -C /var/www/html storage/app public/uploads > "$files"
        ok "Backup file    : $files ($(du -h "$files" | cut -f1))"
    else
        items=()
        [ -d "$PROJECT_DIR/storage/app" ] && items+=("storage/app")
        [ -d "$PROJECT_DIR/public/uploads" ] && items+=("public/uploads")
        if [ "${#items[@]}" -gt 0 ]; then
            files="backups/${name}-files-${stamp}.tar.gz"
            tar -czf "$files" -C "$PROJECT_DIR" "${items[@]}"
            ok "Backup file    : $files ($(du -h "$files" | cut -f1))"
        fi
    fi
fi

( cd backups && sha256sum "${name}-"*"-${stamp}."* > "${name}-${stamp}.sha256" )
ok "Checksum       : backups/${name}-${stamp}.sha256"
