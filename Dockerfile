FROM composer:2 AS composer-bin

FROM php:8.4-cli-bookworm
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev unzip \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/* \
    && groupadd --gid 10001 laravel \
    && useradd --uid 10001 --gid 10001 --no-create-home laravel

WORKDIR /app
COPY composer.json composer.lock ./
RUN --mount=type=bind,from=composer-bin,source=/usr/bin/composer,target=/usr/local/bin/composer \
    composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader
COPY artisan ./
COPY app/ app/
COPY bootstrap/app.php bootstrap/providers.php bootstrap/
COPY config/ config/
COPY public/index.php public/.htaccess public/favicon.ico public/robots.txt public/
COPY resources/views/ resources/views/
COPY routes/ routes/
COPY scripts/docker-laravel.sh scripts/
RUN --mount=type=bind,from=composer-bin,source=/usr/bin/composer,target=/usr/local/bin/composer \
    mkdir -p bootstrap/cache \
    && composer dump-autoload --no-dev --optimize --no-scripts \
    && php artisan package:discover --no-ansi \
    && chmod 755 scripts/docker-laravel.sh

USER 10001:10001
ENTRYPOINT ["/bin/sh", "/app/scripts/docker-laravel.sh"]
