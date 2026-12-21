#!/usr/bin/env bash
# Runs inside the toolbox. prepare.sh already hand-edits docker/app/Dockerfile (the path-repository shim), which
# makes it a hand-edited managed file for the rest of the run.
set -euo pipefail
source /icphp/scenarios/lib.sh

icphp() { php /icphp/packages/installer/bin/icphp "$@"; }
dir=/tmp/life
cd /tmp

check "icphp new (standard kit, with actions)" sh -c \
    'OUT=none bash /icphp/scenarios/bin/prepare.sh life --kit=standard --actions --runtime=worker >/tmp/life-new.log 2>&1 || { tail -40 /tmp/life-new.log >&2; exit 1; }'
cd "$dir"

install() {
    composer install --no-progress --no-interaction --working-dir=.cli >/tmp/life-install.log 2>&1 \
        && composer update --no-progress --no-interaction >>/tmp/life-install.log 2>&1 \
        && php .cli/console generate >>/tmp/life-install.log 2>&1 \
        || { tail -40 /tmp/life-install.log >&2; return 1; }
}
passes_check() { ./life check >/tmp/life-check.log 2>&1 || { tail -60 /tmp/life-check.log >&2; return 1; }; }
check "the new project passes check" passes_check

check "make:action CancelOrder in a new space" ./life make:action CancelOrder --space=Orders
check "make:action wrote the action" test -f src/Spaces/Orders/Actions/CancelOrder.php
check "make:action wrote its input DTO" sh -c 'ls src/Spaces/Orders/Dto/ | grep -q .'
check "generate after make:action" install
check "the project with the new action passes check" passes_check
check "make:action refuses to overwrite" sh -c '! ./life make:action CancelOrder --space=Orders >/dev/null 2>&1'

ui_out="$(icphp add ui --dir=. --no-interaction 2>&1)" && ui_status=0 || ui_status=$?
echo "$ui_out" | sed 's/^/    /' >&2
check "icphp add ui" same 0 "$ui_status" "add ui exit code"
check "add ui wrote the frontend" test -f frontend/package.json
check "add ui kept the hand-edited Dockerfile" grep -q '^COPY .icphp/ ./.icphp/' docker/app/Dockerfile
check "add ui put the new Dockerfile beside it" test -f docker/app/Dockerfile.icphp-new
check "add ui named the conflict" contains "$ui_out" 'Dockerfile was edited by hand' add-ui
check "install and generate after add ui" install
check "the generated client exists" test -f frontend/src/client.ts
check "the client lists the new action" grep -q 'ordersCancelOrder' frontend/src/client.ts
check "the project with ui passes check" passes_check

# Upgrade over hand edits: one managed file the user changed, one they did not.
printf '\n# Hand edit: our own service lives elsewhere.\n' >>compose.yaml
cp compose.yaml /tmp/compose.hand-edited
rm -f docker/app/Dockerfile.icphp-new
jobs_out="$(icphp add jobs redis --dir=. --no-interaction 2>&1)" && jobs_status=0 || jobs_status=$?
echo "$jobs_out" | sed 's/^/    /' >&2
check "icphp add jobs redis" same 0 "$jobs_status" "add jobs exit code"
check "the hand-edited compose.yaml is kept" same "$(cat /tmp/compose.hand-edited)" "$(cat compose.yaml)" compose.yaml
check "compose.yaml.icphp-new holds the new version" grep -q 'worker' compose.yaml.icphp-new
check "add jobs named the conflict" contains "$jobs_out" 'compose.yaml was edited by hand' add-jobs
check "untouched managed files were updated in place (no other .icphp-new)" sh -c \
    '! find . -name "*.icphp-new" -not -path "./vendor/*" | grep -v -x -e ./compose.yaml.icphp-new -e ./docker/app/Dockerfile.icphp-new'
check "install and generate after the upgrade" install
check "the upgraded project passes check" passes_check

summary "lifecycle"
