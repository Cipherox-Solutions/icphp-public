# Generates the full-kit app the benchmark runs against, from this checkout, the way a user's `icphp new` does.
# bench/run.sh builds the app's own Dockerfile (target prod) from /app, with its `vendor` stage replaced by /app/vendor,
# because the app requires icphp/framework from /src and that path is not in the app's build context.
ARG PHP_VERSION=8.4
FROM dunglas/frankenphp:1-php${PHP_VERSION} AS gen

RUN install-php-extensions intl zip opcache redis pdo_pgsql pcntl \
    && apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_NO_INTERACTION=1

COPY composer.json /src/
COPY tools/ /src/tools/
COPY packages/ /src/packages/
COPY bench/app/use-checkout.php /bench/

# The installer, installed the way a user installs it, from this checkout instead of GitHub.
WORKDIR /installer
RUN echo '{"require": {"icphp/framework": "^0.3"}}' > composer.json \
    && php /bench/use-checkout.php /src composer.json \
    && composer install --no-progress \
    && vendor/bin/icphp new /gen/bench --kit=full --no-interaction \
    && rm -rf /app && mv /gen/bench /app

WORKDIR /app
COPY bench/app/src/ src/
COPY bench/app/filler.php /bench/
# Extra trivial actions, so routing and the registry are the size of a real app's.
ARG FILLER_ACTIONS=0
RUN php /bench/filler.php "$FILLER_ACTIONS" src/Spaces/Bench/Actions
RUN php /bench/use-checkout.php /src composer.json .cli/composer.json \
    && composer install --no-progress -d .cli \
    && composer install --no-progress \
    && php .cli/console generate \
    && composer install --no-progress --no-dev --no-scripts \
    && rm -rf .cli/vendor

# bench/run.sh exports this to a folder: the app's source is its build context, and app/vendor replaces its `vendor` stage.
FROM scratch AS out
COPY --from=gen /app /app
