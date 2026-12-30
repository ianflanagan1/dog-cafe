# COUPLED:php-version: builder
FROM php:8.5-fpm-bookworm AS builder

RUN mkdir --parents \
        /app \
        /var/run/php \
    && rm --recursive --force /var/www \
    && groupmod --gid 65532 www-data \
    && usermod --uid 65532 --gid 65532 www-data \
    && chown www-data:www-data /var/run/php \
    && chmod 0700 /var/run/php

WORKDIR /app

RUN apt-get update \
    && apt-get install --yes --no-install-recommends \
        libonig-dev \
        libpq-dev \
        libssl-dev \
        libxml2-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        pdo_pgsql \
        pgsql \
        zip \
    && pecl install redis \
    && docker-php-ext-enable redis

# Analysis tools
RUN apt-get install --yes --no-install-recommends \
        procps \
        smem \
        time

RUN apt-get autoremove --yes \
    && apt-get clean \
    && rm --recursive --force \
        /var/lib/apt/lists/* \
        /var/tmp/* \
        /tmp/*


FROM builder AS dev

RUN pecl install xdebug \
    && docker-php-ext-enable xdebug

# Output directory for Xdebug cachegrind files. COUPLED:xdebug-output-dir: dev
RUN mkdir /tmp/profiles \
    && chown --recursive www-data:www-data /tmp/profiles

# COPY ./deploy/php/xdebug.ini ${PHP_INI_DIR}/conf.d/xdebug.ini   // alternative to bind mount

USER www-data
ENTRYPOINT ["/usr/local/sbin/php-fpm"]
CMD []


FROM builder AS builder-prod

USER root

# Only the production build runs Composer in a container; dev runs it on the host (Taskfile.yml composer)
COPY --from=docker.io/library/composer:latest /usr/bin/composer /usr/bin/composer

# The unpublished packages, each from a named context (Taskfile.yml build:php-prod --build-context), at the path that
# composer.lock has for its checkout
ARG LOCAL_PACKAGES_DIRECTORY
COPY --from=php-clock composer.json ${LOCAL_PACKAGES_DIRECTORY}/php-clock/
COPY --from=php-clock src/ ${LOCAL_PACKAGES_DIRECTORY}/php-clock/src/
COPY --from=php-console composer.json ${LOCAL_PACKAGES_DIRECTORY}/php-console/
COPY --from=php-console src/ ${LOCAL_PACKAGES_DIRECTORY}/php-console/src/
COPY --from=php-database composer.json ${LOCAL_PACKAGES_DIRECTORY}/php-database/
COPY --from=php-database src/ ${LOCAL_PACKAGES_DIRECTORY}/php-database/src/
COPY --from=php-environment composer.json ${LOCAL_PACKAGES_DIRECTORY}/php-environment/
COPY --from=php-environment src/ ${LOCAL_PACKAGES_DIRECTORY}/php-environment/src/
COPY --from=php-escaped-html-templates composer.json ${LOCAL_PACKAGES_DIRECTORY}/php-escaped-html-templates/
COPY --from=php-escaped-html-templates src/ ${LOCAL_PACKAGES_DIRECTORY}/php-escaped-html-templates/src/
COPY --from=php-files composer.json ${LOCAL_PACKAGES_DIRECTORY}/php-files/
COPY --from=php-files src/ ${LOCAL_PACKAGES_DIRECTORY}/php-files/src/
COPY --from=php-http-client composer.json ${LOCAL_PACKAGES_DIRECTORY}/php-http-client/
COPY --from=php-http-client src/ ${LOCAL_PACKAGES_DIRECTORY}/php-http-client/src/
COPY --from=php-http-messages composer.json ${LOCAL_PACKAGES_DIRECTORY}/php-http-messages/
COPY --from=php-http-messages src/ ${LOCAL_PACKAGES_DIRECTORY}/php-http-messages/src/
COPY --from=php-http-server composer.json ${LOCAL_PACKAGES_DIRECTORY}/php-http-server/
COPY --from=php-http-server src/ ${LOCAL_PACKAGES_DIRECTORY}/php-http-server/src/
COPY --from=php-log composer.json ${LOCAL_PACKAGES_DIRECTORY}/php-log/
COPY --from=php-log src/ ${LOCAL_PACKAGES_DIRECTORY}/php-log/src/
COPY --from=php-randomness composer.json ${LOCAL_PACKAGES_DIRECTORY}/php-randomness/
COPY --from=php-randomness src/ ${LOCAL_PACKAGES_DIRECTORY}/php-randomness/src/
COPY --from=php-redis composer.json ${LOCAL_PACKAGES_DIRECTORY}/php-redis/
COPY --from=php-redis src/ ${LOCAL_PACKAGES_DIRECTORY}/php-redis/src/
COPY --from=php-result-type composer.json ${LOCAL_PACKAGES_DIRECTORY}/php-result-type/
COPY --from=php-result-type src/ ${LOCAL_PACKAGES_DIRECTORY}/php-result-type/src/
COPY --from=php-sessions composer.json ${LOCAL_PACKAGES_DIRECTORY}/php-sessions/
COPY --from=php-sessions src/ ${LOCAL_PACKAGES_DIRECTORY}/php-sessions/src/
COPY --from=php-test-only composer.json ${LOCAL_PACKAGES_DIRECTORY}/php-test-only/
COPY --from=php-test-only src/ ${LOCAL_PACKAGES_DIRECTORY}/php-test-only/src/
COPY --from=php-value-collections composer.json ${LOCAL_PACKAGES_DIRECTORY}/php-value-collections/
COPY --from=php-value-collections src/ ${LOCAL_PACKAGES_DIRECTORY}/php-value-collections/src/
COPY --from=php-value-equality composer.json ${LOCAL_PACKAGES_DIRECTORY}/php-value-equality/
COPY --from=php-value-equality src/ ${LOCAL_PACKAGES_DIRECTORY}/php-value-equality/src/

COPY composer.json composer.lock ./
# COMPOSER_MIRROR_PATH_REPOS: copy those packages into vendor/, as a link would lead nowhere in the prod stage
# --no-scripts: post-install-cmd's vendor check needs bin/ and src/, which aren't copied yet; it runs explicitly below
RUN COMPOSER_MIRROR_PATH_REPOS=1 composer install --no-interaction --no-progress --no-dev --no-autoloader --no-scripts --prefer-dist
COPY . .
    # see.dockerignore

RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-interaction --strict-psr --strict-ambiguous

# Fail the build if a production package calls a function production disables, beyond the reviewed calls.
# php.ini comes from the `deploy` named context, because this build's context is ./app
# (Taskfile.yml build:php-prod --build-context)
COPY --from=deploy php/php.ini /tmp/php.production.ini
RUN php bin/check-vendor-disabled-functions.php /tmp/php.production.ini \
    && rm bin/check-vendor-disabled-functions.php /tmp/php.production.ini

# Delete useless directories/files from vendor/ directory
RUN find vendor/ \
        -type d \( \
            -iname test \
            -o -iname tests \
            -o -iname doc \
            -o -iname docs \
            -o -iname examples \
        \) -prune -exec rm -rf '{}' + \
    && find vendor/ \
        -type f \( \
            -iname "*.md" \
            -o -iname "*.markdown" \
            -o -iname "*.editorconfig" \
            -o -iname ".gitignore" \
            -o -iname ".gitattributes" \
            # -o -iname "*.xml" \
            # -o -iname "*.txt" \
            # -o -iname "*.yml" \
            # -o -iname "*.yaml" \
            # -o -iname "*.rst" \
            # -o -iname "*.dist" \
            # -o -iname "*.ini" \
        \) -delete


# COUPLED:php-version: minimal-base
FROM php:8.5-fpm-bookworm AS minimal-base

ENV HOME=/app \
    LC_ALL=C.UTF-8 \
    LANG=C.UTF-8

RUN mkdir --parents \
        /app \
        /var/run/php \
    && rm --recursive --force /var/www \
    && groupmod --gid 65532 www-data \
    && usermod --uid 65532 --gid 65532 www-data \
    && chown www-data:www-data /var/run/php \
    && chmod 0700 /var/run/php

WORKDIR /app

RUN apt-get update \
    && apt-get install --yes --no-install-recommends \
        libfcgi-bin \
        libpq5 \
        libzip4

# libfcgi-bin   for PHP-FPM healthcheck
# libpq5        for pdo_pgsql, pgsql
# libzip4       for zip extension

# TODO: remove later. ps, top, free, smem, time
RUN apt-get install --yes --no-install-recommends \
        procps \
        smem \
        time

RUN apt-get autoremove --yes \
    && apt-get clean \
    && rm --recursive --force \
        /var/lib/apt/lists/* \
        /var/tmp/* \
        /tmp/*

# PHP-FPM healthcheck, e.g. for Liveness check
RUN curl --silent --show-error --location https://raw.githubusercontent.com/renatomefi/php-fpm-healthcheck/master/php-fpm-healthcheck \
        --output /usr/local/bin/php-fpm-healthcheck \
    && chmod +x /usr/local/bin/php-fpm-healthcheck

# Copy extensions from `Builder` target
COPY --from=builder /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=builder /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/
COPY --from=builder /usr/local/bin/docker-php-ext-* /usr/local/bin/


FROM minimal-base AS minimal-dev

RUN pecl install xdebug \
    && docker-php-ext-enable xdebug

# Output directory for Xdebug cachegrind files. COUPLED:xdebug-output-dir: minimal-dev
RUN mkdir /tmp/profiles \
    && chown --recursive www-data:www-data /tmp/profiles

# COPY ./deploy/php/xdebug.ini ${PHP_INI_DIR}/conf.d/xdebug.ini   // alternative to bind mount

USER www-data
ENTRYPOINT ["/usr/local/sbin/php-fpm"]
CMD []


# Frontend build, for the manifest that ViewRenderer reads to link each page's CSS and JS.
# frontend/ comes from the `frontend` named context, because this build's context is ./app (Taskfile.yml build:php-prod --build-context).
# Placed just before prod, so building an earlier target never needs that context
# COUPLED:frontend-build: php
# COUPLED:node-version: php
FROM docker.io/library/node:24.22.1-alpine AS assets

WORKDIR /frontend
COPY --from=frontend package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY --from=frontend vite.config.js ./
COPY --from=frontend css/ ./css/
COPY --from=frontend js/ ./js/
RUN npm run build
# COUPLED:frontend-build:END


FROM minimal-base AS prod

COPY --from=builder-prod /app /app
# COUPLED:vite-manifest-path: dockerfile
COPY --from=assets /static/build/.vite/manifest.json /static/build/.vite/manifest.json

RUN chown --recursive www-data:www-data /app \
    && chmod --recursive 0400 /app \
    && find /app -type d -exec chmod 0500 {} +

USER www-data
ENTRYPOINT ["/usr/local/sbin/php-fpm"]
CMD []
