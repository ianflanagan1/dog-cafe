# COUPLED:php-version. = docker:minimal-base FROM tag; must satisfy composer.json:require.php (^8.5)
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

COPY --from=docker.io/library/composer:latest /usr/bin/composer /usr/bin/composer


FROM builder AS dev

RUN pecl install xdebug \
    && docker-php-ext-enable xdebug

# Output directory for Xdebug cachegrind files. COUPLED:xdebug-output-dir. = xdebug.ini xdebug.output_dir
RUN mkdir /tmp/profiles \
    && chown --recursive www-data:www-data /tmp/profiles

# COPY ./deploy/php/xdebug.ini ${PHP_INI_DIR}/conf.d/xdebug.ini   // alternative to bind mount

USER www-data
ENTRYPOINT ["/usr/local/sbin/php-fpm"]
CMD []


FROM builder AS builder-prod

USER root

COPY composer.json composer.lock ./
# --no-scripts: post-install-cmd's vendor check needs scripts/, which isn't copied yet; it runs explicitly below
RUN composer install --no-interaction --no-progress --no-dev --no-autoloader --no-scripts --prefer-dist
COPY . .
    # see.dockerignore

RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-interaction --strict-psr --strict-ambiguous

# Fail the build if a production package calls a function production disables, beyond the reviewed calls.
# php.ini comes from the `deploy` named context, because this build's context is ./app
# (Taskfile.yaml build:php-prod --build-context)
COPY --from=deploy php/php.ini /tmp/php.production.ini
RUN php scripts/check-vendor-disabled-functions.php /tmp/php.production.ini \
    && rm --recursive scripts /tmp/php.production.ini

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


# COUPLED:php-version. = docker:builder FROM tag; must satisfy composer.json:require.php (^8.5)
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

# Output directory for Xdebug cachegrind files. COUPLED:xdebug-output-dir. = xdebug.ini xdebug.output_dir
RUN mkdir /tmp/profiles \
    && chown --recursive www-data:www-data /tmp/profiles

# COPY ./deploy/php/xdebug.ini ${PHP_INI_DIR}/conf.d/xdebug.ini   // alternative to bind mount

USER www-data
ENTRYPOINT ["/usr/local/sbin/php-fpm"]
CMD []


# Frontend build, for the manifest that ViewRenderer reads to link each page's CSS and JS.
# frontend/ comes from the `frontend` named context, because this build's context is ./app (Taskfile.yaml build:php-prod --build-context).
# Placed just before prod, so building an earlier target never needs that context
# COUPLED:frontend-build. same steps as docker:nginx assets stage (both must produce the same manifest)
# COUPLED:node-version. = compose:assets image, docker:nginx assets FROM tag
FROM docker.io/library/node:24.22.1-alpine AS assets

WORKDIR /frontend
COPY --from=frontend package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY --from=frontend vite.config.js ./
COPY --from=frontend css/ ./css/
COPY --from=frontend js/ ./js/
RUN npm run build


FROM minimal-base AS prod

COPY --from=builder-prod /app /app
# COUPLED:vite-build. = app:pathConstants.php ASSET_MANIFEST_PATH
COPY --from=assets /static/build/.vite/manifest.json /static/build/.vite/manifest.json

RUN chown --recursive www-data:www-data /app \
    && chmod --recursive 0400 /app \
    && find /app -type d -exec chmod 0500 {} +

USER www-data
ENTRYPOINT ["/usr/local/sbin/php-fpm"]
CMD []
