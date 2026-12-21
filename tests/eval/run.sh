#!/usr/bin/env bash
# Agent eval: a coding agent gets a fresh generated app and a task; the result must pass the scenario's assertions.
# Not part of CI. Needs Docker, bash and, for --agent, a Linux, macOS or WSL host with PHP 8.4+ for the agent's own runs.
#
#   tests/eval/run.sh --reference                      prove the assertions pass on a scripted solution (no agent)
#   tests/eval/run.sh --agent 'claude -p "$(cat "$EVAL_PROMPT_FILE")" --permission-mode acceptEdits'
#   tests/eval/run.sh --agent 'codex exec "$(cat "$EVAL_PROMPT_FILE")"' --scenario cancel-order
#
# The agent command runs with the generated app as its working directory and these variables set:
#   EVAL_PROMPT_FILE  the task text    EVAL_APP_DIR  the app folder    EVAL_APP  the app's name (its launcher: ./$EVAL_APP)
# Any command that reads the prompt and edits files works. Exit code 0 means every assertion passed.
set -euo pipefail

EVAL_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
source "$EVAL_DIR/../scenarios/lib.sh"

mode=""
agent=""
scenario="cancel-order"
while [ $# -gt 0 ]; do
    case "$1" in
        --reference) mode=reference ;;
        --agent) mode=agent; agent="${2:?--agent needs a command}"; shift ;;
        --scenario) scenario="${2:?--scenario needs a name}"; shift ;;
        *) fail "unknown option $1 (see the header of tests/eval/run.sh)" ;;
    esac
    shift
done
[ -n "$mode" ] || fail "pass --reference or --agent '<command>'"
[ -d "$EVAL_DIR/scenarios/$scenario" ] || fail "no scenario $scenario in tests/eval/scenarios"

EVAL_MOUNT=(-v "$(cd "$EVAL_DIR" && host_pwd):/icphp/eval:ro")
# The toolbox with the eval folder mounted; `eval_tools [-v host:container ...] -- command args...`.
eval_tools() {
    local mounts=()
    while [ "$1" != "--" ]; do mounts+=("$1"); shift; done
    shift
    docker run --rm -i \
        -v "$WORK_ROOT:/out" -v "$SCENARIOS_DIR:/icphp/scenarios:ro" "${EVAL_MOUNT[@]}" \
        "${SOURCE_MOUNTS[@]}" "${mounts[@]}" \
        -v "$COMPOSER_CACHE_VOLUME:/root/.composer/cache" -v "$NPM_CACHE_VOLUME:/root/.npm" \
        -e "SCENARIO_PHP=$PHP_VERSION" -e COMPOSER_PROCESS_TIMEOUT=1800 \
        "$TOOLS_IMAGE" "$@"
}

APP=eval
APP_DIR="$WORK_ROOT/eval-$RUN_ID"
cleanup() {
    remove_tools
    remove_work "eval-$RUN_ID"
}
trap cleanup EXIT
build_tools
mkdir -p "$WORK_ROOT"

# A standard-kit app with actions: the same one a user gets from `icphp new`. vendor/ stays so check and test run at once.
prepare='OUT=none bash /icphp/scenarios/bin/prepare.sh eval --kit=standard --actions --mcp --runtime=worker >/tmp/eval-new.log 2>&1 || { tail -40 /tmp/eval-new.log >&2; exit 1; }'

if [ "$mode" = reference ]; then
    log "reference solution for $scenario"
    eval_tools -- bash -c "$prepare"' && cd /tmp/eval && bash /icphp/eval/scenarios/'"$scenario"'/reference.sh >/tmp/eval-ref.log 2>&1 || { tail -40 /tmp/eval-ref.log >&2; exit 1; }
        cd /tmp/eval && source /icphp/scenarios/lib.sh && source /icphp/eval/scenarios/'"$scenario"'/assert.sh && summary "eval '"$scenario"' (reference)"'
    exit $?
fi

log "preparing the app in $APP_DIR"
rm -rf "$APP_DIR"
eval_tools -- bash -c "$prepare"' && rsync -a /tmp/eval/ /out/eval-'"$RUN_ID"'/'
cp "$EVAL_DIR/scenarios/$scenario/prompt.md" "$WORK_ROOT/eval-$RUN_ID.prompt.md"

log "running the agent"
(
    cd "$APP_DIR"
    export EVAL_PROMPT_FILE="$WORK_ROOT/eval-$RUN_ID.prompt.md" EVAL_APP_DIR="$APP_DIR" EVAL_APP="$APP"
    bash -c "$agent"
) || log "the agent exited with a failure; asserting anyway"

log "asserting"
eval_tools -v "$APP_DIR:/tmp/eval" -- bash -c \
    'cd /tmp/eval && source /icphp/scenarios/lib.sh && source /icphp/eval/scenarios/'"$scenario"'/assert.sh && summary "eval '"$scenario"'"'
