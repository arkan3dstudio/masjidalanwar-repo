#!/usr/bin/env bash
# Hentikan dan hapus container + network stack ini. Volume (database) dan kode tetap.
source "$(dirname "$0")/lib.sh"

require_docker
require_env_file

info "Menghentikan stack (volume data tetap)..."
dc --profile '*' down
ok "Berhenti."
