#!/usr/bin/env bash
# Security audit of the stack and the active project. Reports go to
# docker/reports/. Nothing is changed; no Docker socket is mounted anywhere
# (Trivy scans images from `docker save` tarballs).
#   scripts/security-scan.sh            -> all checks
#   scripts/security-scan.sh --quick    -> skip Trivy image scans
source "$(dirname "$0")/lib.sh"
trap - ERR
set +e

require_docker
require_env_file

reports="reports"
mkdir -p "$reports"
path="$(app_path)"
trivy_image="aquasec/trivy:${TRIVY_VERSION:-0.76.2}"
issues=0
section() { printf '\n%s== %s ==%s\n' "$C_BLU" "$1" "$C_OFF"; }
flag()    { warn "$1"; issues=$((issues + 1)); }

section "Published ports (must bind to 127.0.0.1)"
ports="$(dc --profile '*' ps --format '{{.Service}} {{.Ports}}')"
echo "${ports:-<no running containers>}"
if grep -Eq '0\.0\.0\.0:|\[::\]:|:::' <<<"$ports"; then
    flag "A port is published on all interfaces."
else
    ok "All published ports are bound to localhost."
fi
for svc in mysql redis; do
    if grep -E "^$svc " <<<"$ports" | grep -q -- '->'; then flag "$svc publishes a port to the host."; fi
done

section "Container hardening"
for id in $(dc --profile '*' ps -q); do
    docker inspect -f '{{.Name}} privileged={{.HostConfig.Privileged}} readonly={{.HostConfig.ReadonlyRootfs}} user={{.Config.User}} capdrop={{.HostConfig.CapDrop}} secopt={{.HostConfig.SecurityOpt}} mem={{.HostConfig.Memory}}' "$id"
    if docker inspect -f '{{.HostConfig.Privileged}}' "$id" | grep -q true; then flag "privileged container: $id"; fi
    if docker inspect -f '{{range .Mounts}}{{.Source}} {{end}}' "$id" | grep -q 'docker.sock'; then flag "Docker socket mounted in $id"; fi
done

section "Secrets"
perm="$(stat -c '%a' secrets 2>/dev/null)"
[ "$perm" = 700 ] && ok "secrets/ is 0700" || flag "secrets/ permissions are $perm (expected 700)"
[ "$(stat -c '%a' .env)" = 600 ] && ok ".env is 0600" || flag ".env is not 0600"
if [ -f "$path/.env" ]; then
    [ "$(stat -c '%a' "$path/.env")" = 600 ] && ok "$path/.env is 0600" || flag "$path/.env is not 0600"
    grep -q '^APP_DEBUG=true' "$path/.env" && [ "$(env_get APP_TARGET)" = prod ] && flag "APP_DEBUG=true in production"
fi
if git -C "$path" rev-parse >/dev/null 2>&1; then
    git -C "$path" ls-files --error-unmatch .env >/dev/null 2>&1 && flag ".env is tracked by git in $path!" || ok ".env is not tracked by git"
fi

section "PHP dependencies (composer audit)"
if [ -f "$path/composer.lock" ]; then
    dc run --rm --no-deps -T app composer audit --no-interaction --format=plain > "$reports/composer-audit.txt" 2>&1
    rc=$?
    tail -n 15 "$reports/composer-audit.txt"
    [ $rc -eq 0 ] && ok "composer audit: no advisories" || flag "composer audit reported issues (see $reports/composer-audit.txt)"
else
    warn "No composer.lock in $path — skipped."
fi

section "JavaScript dependencies (npm audit)"
if [ -f "$path/package-lock.json" ]; then
    dc run --rm --no-deps -T node npm audit --omit=dev --audit-level=high > "$reports/npm-audit.txt" 2>&1
    rc=$?
    tail -n 15 "$reports/npm-audit.txt"
    [ $rc -eq 0 ] && ok "npm audit (prod deps, >= high): clean" || flag "npm audit reported issues (see $reports/npm-audit.txt)"
else
    warn "No package-lock.json in $path — skipped."
fi

# Trivy runs as your own UID (no root, no capabilities, no Docker socket);
# its vulnerability DB is cached in ~/.cache/a3ds-trivy.
trivy_cache="${HOME}/.cache/a3ds-trivy"
mkdir -p "$trivy_cache"
trivy() {
    docker run --rm --user "$(id -u):$(id -g)" --cap-drop ALL --security-opt no-new-privileges:true \
        -e HOME=/tmp -e TRIVY_CACHE_DIR=/cache -e TRIVY_DISABLE_TELEMETRY=true \
        -v "$trivy_cache:/cache" "$@"
}

section "Trivy: Dockerfile misconfiguration (HIGH/CRITICAL)"
trivy -v "$A3DS_ROOT:/scan:ro" "$trivy_image" \
    config --quiet --exit-code 3 --severity HIGH,CRITICAL /scan > "$reports/trivy-config.txt" 2>&1
rc=$?
cat "$reports/trivy-config.txt"
case $rc in
    0) ok "Trivy config: no HIGH/CRITICAL misconfigurations" ;;
    3) flag "Trivy config found HIGH/CRITICAL misconfigurations" ;;
    *) flag "Trivy config scan did not run correctly (exit $rc)" ;;
esac

if [ "${1:-}" != "--quick" ]; then
    section "Trivy: image vulnerabilities (HIGH/CRITICAL, fixable only)"
    tmp="$(mktemp -d)"
    images="$(dc --profile '*' config --images | sort -u)"
    : > "$reports/trivy-images.txt"
    printf '%-28s %s\n' IMAGE RESULT
    for img in $images; do
        docker image inspect "$img" >/dev/null 2>&1 || { printf '%-28s %s\n' "$img" "skipped (not pulled/built)"; continue; }
        docker save -o "$tmp/image.tar" "$img"
        trivy -v "$tmp:/in:ro" "$trivy_image" \
            image --quiet --input /in/image.tar --scanners vuln --severity HIGH,CRITICAL --ignore-unfixed \
            --format table > "$tmp/report.txt" 2> "$tmp/err"
        rc=$?
        rm -f "$tmp/image.tar"
        { echo "### $img"; cat "$tmp/report.txt"; echo; } >> "$reports/trivy-images.txt"
        if [ $rc -ne 0 ]; then
            printf '%-28s %s\n' "$img" "SCAN ERROR: $(tr '\n' ' ' < "$tmp/err" | head -c 160)"
            flag "Trivy could not scan $img"
            continue
        fi
        # Sum the per-target "Total: N (HIGH: h, CRITICAL: c)" lines of this image.
        summary=$(awk '/^Total:/ { gsub(/[(),]/, " "); for (i = 1; i <= NF; i++) { if ($i == "HIGH:") h += $(i+1); if ($i == "CRITICAL:") c += $(i+1) } }
                        END { printf "HIGH=%d CRITICAL=%d", h, c }' "$tmp/report.txt")
        printf '%-28s %s (fixable)\n' "$img" "$summary"
        case "$summary" in
            *"CRITICAL=0") ;;
            *) flag "$img has fixable CRITICAL vulnerabilities (update the image tag or rebuild)" ;;
        esac
    done
    rm -rf "$tmp"
    ok "Full report: $reports/trivy-images.txt"
fi

echo
if [ "$issues" -eq 0 ]; then ok "Security audit finished: no blocking issues."; else warn "Security audit finished with $issues issue(s) to review."; fi
