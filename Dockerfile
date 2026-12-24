# syntax=docker/dockerfile:1

# Development image: runs the test suite and the linters, never ships anywhere.
# See compose.yaml for the variants and the Makefile for the everyday commands.
ARG PHP_VERSION=8.5

FROM composer:2 AS composer

FROM php:${PHP_VERSION}-cli-alpine AS php

# ext-intl is optional for the package: 0 builds the image that exercises the bundled maps
ARG WITH_INTL=1

# mbstring is bundled up to PHP 8.5; from 8.6 on the image leaves it out
RUN set -eux; \
    apk add --no-cache git unzip; \
    apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev oniguruma-dev; \
    if ! php -m | grep -qx mbstring; then \
        apk add --no-cache oniguruma; \
        docker-php-ext-install -j4 mbstring; \
    fi; \
    if [ "$WITH_INTL" = "1" ]; then \
        # icu-data-full carries the transliteration rules, the default data set does not
        apk add --no-cache icu-libs icu-data-full; \
        docker-php-ext-install -j4 intl; \
    fi; \
    apk del .build-deps

COPY --from=composer /usr/bin/composer /usr/local/bin/composer

ENV COMPOSER_HOME=/tmp/composer \
    COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /app

# extra flags for `composer update`, e.g. --prefer-lowest
ARG COMPOSER_FLAGS=""

# Only composer.json: the dependency layer is rebuilt when the requirements change, not on every edit.
# The autoloader needs the `files` entry to exist, so an empty stand-in is there while it is dumped.
COPY composer.json ./
RUN set -eux; \
    mkdir -p src/Global; \
    touch src/Global/base.php; \
    composer update --no-interaction --no-progress $COMPOSER_FLAGS; \
    rm -rf src "$COMPOSER_HOME"; \
    mkdir -m 1777 "$COMPOSER_HOME"

CMD ["composer", "test"]

# PHP 8.6 images no longer bundle PECL, so coverage is collected on 8.5 only
FROM php AS coverage

RUN set -eux; \
    apk add --no-cache --virtual .build-deps $PHPIZE_DEPS; \
    pecl install pcov; \
    docker-php-ext-enable pcov; \
    apk del .build-deps

CMD ["composer", "phpunit-cover"]

# the default target
FROM php
