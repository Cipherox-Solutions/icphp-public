#!/usr/bin/env bash
# Runs in the project folder inside the toolbox, after the agent (or reference.sh) is done. Needs lib.sh's `check`.
set -euo pipefail

gate() { php .cli/console check >/tmp/eval-check.log 2>&1 || { tail -60 /tmp/eval-check.log >&2; return 1; }; }
suite() { vendor/bin/pest >/tmp/eval-test.log 2>&1 || { tail -60 /tmp/eval-test.log >&2; return 1; }; }
permissions() { php bin/console permissions:list --format=json; }
commands() { php bin/console list --raw; }

json_check() {
    php .cli/vendor/bin/icphp-core check --format=json --phpstan=.cli/vendor/bin/phpstan >/tmp/eval-check.json 2>&1 \
        && php -r '$d = json_decode(file_get_contents("/tmp/eval-check.json"), false, 512, JSON_THROW_ON_ERROR); exit($d->ok === true && $d->count === 0 ? 0 : 1);'
}
dev_mcp() {
    local requests
    requests='{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2024-11-05","capabilities":{},"clientInfo":{"name":"eval","version":"1"}}}
{"jsonrpc":"2.0","method":"notifications/initialized"}
{"jsonrpc":"2.0","id":2,"method":"tools/call","params":{"name":"permissions_list","arguments":{}}}'
    { printf '%s\n' "$requests"; sleep 8; } | timeout 60 php bin/mcp --dev >/tmp/eval-mcp.out 2>&1 || true
    grep -q 'orders.cancel-order' /tmp/eval-mcp.out
}

check "check passes" gate
check "tests pass" suite
check "the permission exists" contains "$(permissions)" '"orders.cancel-order"' permissions
not_public() { permissions | php -r '$d = json_decode(stream_get_contents(STDIN), false, 512, JSON_THROW_ON_ERROR); foreach ($d->public as $id) { if (str_starts_with($id, "orders.")) { exit(1); } }'; }
check "the action is not public" not_public
check "the action is a console command" contains "$(commands)" 'orders:cancel-order' commands
check "a test names the action" grep -rqE 'CancelOrder' tests
check "no PHPStan baseline or ignore was added" sh -c '! grep -rqE "@phpstan-ignore|ignoreErrors|baseline" src tests phpstan.neon'
check "check --format=json reports ok" json_check
check "the dev MCP server lists the new permission" dev_mcp
