#!/usr/bin/env bash
# Load-tests a generated full-kit app (FrankenPHP worker mode, Doctrine on Postgres) built from this checkout.
#
#   bash bench/run.sh                    # default variant, every endpoint, 3 runs each
#   VARIANTS="default jit" bash bench/run.sh
#   BASE_REF=origin/dev VARIANTS="base default" bash bench/run.sh   # this checkout against another ref, same run
#   bash bench/run.sh leak               # 100k requests on one worker setup, worker memory before and after
#   bash bench/run.sh stale              # does a worker serve a row another process changed?
#
# Results: one JSON line per run in bench/results/<timestamp>.jsonl, and a Markdown table on stdout.
# Knobs: RUNS (3), DURATION (20s), VUS (32), FILLER_ACTIONS (0, extra trivial actions in the app), BASE_REF (unset),
# BENCH_APP_CPUS (0-3), BENCH_DB_CPUS (4-5), BENCH_LOAD_CPUS (6-11).
# A variant is knobs joined by "+": default, base (the BASE_REF image), jit, preload, workers-N, threads-N,
# max-requests-N (e.g. "jit+workers-8").
# Every container, volume and image it makes is removed on exit.
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"
MODE="${1:-load}"
RUNS="${RUNS:-3}"
DURATION="${DURATION:-20s}"
VUS="${VUS:-32}"
VARIANTS="${VARIANTS:-default}"
ENDPOINTS="${ENDPOINTS:-healthz hello read post post-invalid}"

export COMPOSE_PROGRESS=quiet
export BENCH_PROJECT="icphp-bench-$$"
export BENCH_TOKEN="bench-$(od -An -N16 -tx1 /dev/urandom | tr -d ' \n')"
# Relative paths only: Git Bash on Windows rewrites absolute ones in arguments, which breaks paths inside containers.
export MSYS_NO_PATHCONV=1
WORK=".work/$$"
mkdir -p "$WORK"
mkdir -p results
RESULTS="results/$(date -u +%Y%m%dT%H%M%SZ).jsonl"
IMAGES=()

log() { printf '\033[0;36m[bench]\033[0m %s\n' "$*" >&2; }

# The default CPU sets need 12 CPUs; set the BENCH_*_CPUS knobs on a smaller machine.
cpus="$(docker info --format '{{.NCPU}}')"
if [ -z "${BENCH_LOAD_CPUS:-}" ] && [ "$cpus" -lt 12 ]; then
    echo "Docker has $cpus CPUs; the default CPU sets need 12. Set BENCH_APP_CPUS, BENCH_DB_CPUS and BENCH_LOAD_CPUS." >&2
    exit 1
fi

cleanup() {
    docker compose --profile load down -v --remove-orphans >/dev/null 2>&1 || true
    docker rmi -f "${IMAGES[@]}" >/dev/null 2>&1 || true
    rm -rf "$WORK"
}
trap cleanup EXIT

# A variant is the app image plus runtime knobs. Knobs only change env and php.ini, so one image serves them all.
export BENCH_ENV_FILE="$WORK/variant.env"  # relative to bench/, like compose.yaml
variant_env() {
    export BENCH_IMAGE="$APP_IMAGE"
    export BENCH_INI=./ini/none.ini
    : > "$BENCH_ENV_FILE"
    local knob
    for knob in ${1//+/ }; do
        case "$knob" in
            default) ;;
            base) export BENCH_IMAGE="${BASE_IMAGE:?the base knob needs BASE_REF}" ;;
            jit) export BENCH_INI=./ini/jit.ini ;;
            preload) export BENCH_INI=./ini/preload.ini ;;
            workers-*) echo "FRANKENPHP_WORKERS=${knob#workers-}" >> "$BENCH_ENV_FILE" ;;
            threads-*) echo "FRANKENPHP_THREADS=${knob#threads-}" >> "$BENCH_ENV_FILE" ;;
            max-requests-*) echo "MAX_REQUESTS=${knob#max-requests-}" >> "$BENCH_ENV_FILE" ;;
            *) echo "Unknown variant knob \"$knob\"." >&2; exit 1 ;;
        esac
    done
}

# Generates the full-kit app from the framework in $1 and builds its own Dockerfile (target prod) as image $2.
build_app() {
    local src="$1" tag="$2" gen="$WORK/gen-${2##*:}"
    docker build -q -f Dockerfile --build-arg "FILLER_ACTIONS=${FILLER_ACTIONS:-0}" --target out -o "type=local,dest=$gen" "$src" >/dev/null
    # The app's `vendor` stage would fetch icphp/framework from GitHub; the generator already installed it from $src.
    # The app's .dockerignore keeps vendor/ out of its own context.
    docker build -q --target prod --build-context "vendor=$gen" -f "$gen/app/docker/app/Dockerfile" -t "$tag" "$gen/app" >/dev/null
    IMAGES+=("$tag")
}

export APP_IMAGE="icphp-bench-app:$$"
log "building the app from this checkout"
build_app .. "$APP_IMAGE"
if [ -n "${BASE_REF:-}" ]; then
    export BASE_IMAGE="icphp-bench-app:base-$$"
    log "building the app from $BASE_REF"
    mkdir -p "$WORK/base/bench"
    # A throwaway index, so the shared checkout's own index and files stay untouched; not git archive, which drops tools/.
    # `pwd -W` is Git Bash's Windows form of the path, which git.exe needs; Linux has no -W.
    index="$(pwd -W 2>/dev/null || pwd)/$WORK/base.index"
    GIT_INDEX_FILE="$index" git -C .. read-tree "$BASE_REF"
    GIT_INDEX_FILE="$index" git -C .. checkout-index -a --prefix="bench/$WORK/base/"
    cp -r app "$WORK/base/bench/"
    build_app "$WORK/base" "$BASE_IMAGE"
fi

start_app() {
    docker compose up -d --wait app >/dev/null
}

stop_app() {
    docker compose rm -sf app >/dev/null
}

variant_env default
log "migrating and seeding 1000 payments"
docker compose up -d --wait postgres redis >/dev/null
docker compose run --rm --no-deps app console migrations:migrate --no-interaction >/dev/null
docker compose exec -T postgres psql -q -U bench -d bench -c \
    'INSERT INTO payments (id, amount_cents) SELECT i, 10000 FROM generate_series(1, 1000) AS i' >/dev/null

k6() {
    docker compose --profile load run --rm -T \
        -e ENDPOINT="$1" -e VARIANT="$2" -e VUS="$VUS" -e DURATION="$3" \
        k6 run --quiet --no-color /bench/k6.js | grep "^{"
}

# Proves the setting is live inside the worker, so a number is never credited to a knob that was silently off.
hello() {
    docker compose exec -T app curl -fsS -H "Authorization: Bearer $BENCH_TOKEN" http://127.0.0.1:8000/bench/hello
}

if [ "$MODE" = "stale" ]; then
    # Every worker reads payment 1, another process changes it, then every worker reads it again.
    variant_env "${VARIANTS%% *}"
    start_app
    read_one() { docker compose exec -T app curl -fsS -H "Authorization: Bearer $BENCH_TOKEN" 'http://127.0.0.1:8000/bench/show-payment?id=1'; }
    for _ in $(seq 20); do read_one >/dev/null; done
    docker compose exec -T postgres psql -q -U bench -d bench -c 'UPDATE payments SET amount_cents = 4242 WHERE id = 1' >/dev/null
    stale=0
    for _ in $(seq 20); do read_one | grep -q '"amountCents":4242' || stale=$((stale + 1)); done
    printf '{"stale":true,"variant":"%s","stale_reads":%d,"of":20}\n' "${VARIANTS%% *}" "$stale" | tee -a "$RESULTS"
    exit 0
fi

if [ "$MODE" = "leak" ]; then
    variant_env "${VARIANTS%% *}+max-requests-${MAX_REQUESTS_LEAK:-1000000}"
    start_app
    k6 read leak-warmup 10s >/dev/null
    before="$(hello)"
    for endpoint in read post hello; do
        log "100k requests on $endpoint"
        docker compose --profile load run --rm -T -e ENDPOINT="$endpoint" -e VARIANT="leak-${VARIANTS%% *}" -e DURATION=30m \
            k6 run --quiet --no-color --vus "$VUS" --iterations 100000 /bench/k6.js | grep '^{' | tee -a "$RESULTS"
    done
    after="$(hello)"
    rss="$(docker compose exec -T app sh -c 'ps -o rss= -C frankenphp' | tr -d ' ')"
    printf '{"leak":true,"before":%s,"after":%s,"rss_kb":%s}\n' "$before" "$after" "$rss" | tee -a "$RESULTS"
    exit 0
fi

# Rounds interleave the variants (A B C, A B C, ...), so drift on a busy machine hits each one alike.
for run in $(seq "$RUNS"); do
    for variant in $VARIANTS; do
        variant_env "$variant"
        start_app
        log "round $run, $variant: $(hello)"
        for endpoint in $ENDPOINTS; do
            k6 "$endpoint" "$variant" 5s >/dev/null
            k6 "$endpoint" "$variant" "$DURATION" | sed "s/^{/{\"round\":$run,/" | tee -a "$RESULTS" >&2
        done
        stop_app
    done
done

summarize() {
    # Median of each metric over the rounds, per variant and endpoint. "vs first" is the median of each round's req/s
    # over the first variant's in that round: paired, so it holds up when the whole machine speeds up or slows down.
    docker run --rm -i php:8.4-cli-alpine php -r '
        $rows = array_map(fn ($l) => json_decode($l, true), array_filter(file("php://stdin", FILE_IGNORE_NEW_LINES)));
        $groups = [];
        foreach ($rows as $r) { $groups[$r["variant"]][$r["endpoint"]][] = $r; }
        $median = function (array $xs) { sort($xs); $n = count($xs); return $n % 2 ? $xs[intdiv($n, 2)] : ($xs[$n / 2 - 1] + $xs[$n / 2]) / 2; };
        $first = array_key_first($groups);
        echo "| variant | endpoint | req/s | req/s range | vs first | p50 ms | p99 ms | runs |\n|---|---|---:|---:|---:|---:|---:|---:|\n";
        foreach ($groups as $variant => $endpoints) {
            foreach ($endpoints as $endpoint => $runs) {
                $rps = array_column($runs, "rps");
                $base = array_column($groups[$first][$endpoint] ?? [], "rps", "round");
                $ratios = [];
                foreach ($runs as $r) { if (isset($r["round"], $base[$r["round"]])) { $ratios[] = $r["rps"] / $base[$r["round"]]; } }
                $vs = $ratios === [] ? "-" : sprintf("%+.1f%%", ($median($ratios) - 1) * 100);
                printf("| %s | %s | %d | %d-%d | %s | %.2f | %.2f | %d |\n", $variant, $endpoint, $median($rps), min($rps), max($rps),
                    $vs, $median(array_column($runs, "p50")), $median(array_column($runs, "p99")), count($runs));
            }
        }'
}
summarize < "$RESULTS"
