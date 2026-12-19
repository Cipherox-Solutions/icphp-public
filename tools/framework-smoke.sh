#!/bin/sh
# Installs icphp/framework from this checkout into a scratch app, the way a user's app installs it from GitHub,
# and runs its binaries. Runs inside the `framework` test image (docker/test/Dockerfile).
set -eu

SOURCE="${1:-/src}"
APP="$(mktemp -d)"

php "$SOURCE/tools/framework.php" check
composer validate --strict --no-check-publish --working-dir="$SOURCE"

cat > "$APP/composer.json" <<JSON
{
    "name": "smoke/app",
    "require": {"php": ">=8.4", "icphp/framework": "^0.1"},
    "repositories": [{"type": "path", "url": "$SOURCE", "options": {"symlink": false, "versions": {"icphp/framework": "0.1.0"}}}]
}
JSON
composer install --working-dir="$APP" --no-progress

cd "$APP"
vendor/bin/icphp --version
vendor/bin/icphp-core --help > /dev/null
vendor/bin/icphp-actions 2>&1 | grep -q 'Usage: icphp-actions'
test -s vendor/icphp/framework/packages/client/icphp-client.tgz
php -r 'require "vendor/autoload.php"; foreach (["Icphp\\Core\\IcphpException", "Icphp\\Actions\\ActionRegistry", "Icphp\\Installer\\Console\\InstallerApplication"] as $c) { if (!class_exists($c) && !interface_exists($c)) { fwrite(STDERR, "missing $c\n"); exit(1); } }'
echo 'icphp/framework installs and runs.'
