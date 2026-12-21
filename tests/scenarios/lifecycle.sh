#!/usr/bin/env bash
# Scenario 4: a project's life with the installer: `icphp new` -> `make:action` -> `icphp add ui` -> `check`, then an
# upgrade (`icphp add jobs`) over hand-edited files, which must be kept with the new version beside them as .icphp-new.
#   PHP_VERSION=8.5 for the other PHP.
set -euo pipefail
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"

trap remove_tools EXIT
build_tools
tools bash /icphp/scenarios/lifecycle/run.sh
