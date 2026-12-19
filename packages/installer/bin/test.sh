#!/usr/bin/env bash
# Builds the test image, runs PHPUnit and PHPStan (max) in it, and always removes the image afterwards.
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."
IMAGE="icphp-installer-test:$$"

cleanup() { docker rmi -f "$IMAGE" >/dev/null 2>&1 || true; }
trap cleanup EXIT

docker build -q -f docker/Dockerfile -t "$IMAGE" .
docker run --rm "$IMAGE" sh -c 'vendor/bin/phpstan analyse --no-progress --memory-limit=1G && vendor/bin/phpunit'
