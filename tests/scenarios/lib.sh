# Shared helpers for the scenario scripts. Sourced, never run.
# Every scenario runs in Docker; this file only orchestrates from the host shell.
set -euo pipefail

# `pwd -W` gives Docker a Windows path under Git Bash, where path conversion is off (below).
host_pwd() { pwd -W 2>/dev/null || pwd; }
SCENARIOS_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && host_pwd)"
REPO_ROOT="$(cd "$SCENARIOS_DIR/../.." && host_pwd)"
PHP_VERSION="${PHP_VERSION:-8.4}"
RUN_ID="${RUN_ID:-$$}"
# KEEP_TOOLS=1 reuses (and keeps) a fixed tag between local runs.
TOOLS_IMAGE="${TOOLS_IMAGE:-icphp-scenarios-tools:${PHP_VERSION}-${RUN_ID}}"
# Generated projects live here on the host, because `docker compose` builds them from the host's daemon.
WORK_ROOT="${SCENARIOS_WORK:-$REPO_ROOT/.local/scenarios}"
# CACHE_ID shares the package caches across runs (a slow or flaky network); cleanup removes them with the run's id.
COMPOSER_CACHE_VOLUME="icphp-scenarios-composer-${CACHE_ID:-$RUN_ID}"
NPM_CACHE_VOLUME="icphp-scenarios-npm-${CACHE_ID:-$RUN_ID}"

PASSED=0
FAILED=0
FAILURES=()

log() { printf '\033[0;36m[scenarios]\033[0m %s\n' "$*" >&2; }
fail() { printf '\033[0;31m[scenarios] FAIL\033[0m %s\n' "$*" >&2; exit 1; }

# Records one named check: `check "name" command args...`. A failing check never stops the scenario.
check() {
    local name="$1"
    shift
    if "$@"; then
        PASSED=$((PASSED + 1))
        printf '\033[0;32m  ok\033[0m %s\n' "$name" >&2
    else
        FAILED=$((FAILED + 1))
        FAILURES+=("$name")
        printf '\033[0;31m  FAIL\033[0m %s\n' "$name" >&2
    fi
}

summary() {
    local title="$1"
    printf '\n%s: %d passed, %d failed\n' "$title" "$PASSED" "$FAILED" >&2
    local failure
    for failure in "${FAILURES[@]+"${FAILURES[@]}"}"; do
        printf '  failed: %s\n' "$failure" >&2
    done
    [ "$FAILED" -eq 0 ]
}

# Git Bash on Windows rewrites /paths in arguments; the scripts pass container paths verbatim.
export MSYS_NO_PATHCONV=1

build_tools() {
    if [ "${KEEP_TOOLS:-0}" = 1 ] && docker image inspect "$TOOLS_IMAGE" >/dev/null 2>&1; then
        log "reusing $TOOLS_IMAGE"
        return
    fi
    log "building $TOOLS_IMAGE"
    # Plain progress to a log: `docker build -q` stalled at 0 steps on a loaded Docker Desktop.
    mkdir -p "$WORK_ROOT"
    docker build --progress=plain -f "$SCENARIOS_DIR/docker/Dockerfile" --build-arg "PHP_VERSION=$PHP_VERSION" \
        -t "$TOOLS_IMAGE" "$REPO_ROOT" >"$WORK_ROOT/tools-$PHP_VERSION.build.log" 2>&1 \
        || fail "toolbox build failed; see $WORK_ROOT/tools-$PHP_VERSION.build.log"
}

# The live sources shadow the copies baked into the toolbox, so a reused image never tests stale code.
# Installer and client keep their image-built vendor/ and dist/; the rest are copied without vendor/.
SOURCE_MOUNTS=(
    -v "$REPO_ROOT/packages/installer/src:/icphp/packages/installer/src:ro"
    -v "$REPO_ROOT/packages/installer/stubs:/icphp/packages/installer/stubs:ro"
)
for package in core actions rest cli mcp jobs infrastructure; do
    SOURCE_MOUNTS+=(-v "$REPO_ROOT/packages/$package:/icphp/packages/$package:ro")
done

# Runs a command in the toolbox with the work root mounted at /out and the package caches in volumes.
tools() {
    docker run --rm -i \
        -v "$WORK_ROOT:/out" \
        -v "$SCENARIOS_DIR:/icphp/scenarios:ro" \
        "${SOURCE_MOUNTS[@]}" \
        -v "$COMPOSER_CACHE_VOLUME:/root/.composer/cache" \
        -v "$NPM_CACHE_VOLUME:/root/.npm" \
        -e "SCENARIO_PHP=$PHP_VERSION" \
        -e COMPOSER_PROCESS_TIMEOUT=1800 \
        "$TOOLS_IMAGE" "$@"
}

# `remove_work name...` deletes folders under WORK_ROOT. Containers write them as root, which a Linux host
# user cannot delete, so whatever rm leaves goes through a container: the toolbox, or alpine once that is gone.
remove_work() {
    local name image pulled=0
    for name in "$@"; do
        [ -e "$WORK_ROOT/$name" ] || continue
        rm -rf "${WORK_ROOT:?}/$name" 2>/dev/null && continue
        image="$TOOLS_IMAGE"
        if ! docker image inspect "$image" >/dev/null 2>&1; then
            image=alpine:3
            docker image inspect "$image" >/dev/null 2>&1 || pulled=1
        fi
        docker run --rm -v "$WORK_ROOT:/out" --entrypoint rm "$image" -rf "/out/$name" \
            || fail "cannot remove $WORK_ROOT/$name"
    done
    [ "$pulled" = 0 ] || docker rmi -f alpine:3 >/dev/null 2>&1 || true
}

remove_tools() {
    [ "${KEEP_TOOLS:-0}" = 1 ] || docker rmi -f "$TOOLS_IMAGE" >/dev/null 2>&1 || true
    [ -n "${CACHE_ID:-}" ] || docker volume rm -f "$COMPOSER_CACHE_VOLUME" "$NPM_CACHE_VOLUME" >/dev/null 2>&1 || true
}

# Docker Desktop's file sharing sometimes fails a read with ENOMEM under memory pressure: `retry cmd args...`.
retry() {
    local attempt
    for attempt in 1 2 3; do
        "$@" && return 0
        printf '    retrying (%d) %s\n' "$attempt" "$*" >&2
        sleep 5
    done
    return 1
}

# Equality with a readable message: `same expected actual what`.
same() {
    if [ "$1" != "$2" ]; then
        printf '    expected %s to be [%s], got [%s]\n' "$3" "$1" "$2" >&2
        return 1
    fi
}

# Substring match with a readable message: `contains haystack needle what`.
contains() {
    if [[ "$1" != *"$2"* ]]; then
        printf '    expected %s to contain [%s], got: %s\n' "$3" "$2" "${1:0:600}" >&2
        return 1
    fi
}
