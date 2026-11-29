#!/usr/bin/env bash
# Pulihkan dump database.
#   restore.sh backups/<nama>-db-<stamp>.sql.gz [--yes]
# DESTRUKTIF: isi database diganti. Backup pengaman dibuat dulu.
# Wajib mengetik nama database kecuali memakai --yes.
source "$(dirname "$0")/lib.sh"

file="${1:-}"
[ -n "$file" ] || die "Pakai: make restore FILE=docker/backups/<file>.sql.gz"
case "$file" in docker/*) file="${file#docker/}" ;; esac
[ -f "$file" ] || die "File tidak ditemukan: $file"
gzip -t "$file" 2>/dev/null || die "Bukan file gzip yang valid: $file"

require_docker
require_env_file

db="$(env_get DB_DATABASE)"

manifest="$(ls "$(dirname "$file")"/*.sha256 2>/dev/null | xargs -r grep -l "$(basename "$file")" | head -n1 || true)"
if [ -n "$manifest" ]; then
    ( cd "$(dirname "$file")" && grep " $(basename "$file")\$" "$(basename "$manifest")" | sha256sum -c --quiet ) \
        || die "Checksum tidak cocok untuk $file"
    ok "Checksum cocok ($manifest)"
fi

warn "Isi database '$db' akan DIGANTI dengan $file."
if [ "${2:-}" != "--yes" ]; then
    read -r -p "Ketik nama database ($db) untuk lanjut: " answer
    [ "$answer" = "$db" ] || die "Dibatalkan."
fi

info "Membuat backup pengaman dulu..."
bash "$A3DS_ROOT/scripts/backup.sh" --db-only

info "Memulihkan ke '$db'..."
gzip -dc "$file" | dc exec -T mysql sh -c 'MYSQL_PWD="$(cat /run/secrets/db_root_password)" exec mysql -uroot "$1"' mysql "$db"
ok "Restore selesai."
