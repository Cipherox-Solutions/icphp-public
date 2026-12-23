# Test image for the packages in this repo. Tests run on a copy of the source baked into the image,
# never on a bind mount.
ARG PHP_VERSION=8.5

FROM php:${PHP_VERSION}-cli-alpine AS base
RUN apk add --no-cache git unzip \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS linux-headers \
    && docker-php-ext-install pcntl \
    && apk del .build-deps
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_NO_INTERACTION=1
WORKDIR /app/packages/core

FROM base AS dev
CMD ["sleep", "infinity"]

FROM base AS test
COPY packages/core/composer.json packages/core/composer.lock ./
RUN --mount=type=cache,target=/root/.composer/cache composer install --no-progress --no-scripts --no-autoloader
COPY packages/core/ ./
RUN composer dump-autoload
CMD ["composer", "test"]

# Every other package: the actions layer and its surfaces need phpredis (jobs) and the core next to them
# (path repository). Build with --build-arg PACKAGE=<folder under packages/>.
FROM base AS package-base
RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps
WORKDIR /app

FROM package-base AS package-dev
CMD ["sleep", "infinity"]

FROM package-base AS package
ARG PACKAGE
COPY packages/ /app/packages/
WORKDIR /app/packages/${PACKAGE}
RUN --mount=type=cache,target=/root/.composer/cache composer install --no-progress
CMD ["composer", "test"]

# icphp/infrastructure: its seed ledgers run against real Postgres, MySQL and MongoDB, so it needs their drivers.
FROM package-base AS infrastructure-base
RUN apk add --no-cache libpq \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS postgresql-dev openssl-dev \
    && docker-php-ext-install pdo_pgsql pdo_mysql \
    && pecl install mongodb \
    && docker-php-ext-enable mongodb \
    && apk del .build-deps

FROM infrastructure-base AS infrastructure-dev
CMD ["sleep", "infinity"]

FROM infrastructure-base AS infrastructure
COPY packages/ /app/packages/
WORKDIR /app/packages/infrastructure
RUN --mount=type=cache,target=/root/.composer/cache composer install --no-progress
CMD ["composer", "test"]

# The installer's seed e2e: generates apps against this checkout and runs them on real databases.
FROM infrastructure-base AS installer-e2e
RUN apk add --no-cache bash
COPY packages/ /app/packages/
CMD ["sh", "/app/packages/installer/tests/e2e/seeds.sh"]

# icphp/framework, the root package users install: manifest in sync, valid, and installable into a scratch app.
FROM base AS framework
WORKDIR /src
COPY composer.json ./
COPY tools/ tools/
COPY packages/ packages/
CMD ["sh", "tools/framework-smoke.sh", "/src"]

# The TypeScript client (@icphp/client): types, lint, vitest and the build.
FROM node:24-alpine AS client
WORKDIR /app/packages/client
COPY packages/client/package.json packages/client/package-lock.json ./
RUN --mount=type=cache,target=/root/.npm npm ci --no-audit --no-fund
COPY packages/client/ ./

FROM client AS client-test
CMD ["npm", "test"]

# The tarball that ships in icphp/framework, so apps install @icphp/client from vendor/ without npm's registry.
# tools/client-pack.sh writes it to packages/client/icphp-client.tgz; client-pack-check fails when that copy is stale.
FROM client AS client-pack
RUN npm run build && mkdir /out && npm pack --pack-destination /out && mv /out/icphp-client-*.tgz /out/icphp-client.tgz

FROM scratch AS client-tgz
COPY --from=client-pack /out/icphp-client.tgz /

FROM client-pack AS client-pack-check
COPY packages/client/icphp-client.tgz /committed.tgz
CMD ["sh", "-c", "mkdir /committed /fresh && tar -xzf /committed.tgz -C /committed && tar -xzf /out/icphp-client.tgz -C /fresh && diff -r /committed /fresh && echo 'icphp-client.tgz is up to date.'"]

# The Astro front-end template, linked to the client built next to it.
FROM client AS ui
RUN npm run build
WORKDIR /app/packages/ui
COPY packages/ui/package.json packages/ui/package-lock.json ./
RUN --mount=type=cache,target=/root/.npm npm ci --no-audit --no-fund
COPY packages/ui/ ./
ENV ICPHP_PUBLIC_DIR=/app/out ASTRO_TELEMETRY_DISABLED=1

FROM ui AS ui-test
CMD ["npm", "test"]

# Builds the front end the way an app does: Astro calls #[Reads] actions on the running PHP app while it builds.
# Node is copied from its image into the PHP one so the app and the build share a container.
FROM package-base AS e2e-ui-build
RUN apk add --no-cache libstdc++
COPY --from=node:24-alpine /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-alpine /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm
COPY packages/ /app/packages/
COPY --from=ui /app/packages/client/ /app/packages/client/
COPY --from=ui /app/packages/ui/ /app/packages/ui/
WORKDIR /app/packages/e2e
RUN --mount=type=cache,target=/root/.composer/cache composer install --no-progress --no-dev
WORKDIR /app/packages/ui
ENV ICPHP_API=http://127.0.0.1:8099 ICPHP_PUBLIC_DIR=/app/out ASTRO_TELEMETRY_DISABLED=1
RUN php -S 127.0.0.1:8099 -t /app/packages/e2e/public /app/packages/e2e/public/index.php >/dev/null 2>&1 & \
    for i in $(seq 30); do wget -q -O /dev/null "$ICPHP_API/openapi.json" && break; sleep 1; done; \
    npm run build

# The e2e app serving the built front end, for the browser tests.
FROM package-base AS e2e-app
COPY packages/ /app/packages/
WORKDIR /app/packages/e2e
RUN --mount=type=cache,target=/root/.composer/cache composer install --no-progress --no-dev
COPY --from=e2e-ui-build /app/out/ ./public/
EXPOSE 8099
CMD ["php", "-S", "0.0.0.0:8099", "-t", "public", "public/index.php"]

# Playwright against e2e-app; the image's version matches @playwright/test.
FROM mcr.microsoft.com/playwright:v1.66.0-noble AS e2e-browser
WORKDIR /app/packages/e2e/browser
COPY packages/e2e/browser/package.json packages/e2e/browser/package-lock.json ./
RUN --mount=type=cache,target=/root/.npm npm ci --no-audit --no-fund
COPY packages/e2e/browser/ ./
CMD ["npm", "test"]
