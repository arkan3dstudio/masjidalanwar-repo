#!/usr/bin/env bash
# Show containers, health, published ports and current resource usage.
source "$(dirname "$0")/lib.sh"

require_docker
require_env_file

info "Proyek: $(app_path)"
info "Profiles      : ${COMPOSE_PROFILES:-$(env_get COMPOSE_PROFILES)}"
echo
dc --profile '*' ps --format 'table {{.Service}}\t{{.Status}}\t{{.Ports}}'
echo
ids="$(dc --profile '*' ps -q)"
if [ -n "$ids" ]; then
    # shellcheck disable=SC2086
    docker stats --no-stream --format 'table {{.Name}}\t{{.CPUPerc}}\t{{.MemUsage}}\t{{.MemPerc}}\t{{.PIDs}}' $ids
else
    info "No containers running."
fi
