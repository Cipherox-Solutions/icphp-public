#!/usr/bin/env bash
# Scenario 3: one small app per strict rule; `check` must fail with the rule's id (advisory rules: be printed).
# Also a stale generated type and a refused Eloquent request.   PHP_VERSION=8.5 for the other PHP.
set -euo pipefail
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"

trap remove_tools EXIT
build_tools
tools bash /icphp/scenarios/negative/run.sh "$@"
