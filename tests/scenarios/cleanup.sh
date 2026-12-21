#!/usr/bin/env bash
# Removes whatever a scenario run with this RUN_ID left behind (a killed run never reaches its traps):
# its compose projects with their volumes and images, the toolbox image and the cache volumes.
set -euo pipefail
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"
[ -n "${RUN_ID:-}" ] || fail "cleanup needs RUN_ID"

for project in $(docker compose ls -a -q | grep -x -e "icphp-sc-$RUN_ID-.*" || true); do
    docker compose -p "$project" down --volumes --remove-orphans --rmi local --timeout 5 >/dev/null 2>&1 || true
done
for image in $(docker images --format '{{.Repository}}:{{.Tag}}' | grep -e "^s$RUN_ID-" -e "^app-$RUN_ID/" || true); do
    docker rmi -f "$image" >/dev/null 2>&1 || true
done
remove_work "kits-$RUN_ID" "app-$RUN_ID"
KEEP_TOOLS=0 remove_tools
log "removed what run $RUN_ID left"
