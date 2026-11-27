# Stage 1: Build frontend Vite assets
FROM node:22-alpine AS assets
WORKDIR /app

COPY package.json package-lock.json* ./
RUN npm ci

COPY tsconfig.json vite.config.js ./
COPY resources ./resources
RUN npm run build

# Stage 2: PHP + Laravel + SQLite runtime
FROM php:8.4-cli-alpine
WORKDIR /app

RUN apk add --no-cache \
        sqlite \
        sqlite-dev \
        icu-dev \
        libzip-dev \
        unzip \
        git \
    && docker-php-ext-install -j$(nproc) intl zip bcmath \
    && (php -m | grep -qi '^pdo_sqlite$' || docker-php-ext-install -j$(nproc) pdo_sqlite)

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts

COPY . .
COPY --from=assets /app/public/build ./public/build

RUN mkdir -p storage/framework/sessions \
             storage/framework/views \
             storage/framework/cache/data \
             storage/logs \
             bootstrap/cache \
             database \
    && chmod -R 775 storage bootstrap/cache database \
    && chmod +x docker/entrypoint.sh \
    && composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi

ENV APP_ENV=production \
    APP_DEBUG=false \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/app/database/database.sqlite \
    SESSION_DRIVER=file \
    CACHE_STORE=file \
    QUEUE_CONNECTION=sync \
    LOG_CHANNEL=stderr \
    PORT=8000

EXPOSE 8000

ENTRYPOINT ["/app/docker/entrypoint.sh"]
