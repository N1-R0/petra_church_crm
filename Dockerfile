# ============================================================
# PETRA CHURCH CRM
# Render Production Dockerfile
# Laravel 12 + Inertia + React + Vite + PostgreSQL
# ============================================================

# ------------------------------------------------------------
# 1. FRONTEND BUILD
# ------------------------------------------------------------
FROM node:22-bookworm-slim AS frontend

WORKDIR /app

COPY package*.json ./

RUN npm ci --no-audit --no-fund

COPY vite.config.ts tsconfig.json ./
COPY resources ./resources
COPY public ./public

RUN npm run build


# ------------------------------------------------------------
# 2. PHP BASE
# ------------------------------------------------------------
FROM dunglas/frankenphp:1-php8.4-bookworm AS base

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions \
    intl \
    zip \
    pdo_pgsql \
    opcache

WORKDIR /app


# ------------------------------------------------------------
# 3. PHP / LARAVEL DEPENDENCIES
# ------------------------------------------------------------
FROM base AS dependencies

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --optimize-autoloader \
    --prefer-dist

COPY . .

COPY --from=frontend /app/public/build ./public/build

RUN mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && composer dump-autoload \
    --no-dev \
    --classmap-authoritative


# ------------------------------------------------------------
# 4. PRODUCTION RUNTIME
# ------------------------------------------------------------
FROM base AS runtime

COPY --from=dependencies --chown=www-data:www-data /app /app

COPY --chown=www-data:www-data Caddyfile /etc/frankenphp/Caddyfile

# Remove Linux file capabilities that can prevent execution
# in restricted container environments.
RUN setcap -r /usr/local/bin/frankenphp 2>/dev/null || true

RUN chown -R www-data:www-data \
    /config/caddy \
    /data/caddy \
    /app/storage \
    /app/bootstrap/cache


# ------------------------------------------------------------
# RENDER / LARAVEL SETTINGS
# ------------------------------------------------------------

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    QUEUE_CONNECTION=database \
    PORT=10000

EXPOSE 10000

CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]