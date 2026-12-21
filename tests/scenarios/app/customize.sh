#!/usr/bin/env bash
# PREPARE_HOOK for the sample app: lays the overlay over a fresh `--kit=full --ui` project, and gives the API a
# second, authenticated caller without billing.refund ("Bearer viewer-<token>"), so 403 can be tested.
set -euo pipefail
work="$1"
source /icphp/scenarios/lib.sh
retry cp -a /icphp/scenarios/app/overlay/. "$work/"
php -r '
$file = $argv[1];
$code = file_get_contents($file);
$return = "        if (!hash_equals(\x27Bearer \x27 . \$token, \$authorization)) {";
$viewer = "        if (hash_equals(\x27Bearer viewer-\x27 . \$token, \$authorization)) {\n            return GrantedCaller::of(\x27viewer\x27, \x27catalog.reindex\x27);\n        }\n\n";
if (!str_contains($code, $return)) {
    fwrite(STDERR, "customize: httpCaller not found in $file\n");
    exit(1);
}
file_put_contents($file, str_replace($return, $viewer . $return, $code));
' "$work/src/Infrastructure/App.php"
