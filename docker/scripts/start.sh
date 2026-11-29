#!/usr/bin/env bash
# Nyalakan stack (layanan inti + COMPOSE_PROFILES). Profile tambahan: start.sh redis mail
source "$(dirname "$0")/lib.sh"

require_docker
require_env_file

if [ "$(env_get APP_TARGET)" != prod ]; then
    [ -f "$PROJECT_DIR/.env" ] || die ".env Laravel belum ada. Jalankan: make setup"
    [ -d "$PROJECT_DIR/vendor" ] || die "vendor/ belum ada. Jalankan: make setup"
fi

profiles=()
for p in "$@"; do profiles+=(--profile "$p"); done

info "Menyalakan stack (menunggu sampai semua service sehat)..."
dc "${profiles[@]}" up -d --wait --wait-timeout 300

port="$(env_get HTTP_PORT)"
ok "Website   : http://localhost:${port}/id"
ok "Admin     : http://localhost:${port}/admin"
running="$(dc "${profiles[@]}" ps --services --status running)"
grep -qx node <<<"$running"       && ok "Vite HMR  : http://localhost:$(env_get VITE_PORT)"
grep -qx phpmyadmin <<<"$running" && ok "phpMyAdmin: http://localhost:$(env_get PMA_PORT)"
grep -qx mailpit <<<"$running"    && ok "Mailpit   : http://localhost:$(env_get MAILPIT_PORT)"
true
