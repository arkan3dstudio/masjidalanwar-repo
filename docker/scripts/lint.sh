#!/usr/bin/env bash
# Cek statis konfigurasi Docker: sintaks bash, CRLF, validitas compose.
set -uo pipefail
cd "$(dirname "$0")/.."
fails=0
err="$(mktemp)"
for f in scripts/*.sh php/*.sh node/*.sh; do
    if bash -n "$f" 2>"$err"; then echo "PASS  bash -n $f"; else echo "FAIL  bash -n $f: $(cat "$err")"; fails=$((fails+1)); fi
done
if grep -rIl $'\r' --exclude-dir=backups --exclude-dir=secrets --exclude-dir=reports . ../Makefile ../.dockerignore >/dev/null; then
    echo "FAIL  ada line ending CRLF"; fails=$((fails+1))
else
    echo "PASS  tanpa CRLF"
fi
for files in "compose.yaml:compose.dev.yaml" "compose.yaml:compose.prod.yaml"; do
    if APP_ENV_FILE=/dev/null COMPOSE_FILE="$files" docker compose --profile '*' config --quiet 2>"$err"; then
        echo "PASS  compose config ($files)"
    else
        echo "FAIL  compose config ($files): $(cat "$err")"; fails=$((fails+1))
    fi
done
rm -f "$err"
exit "$fails"
