#!/usr/bin/env bash
# End-to-end health check of a running stack. Prints PASS/FAIL per check
# and exits non-zero if any check fails.
source "$(dirname "$0")/lib.sh"
trap - ERR
set +e

require_docker
require_env_file

port="$(env_get HTTP_PORT)"
fails=0
check() {
    local label="$1"; shift
    if out="$("$@" 2>&1)"; then
        printf '%sPASS%s  %s\n' "$C_GRN" "$C_OFF" "$label"
    else
        printf '%sFAIL%s  %s\n' "$C_RED" "$C_OFF" "$label"
        [ -n "$out" ] && printf '      %s\n' "$(tail -n 3 <<<"$out")"
        fails=$((fails + 1))
    fi
}

container_healthy() {
    local id state
    id="$(dc ps -q "$1")"
    [ -n "$id" ] || { echo "not running"; return 1; }
    state="$(docker inspect -f '{{if .State.Health}}{{.State.Health.Status}}{{else}}{{.State.Status}}{{end}}' "$id")"
    [ "$state" = healthy ] || [ "$state" = running ] || { echo "$state"; return 1; }
}

http_code_is() {
    local expect="$1" url="$2" code
    code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 "$url")"
    [ "$code" = "$expect" ] || { echo "HTTP $code (expected $expect)"; return 1; }
}

for svc in $(dc ps --services --status running); do
    check "container $svc healthy" container_healthy "$svc"
done

check "nginx responds (/nginx-health)"   http_code_is 200 "http://127.0.0.1:${port}/nginx-health"
check "nginx -> php-fpm -> Laravel (/up)" http_code_is 200 "http://127.0.0.1:${port}/up"
check "Laravel home page (/ or redirect)" bash -c "code=\$(curl -s -o /dev/null -w '%{http_code}' -L --max-time 15 http://127.0.0.1:${port}/); [ \"\$code\" = 200 ] || { echo HTTP \$code; exit 1; }"
check "php-fpm ping"                     dc exec -T app a3ds-healthcheck
check "Laravel -> MySQL connection"      dc exec -T app php artisan db:show --no-interaction
check "dotfiles blocked (/.env -> 403)"  http_code_is 403 "http://127.0.0.1:${port}/.env"

if dc ps --services --status running | grep -qx node; then
    check "Vite dev server (/@vite/client)" http_code_is 200 "http://127.0.0.1:$(env_get VITE_PORT)/@vite/client"
fi
if dc ps --services --status running | grep -qx redis; then
    check "Laravel -> Redis" dc exec -T app php -r '$r=new Redis(); $r->connect("redis",6379); $r->auth(trim(file_get_contents("php://stdin"))); exit($r->ping() ? 0 : 1);' < secrets/redis_password
fi

echo
if [ "$fails" -eq 0 ]; then ok "All checks passed."; else die "$fails check(s) failed."; fi
