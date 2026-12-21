#!/usr/bin/env bash
# Runs inside the toolbox: one clean project, then one copy per fixture in negative/<rule>/ laid over it.
# `check` must fail naming the rule; the advisory rules must be printed by `check` without failing it.
set -euo pipefail
source /icphp/scenarios/lib.sh

base=/tmp/neg-base
OUT=none bash /icphp/scenarios/bin/prepare.sh neg-base --kit=full --database=none >/tmp/neg-prepare.log 2>&1 \
    || { tail -40 /tmp/neg-prepare.log; fail "prepare"; }

# Prints check's combined output to /tmp/<case>.log and returns its exit code.
run_check() {
    local dir="$1" case="$2"
    (cd "$dir" && php .cli/console check) >"/tmp/$case.log" 2>&1
}

clean_passes() { run_check "$base" clean || { tail -60 /tmp/clean.log >&2; return 1; }; }
check "clean project passes check" clean_passes

copy_of() {
    rm -rf "/tmp/neg-$1"
    cp -a "$base" "/tmp/neg-$1"
}

fails_with() {
    local rule="$1"
    copy_of "$rule"
    retry cp -a "/icphp/scenarios/negative/$rule/." "/tmp/neg-$rule/"
    if run_check "/tmp/neg-$rule" "$rule"; then
        echo "    check passed" >&2
        return 1
    fi
    grep -q "icphp\.$rule" "/tmp/$rule.log" || { tail -40 "/tmp/$rule.log" >&2; return 1; }
}

warns_with() {
    local rule="$1"
    copy_of "$rule"
    retry cp -a "/icphp/scenarios/negative/$rule/." "/tmp/neg-$rule/"
    run_check "/tmp/neg-$rule" "$rule" || { echo "    an advisory rule failed check" >&2; tail -40 "/tmp/$rule.log" >&2; return 1; }
    grep -q "\[icphp\.$rule\]" "/tmp/$rule.log" || { tail -40 "/tmp/$rule.log" >&2; return 1; }
}

# `run.sh [case...]` runs only the named cases (rule ids, stale, eloquent); none runs all.
selected=" $* "
want() { [ "$selected" = "  " ] || [[ "$selected" == *" $1 "* ]]; }

for rule in classNotFinal dtoNotFinalReadonly typeDocblock arrayInPublicApi spacesDependOnSurfaces undeclaredSpaceDependency missingThrows actionWithoutAccess; do
    want "$rule" && check "check fails with icphp.$rule" fails_with "$rule"
done
for rule in failureReturn discardedResult; do
    want "$rule" && check "check warns icphp.$rule and still passes" warns_with "$rule"
done

stale_type_fails() {
    copy_of stale
    local file=/tmp/neg-stale/src/Spaces/Billing/Actions/RefundResult.php
    sed -i 's/final class RefundResult/final class RefundResult \/\/ edited by hand/' "$file"
    grep -q 'edited by hand' "$file" || { echo "    could not edit $file" >&2; return 1; }
    if run_check /tmp/neg-stale stale; then return 1; fi
    grep -qi 'stale' /tmp/stale.log || { tail -20 /tmp/stale.log >&2; return 1; }
}
want stale && check "check fails on a stale generated type" stale_type_fails

eloquent_refused() {
    cd /tmp
    if php /icphp/packages/installer/bin/icphp new neg-eloquent --no-interaction --kit=full --orm=eloquent >/tmp/eloquent.log 2>&1; then
        return 1
    fi
    grep -q 'Eloquent is not offered' /tmp/eloquent.log || { cat /tmp/eloquent.log >&2; return 1; }
    [ ! -e /tmp/neg-eloquent ] || { echo "    a project was written anyway" >&2; return 1; }
}
want eloquent && check "icphp new refuses --orm=eloquent" eloquent_refused

summary "negative"
