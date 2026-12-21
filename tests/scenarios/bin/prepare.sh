#!/usr/bin/env bash
# Runs inside the toolbox: generates one project with the installer, installs it, writes its generated types,
# and copies it to $OUT/<name> (default /out, without vendor/) so the host's `docker compose build` can use it.
#
#   prepare.sh <name> [installer options...]
#
# Packagist has no icphp/* yet, so the project points its path repositories at .icphp/<package> and gets a copy
# of the monorepo packages there; its Dockerfile copies .icphp/ before `composer install`.
set -euo pipefail

name="$1"
shift
work="/tmp/$name"
rm -rf "$work"
cd /tmp

php /icphp/packages/installer/bin/icphp new "$name" --no-interaction --core-path=.icphp/core "$@" >&2

mkdir -p "$work/.icphp"
source /icphp/scenarios/lib.sh
for package in core actions rest cli mcp jobs client infrastructure; do
    retry rsync -a --exclude vendor --exclude node_modules --exclude .phpunit.cache --exclude /tests \
        "/icphp/packages/$package/" "$work/.icphp/$package/"
done

cd "$work"
if [ -f docker/app/Dockerfile ]; then
    # The vendor stage only sees composer.json and the lock; the path repositories must be there too. vendor/ holds
    # symlinks into .icphp/ (`symlink: true`), which the prod stage's `COPY . .` brings along.
    awk '{ print } /^COPY composer.json composer.lock\* \.\/$/ { print "COPY .icphp/ ./.icphp/" }' \
        docker/app/Dockerfile > docker/app/Dockerfile.new
    grep -q '^COPY .icphp/' docker/app/Dockerfile.new || { echo "prepare: vendor stage not found in the Dockerfile" >&2; exit 1; }
    mv docker/app/Dockerfile.new docker/app/Dockerfile
    if grep -q '^FROM node:.* AS frontend' docker/app/Dockerfile; then
        # The frontend depends on file:../.icphp/client, so the frontend stage needs that copy too.
        awk '{ print } /^WORKDIR \/build\/frontend$/ { print "COPY .icphp/client/ /build/.icphp/client/" }' \
            docker/app/Dockerfile > docker/app/Dockerfile.new
        grep -q '^COPY .icphp/client/' docker/app/Dockerfile.new || { echo "prepare: frontend stage not found" >&2; exit 1; }
        mv docker/app/Dockerfile.new docker/app/Dockerfile
    fi
fi

if [ -d frontend ]; then
    # A file: dependency ships its sources only; build @icphp/client's dist/ the way `npm pack` would.
    (cd .icphp/client && npm install --no-audit --no-fund >&2 && npm run build >&2 && rm -rf node_modules)
fi

# Downloads from GitHub fail now and then; a retry resumes from the cache.
retry composer install --no-progress --working-dir=.cli >&2
retry composer install --no-progress >&2
# A hook (an overlay that turns the project into a sample app) runs before the types are generated.
[ -z "${PREPARE_HOOK:-}" ] || bash "$PREPARE_HOOK" "$work" >&2
php .cli/console generate >&2
# CHECK=1: the strict gate must pass on what the installer (plus any hook) wrote.
[ "${CHECK:-0}" != 1 ] || php .cli/console check >&2

# OUT=none keeps the project (with vendor/) in /tmp only, for scenarios that never leave the toolbox.
[ "${OUT:-/out}" = none ] && exit 0
out="${OUT:-/out}/$name"
mkdir -p "$out"
rsync -a --delete --exclude /vendor --exclude /.cli/vendor --exclude node_modules "$work/" "$out/"
