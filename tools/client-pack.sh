#!/usr/bin/env bash
# Rebuilds packages/client/icphp-client.tgz, the @icphp/client tarball that ships inside icphp/framework.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
DOCKER_BUILDKIT=1 docker build -f docker/test/Dockerfile --target client-tgz --output type=local,dest=packages/client .
echo "packages/client/icphp-client.tgz written."
