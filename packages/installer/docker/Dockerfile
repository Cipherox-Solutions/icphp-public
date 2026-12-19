# Test image for the installer: PHP 8.4, Composer, and the Docker CLI with the compose plugin
# (only `docker compose config` is used, so no daemon is needed).
FROM php:8.4-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=docker:cli /usr/local/bin/docker /usr/local/bin/docker
COPY --from=docker:cli /usr/local/libexec/docker/cli-plugins/docker-compose /usr/local/libexec/docker/cli-plugins/docker-compose

ENV COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_NO_INTERACTION=1
WORKDIR /app

COPY composer.json ./
RUN composer install --prefer-dist --no-progress

COPY . .
RUN composer dump-autoload --optimize
