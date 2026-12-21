#!/usr/bin/env bash
# Scenario 2: a sample app with two spaces (billing, catalog) on a `--kit=full --ui` project, brought up with
# `docker compose up`. One action (billing.refund-payment) is driven on REST, CLI, MCP and as a job; a job is retried
# then fails; a scheduled job runs; the UI island's generated client calls actions; the FrankenPHP worker restarts.
#
#   tests/scenarios/app.sh        PHP_VERSION=8.5 for the other PHP
set -euo pipefail
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"

TOKEN="scenario-token-$RUN_ID"
name="app-$RUN_ID"
project_dir="$WORK_ROOT/$name"
compose_project="icphp-sc-$RUN_ID-app"
app_image="$name/app:local"

dc() {
    APP_API_TOKEN="$TOKEN" docker compose -p "$compose_project" --project-directory "$project_dir" \
        -f "$project_dir/compose.yaml" -f "$SCENARIOS_DIR/app/compose.scenario.yaml" "$@"
}
cleanup() {
    dc down --volumes --remove-orphans --timeout 5 >/dev/null 2>&1 || true
    docker rmi -f "$app_image" >/dev/null 2>&1 || true
    [ "${KEEP_WORK:-0}" = 1 ] || remove_work "$name"
    remove_tools
}
trap cleanup EXIT

# `call METHOD path body auth` prints "<status> <body>"; auth is api, viewer or none.
call() {
    local method="$1" path="$2" body="$3" auth="$4"
    local header=()
    case "$auth" in
        api) header=(-H "Authorization: Bearer $TOKEN") ;;
        viewer) header=(-H "Authorization: Bearer viewer-$TOKEN") ;;
    esac
    local data=()
    [ "$method" = POST ] && data=(-H 'Content-Type: application/json' -d "$body")
    local out
    out="$(dc exec -T app curl -s -w '\n%{http_code}' -X "$method" "${header[@]+"${header[@]}"}" "${data[@]+"${data[@]}"}" \
        "http://127.0.0.1:8000$path" 2>&1)" || true
    printf '%s %s' "${out##*$'\n'}" "${out%$'\n'*}"
}
refund() { call POST /rest/billing/refund-payment "$1" "${2:-api}"; }

# An anonymous browser call: no Authorization, but the double-submit CSRF cookie and header a page sends.
anonymous_refund() {
    local out
    out="$(dc exec -T app sh -c 'curl -s -c /tmp/jar -o /dev/null http://127.0.0.1:8000/rest/csrf \
        && token="$(awk "/XSRF-TOKEN/ { print \$7 }" /tmp/jar)" \
        && curl -s -w "\n%{http_code}" -b /tmp/jar -H "X-CSRF-Token: $token" -H "Content-Type: application/json" \
            -d "$1" http://127.0.0.1:8000/rest/billing/refund-payment' _ "$1" 2>&1)" || true
    printf '%s %s' "${out##*$'\n'}" "${out%$'\n'*}"
}

# Waits up to $2 seconds for the worker's log to show $1 (a grep pattern) at least $3 times.
worker_logged() {
    local pattern="$1" seconds="$2" times="${3:-1}"
    local deadline=$((SECONDS + seconds))
    until [ "$(dc logs worker 2>&1 | grep -c -- "$pattern")" -ge "$times" ]; do
        [ "$SECONDS" -lt "$deadline" ] || { dc logs --tail 40 worker >&2; return 1; }
        sleep 2
    done
}

mcp_refund() {
    local requests out
    requests='{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-06-18","capabilities":{},"clientInfo":{"name":"scenario","version":"1"}}}
{"jsonrpc":"2.0","method":"notifications/initialized"}
{"jsonrpc":"2.0","id":2,"method":"tools/list"}
{"jsonrpc":"2.0","id":3,"method":"tools/call","params":{"name":"billing_refund_payment","arguments":{"paymentId":3,"amountCents":250}}}'
    # A client keeps stdin open until its last answer arrives; the server drops answers still pending at EOF.
    out="$(dc exec -T -e MCP_REQUESTS="$requests" app sh -c 'out=/tmp/mcp.out; : >"$out"
        { printf "%s\n" "$MCP_REQUESTS"; i=0
          while [ "$i" -lt 90 ] && ! grep -q "\"id\":3" "$out"; do sleep 1; i=$((i + 1)); done; } | php bin/mcp >"$out" 2>&1
        cat "$out"')" || { echo "$out" >&2; return 1; }
    contains "$out" '"catalog_show_product"' "MCP tools/list" \
        && contains "$out" '\"amountCents\":250' "MCP tools/call" \
        && ! grep -q '"isError":true' <<<"$out"
}

log "== sample app (PHP $PHP_VERSION)"
mkdir -p "$WORK_ROOT"
build_tools
if ! tools env CHECK=1 PREPARE_HOOK=/icphp/scenarios/app/customize.sh OUT=/out bash /icphp/scenarios/bin/prepare.sh "$name" \
    --kit=full --database=none --ui >"$WORK_ROOT/app.prepare.log" 2>&1; then
    tail -60 "$WORK_ROOT/app.prepare.log" >&2
    fail "the sample app does not generate, install or pass check"
fi
check "sample app passes check (strict rules, generated types, client)" true

if ! dc build --build-arg "PHP_VERSION=$PHP_VERSION" >"$WORK_ROOT/app.build.log" 2>&1; then
    tail -60 "$WORK_ROOT/app.build.log" >&2
    fail "docker compose build"
fi
if ! dc up -d --wait --wait-timeout 240 >"$WORK_ROOT/app.up.log" 2>&1; then
    cat "$WORK_ROOT/app.up.log" >&2
    dc logs --tail 60 >&2 || true
    fail "docker compose up --wait"
fi
check "app, worker, scheduler and redis are up" contains "$(dc ps --format '{{.Service}} {{.State}}')" 'scheduler running' services

space_order="$(dc exec -T app php -r 'require "vendor/autoload.php"; echo implode(",", App\Infrastructure\AppSpaces::load()->names()->toArray());' 2>&1)"
check "spaces load in dependency order (catalog depends on billing)" same "billing,catalog" "$space_order" "space order"
disabled_dependency="$(dc exec -T app sh -c 'echo "<?php return [\"disabled\" => [\"billing\"]];" >/tmp/spaces.php
    php -r "require \"vendor/autoload.php\"; Icphp\Core\Space\SpaceRegistry::fromConfig(\"src/Spaces\", \"App\\\\Spaces\", \"/tmp/spaces.php\");"' 2>&1)" || true
check "disabling a space another one needs fails at boot" contains "$disabled_dependency" 'depends on "billing", which is disabled' disabled-dependency

# REST: one action, every outcome.
response="$(refund '{"paymentId":1,"amountCents":500}')"
check "REST happy path (200)" contains "$response" '200 ' refund
check "REST returns the refund" contains "$response" '"amountCents":500' refund
check "REST validation failure (422)" contains "$(refund '{"paymentId":"x","amountCents":5}')" '422 ' validation
check "REST unsafe call without a token or CSRF header (403)" contains "$(refund '{"paymentId":1,"amountCents":5}' none)" '403 ' csrf
check "REST anonymous caller (401)" contains "$(anonymous_refund '{"paymentId":1,"amountCents":5}')" '401 ' anonymous
check "REST caller without billing.refund (403)" contains "$(refund '{"paymentId":1,"amountCents":5}' viewer)" '403 ' forbidden
check "REST domain error ExceedsPayment (409)" contains "$(refund '{"paymentId":1,"amountCents":999999}')" '409 ' exceeds
check "REST domain error UnknownPayment (404)" contains "$(refund '{"paymentId":5000,"amountCents":1}')" '404 ' unknown
check "REST error without #[Status] (422)" contains "$(refund '{"paymentId":1,"amountCents":0}')" '422 ' invalid-amount
check "REST public #[Reads] action on GET, anonymous (200)" \
    contains "$(call GET '/rest/catalog/show-product?sku=sku-1' '' none)" '200 ' show-product
check "REST effects travel in the envelope" contains "$(call GET '/rest/catalog/show-product?sku=sku-1' '' none)" 'Product loaded.' effects
check "REST #[Status(410)] on the second space" contains "$(call GET '/rest/catalog/show-product?sku=sku-old' '' none)" '410 ' discontinued

# CLI and MCP: the same action, as a caller.
cli_out="$(dc exec -T app php bin/console billing:refund-payment --payment-id=2 --amount-cents=300 2>&1)" && cli_status=0 || cli_status=$?
check "CLI happy path" same 0 "$cli_status" "CLI exit code"
check "CLI prints the refund" contains "$cli_out" '300' "CLI output"
cli_err="$(dc exec -T app php bin/console billing:refund-payment --payment-id=2 --amount-cents=999999 2>&1)" && cli_status=0 || cli_status=$?
check "CLI domain error exits non-zero" test "$cli_status" -ne 0
check "CLI names the error" contains "$cli_err" 'exceeds_payment' "CLI error"
check "MCP tools/list and tools/call" mcp_refund

# Jobs: the same action queued, a retried then failed job, the scheduler, a worker restart.
check "job dispatch" dc exec -T app php bin/console jobs:dispatch billing.refund-payment --input '{"paymentId":4,"amountCents":1}'
check "job runs on the worker" worker_logged 'Job billing.refund-payment done' 60
check "job dispatch refused for bad input" test "$(dc exec -T app php bin/console jobs:dispatch billing.refund-payment --input '{"paymentId":"x"}' >/dev/null 2>&1; echo $?)" -ne 0
check "failing job dispatch" dc exec -T app php bin/console jobs:dispatch billing.settle-payment --input '{"paymentId":7}'
check "failing job is retried twice, then fails" worker_logged 'Job billing.settle-payment threw RuntimeException: .*(not retried)' 90
check "failing job logged its retries" worker_logged 'Payment gateway unavailable' 5 3
check "scheduled job runs from the scheduler" worker_logged 'Job catalog.reindex-catalog done' 150
check "worker restarts" dc restart --timeout 10 worker
dc exec -T app php bin/console jobs:dispatch billing.refund-payment --input '{"paymentId":6,"amountCents":1}' >/dev/null 2>&1 || true
check "a job runs after the worker restart" worker_logged 'Job billing.refund-payment done' 60 2

# FrankenPHP worker mode: one worker that exits every 3 requests must keep serving.
restarts_ok() {
    local i
    for i in $(seq 1 10); do
        contains "$(call GET /healthz '' none)" '200 ' "healthz $i" || return 1
    done
}
check "FrankenPHP worker serves 10 requests across 3 restarts (MAX_REQUESTS=3)" restarts_ok
check "refund still works after worker restarts" contains "$(refund '{"paymentId":8,"amountCents":5}')" '200 ' refund-after-restart

# The UI island: the page is served, and the island's generated client calls the actions.
check "the page with the island is served" contains "$(call GET / '' none)" 'astro-island' page
island() {
    local network out
    network="$(docker inspect -f '{{range $k, $v := .NetworkSettings.Networks}}{{$k}}{{end}}' "$(dc ps -q app)")"
    # npm writes to the container's own disk: writing node_modules through a Windows bind mount takes many minutes.
    out="$(docker run --rm --network "$network" -e APP_URL=http://app:8000 -v "$project_dir:/project:ro" \
        -v "$NPM_CACHE_VOLUME:/root/.npm" -v "$SCENARIOS_DIR:/icphp/scenarios:ro" "$TOOLS_IMAGE" \
        sh -c 'set -e; mkdir -p /app/.icphp && cp -a /project/.icphp/client /app/.icphp/client
               mkdir /app/frontend && tar -C /project/frontend --exclude ./node_modules -cf - . | tar -C /app/frontend -xf -
               cd /app/frontend
               npm install --no-audit --no-fund >/tmp/npm.log 2>&1 || { tail -20 /tmp/npm.log; exit 1; }
               cp /icphp/scenarios/app/island.mjs island.scenario.mjs
               # @icphp/client is a file: link here, so its `vue` peer must resolve from the frontend, as a bundler does.
               node --preserve-symlinks island.scenario.mjs' 2>&1)" \
        || { echo "$out" >&2; return 1; }
    echo "    $out" >&2
    contains "$out" '"refundWithoutLogin":{"ok":false' island-refund \
        && contains "$out" '"code":"unauthenticated"' island-401 \
        && contains "$out" '"sku":"sku-1"' island-product \
        && contains "$out" '"code":"discontinued"' island-410 \
        && contains "$out" 'Product loaded.' island-toast
}
check "the island's client calls the actions" island

summary "sample app (PHP $PHP_VERSION)"
