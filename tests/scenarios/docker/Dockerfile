# The scenario toolbox: PHP with every extension a generated project may need, Composer, Node for the
# front end, and a copy of the monorepo's packages with the installer ready to run. Scenarios generate
# and check projects in here; `docker compose up` of the generated projects runs on the host's daemon.
ARG PHP_VERSION=8.4

FROM php:${PHP_VERSION}-cli AS tools
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pcntl intl zip pdo_pgsql pdo_mysql redis mongodb \
    && apt-get update \
    && apt-get install -y --no-install-recommends git unzip rsync \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=node:24-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx
ENV COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_NO_INTERACTION=1 COMPOSER_MIRROR_PATH_REPOS=1 \
    ASTRO_TELEMETRY_DISABLED=1 NPM_CONFIG_UPDATE_NOTIFIER=false NPM_CONFIG_FUND=false NPM_CONFIG_AUDIT=false

COPY packages/ /icphp/packages/
WORKDIR /icphp/packages/installer
RUN --mount=type=cache,target=/root/.composer/cache composer install --no-dev --no-progress
# @icphp/client is not on npm yet: build it once so a project's frontend can link it.
WORKDIR /icphp/packages/client
RUN --mount=type=cache,target=/root/.npm npm ci && npm run build
COPY tests/scenarios/ /icphp/scenarios/
WORKDIR /work
