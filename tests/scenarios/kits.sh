#!/usr/bin/env bash
# Scenario 1: every kit and database combination the installer generates, brought up with a real
# `docker compose up`. For each one: migrate, seed, then real requests that only pass when the app reads the
# real database (a seeded payment outside the fixture range, and a fixture id that the database does not hold).
#
#   tests/scenarios/kits.sh [combo...]      PHP_VERSION=8.5 for the other PHP; no combo = all
set -euo pipefail
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"

# name | seed store | installer options
COMBOS=(
    "standard|none|--kit=standard"
    "full-postgres|postgres|--kit=full"
    "full-mysql|mysql|--kit=full --engine=mysql"
    "full-mariadb|mariadb|--kit=full --engine=mariadb"
    "full-sqlite|sqlite|--kit=full --engine=sqlite"
    "cycle-mysql|mysql|--kit=full --orm=cycle --engine=mysql"
    "cycle-sqlite|sqlite|--kit=full --orm=cycle --engine=sqlite"
    "dbal-mariadb|mariadb|--kit=full --orm=dbal --engine=mariadb"
    "document|mongo|--kit=full --database=document"
    "both-dbal|postgres|--kit=full --database=both --orm=dbal"
    "fpm-dbjobs|postgres|--kit=custom --runtime=fpm --jobs=database --database=relational --orm=dbal --docker --app-cli --actions --ui"
)

TOKEN="scenario-token-$RUN_ID"
# A payment the fixture repository does not know (it holds ids 1-1000), with an odd amount.
SEEDED_ID=424242
SEEDED_CENTS=777

selected=("$@")
want() {
    [ ${#selected[@]} -eq 0 ] && return 0
    local name
    for name in "${selected[@]}"; do [ "$name" = "$1" ] && return 0; done
    return 1
}

compose_project=""
project_dir=""
dc() {
    APP_API_TOKEN="$TOKEN" docker compose -p "$compose_project" --project-directory "$project_dir" \
        -f "$project_dir/compose.yaml" -f "$SCENARIOS_DIR/kits/compose.scenario.yaml" "$@"
}

teardown() {
    [ -n "$compose_project" ] || return 0
    dc down --volumes --remove-orphans --timeout 5 >/dev/null 2>&1 || true
    # `down --rmi local` skips images with a custom tag; the app image is tagged <name>/app:local.
    docker rmi -f "$app_image" >/dev/null 2>&1 || true
    compose_project=""
}
cleanup() {
    teardown
    [ "${KEEP_WORK:-0}" = 1 ] || remove_work "kits-$RUN_ID"
    remove_tools
}
trap cleanup EXIT

# POSTs an action and prints "<status> <body>".
call() {
    local path="$1" body="$2" auth="${3:-yes}"
    local header=()
    [ "$auth" = yes ] && header=(-H "Authorization: Bearer $TOKEN")
    local out
    out="$(dc exec -T app curl -s -w '\n%{http_code}' -X POST "${header[@]}" \
        -H 'Content-Type: application/json' -d "$body" "http://127.0.0.1:8000$path" 2>&1)" || true
    printf '%s %s' "${out##*$'\n'}" "${out%$'\n'*}"
}

seed() {
    local store="$1" snake="$2"
    local sql="INSERT INTO payments (id, amount_cents) VALUES ($SEEDED_ID, $SEEDED_CENTS)"
    case "$store" in
        postgres) dc exec -T postgres psql -v ON_ERROR_STOP=1 -U "$snake" -d "$snake" -c "$sql" ;;
        mysql) dc exec -T mysql mysql -u"$snake" -psecret "$snake" -e "$sql" ;;
        mariadb) dc exec -T mariadb mariadb -u"$snake" -psecret "$snake" -e "$sql" ;;
        sqlite) dc exec -T app php -r '$url = getenv("DATABASE_URL"); $pdo = new PDO("sqlite:" . substr($url, strlen("sqlite:///"))); $pdo->exec($argv[1]);' "$sql" ;;
        mongo) dc exec -T mongo mongosh --quiet -u "$snake" -p secret --authenticationDatabase admin "$snake" \
            --eval "db.payments.insertOne({_id: NumberInt($SEEDED_ID), amountCents: NumberInt($SEEDED_CENTS)})" ;;
        *) return 1 ;;
    esac
}

migrate() {
    local options="$1"
    if [ -f "$project_dir/config/migrations.php" ]; then
        dc run --rm -T app console migrations:migrate --no-interaction
    elif [[ "$options" == *--orm=cycle* ]]; then
        # Cycle has no migration command wired; the ORM syncs the tables when the app boots.
        dc exec -T app php bin/console list >/dev/null
    fi
}

run_combo() {
    local name="$1" store="$2" options="$3"
    local dir_name="s${RUN_ID}-$name"
    project_dir="$WORK_ROOT/kits-$RUN_ID/$dir_name"
    compose_project="icphp-sc-$RUN_ID-$name"
    app_image="$dir_name/app:local"
    local snake="${dir_name//-/_}"
    log "== $name ($options)"

    # shellcheck disable=SC2086
    if ! tools env CHECK=1 OUT="/out/kits-$RUN_ID" bash /icphp/scenarios/bin/prepare.sh "$dir_name" $options >"$WORK_ROOT/$name.prepare.log" 2>&1; then
        check "$name: generate and install" false
        tail -120 "$WORK_ROOT/$name.prepare.log" >&2
        return
    fi

    if ! dc build --build-arg "PHP_VERSION=$PHP_VERSION" >"$WORK_ROOT/$name.build.log" 2>&1; then
        check "$name: docker compose build" false
        tail -40 "$WORK_ROOT/$name.build.log" >&2
        return
    fi
    check "$name: docker compose build" true
    if ! dc up -d --wait --wait-timeout 240 >"$WORK_ROOT/$name.up.log" 2>&1; then
        check "$name: docker compose up --wait" false
        cat "$WORK_ROOT/$name.up.log" >&2
        dc ps -a >&2 || true
        dc logs --tail 60 >&2 || true
        return
    fi
    check "$name: docker compose up --wait" true
    check "$name: healthz" contains "$(dc exec -T app curl -fsS http://127.0.0.1:8000/healthz)" '"ok"' healthz
    if grep -q -- '--kit=full' <<<"$options" && ! grep -q -- '--runtime=fpm' <<<"$options"; then
        check "$name: FrankenPHP runs in worker mode" contains "$(dc exec -T app cat /etc/frankenphp/Caddyfile)" 'worker' Caddyfile
    fi
    if ! grep -q -- '--kit=full\|--actions' <<<"$options"; then
        # No actions on HTTP (the standard kit): the kernel answers its own 404, and the app CLI boots.
        check "$name: the kernel answers unknown routes (404)" contains "$(call /billing/refund-payment '{}')" '404 {"error":"not_found"}' kernel
        check "$name: the app CLI runs in the container" contains "$(dc exec -T app php bin/console list 2>&1)" 'Available commands' console
        teardown
        return
    fi

    local prefix=""
    grep -q -- '--ui' <<<"$options" && prefix="/rest"
    local route="$prefix/billing/refund-payment"

    if [ "$store" = none ]; then
        check "$name: refund on the fixture" contains "$(call "$route" '{"paymentId":5,"amountCents":500}')" '200 ' refund
    else
        check "$name: migrate" migrate "$options"
        check "$name: seed" seed "$store" "$snake"
        local response
        response="$(call "$route" "{\"paymentId\":$SEEDED_ID,\"amountCents\":500}")"
        check "$name: refund reads the seeded payment" contains "$response" '200 ' refund
        check "$name: refund returns the seeded id" contains "$response" "$SEEDED_ID" refund
        check "$name: over-refund maps to 409" contains "$(call "$route" "{\"paymentId\":$SEEDED_ID,\"amountCents\":778}")" '409 ' over-refund
        check "$name: a fixture-only id is unknown (404)" contains "$(call "$route" '{"paymentId":5,"amountCents":1}')" '404 ' unknown
    fi
    if [ -n "$prefix" ]; then
        # With a UI the CSRF guard answers an anonymous unsafe call (no token) before authentication.
        check "$name: anonymous without a CSRF token is refused (403)" contains "$(call "$route" '{"paymentId":5,"amountCents":1}' no)" '403 ' anonymous
    else
        check "$name: anonymous is refused (401)" contains "$(call "$route" '{"paymentId":5,"amountCents":1}' no)" '401 ' anonymous
    fi
    check "$name: validation fails with 422" contains "$(call "$route" '{"paymentId":"x"}')" '422 ' validation
    if grep -q -- '--kit=full\|--jobs=' <<<"$options"; then
        check "$name: worker is running" contains "$(dc ps --format '{{.Service}} {{.State}}' worker)" 'running' worker
        local job_id=5 outcome=failed
        [ "$store" != none ] && job_id=$SEEDED_ID outcome=done
        check "$name: job runs on the worker ($outcome)" dispatch_and_wait "$job_id" "$outcome"
    fi
    teardown
}

# Queues the refund as a job and waits for the worker container to log its outcome.
dispatch_and_wait() {
    dc exec -T app php bin/console jobs:dispatch billing.refund-payment --input "{\"paymentId\":$1,\"amountCents\":1}" >&2 || return 1
    local tries=30
    until dc logs worker 2>&1 | grep -q "Job billing.refund-payment $2"; do
        tries=$((tries - 1))
        [ "$tries" -gt 0 ] || { dc logs --tail 30 worker >&2; return 1; }
        sleep 2
    done
}

mkdir -p "$WORK_ROOT/kits-$RUN_ID"
build_tools
for combo in "${COMBOS[@]}"; do
    IFS='|' read -r name store options <<<"$combo"
    want "$name" || continue
    run_combo "$name" "$store" "$options"
done
summary "kits (PHP $PHP_VERSION)"
