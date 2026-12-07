# syntax=docker/dockerfile:1

# Imagen base con las extensiones PHP ya compiladas (pdo_mysql, gd, zip, redis).
# Se construye y escanea semanalmente (repo messages, Dockerfile.base-php).
ARG BASE_IMAGE=ghcr.io/axolotesource/laraaxmessages-base:php8.4-slim

# ---------------------------------------------------------------------------
# 1) PHP dependencies (Composer, no dev)
# ---------------------------------------------------------------------------
FROM ${BASE_IMAGE} AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

ARG GITHUB_TOKEN
RUN if [ -n "$GITHUB_TOKEN" ]; then \
        composer config --global github-oauth.github.com "$GITHUB_TOKEN"; \
    fi

COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --prefer-dist \
        --no-scripts \
        --no-autoloader

COPY . .

# Fail the build if Passport signing keys ever reach the image again.
RUN test ! -e storage/oauth-private.key \
    && test ! -e storage/oauth-public.key

RUN composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && php artisan package:discover --ansi

# ---------------------------------------------------------------------------
# 2) Runtime image (FrankenPHP)
# ---------------------------------------------------------------------------
FROM ${BASE_IMAGE} AS app

WORKDIR /app

COPY --from=vendor /app /app

COPY Caddyfile /etc/caddy/Caddyfile
COPY entrypoint.sh /usr/local/bin/entrypoint.sh

RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        resources/views \
    && chmod -R ug+rwX storage bootstrap/cache

EXPOSE 80 443 443/udp

HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1:".(getenv("PORT") ?: "80")."/up") ? 0 : 1);'

ENTRYPOINT ["entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
