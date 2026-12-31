
# PHP 8.4 + FrankenPHP
FROM dunglas/frankenphp:1-php8.4-bookworm AS base

RUN install-php-extensions \
    pdo_mysql \
    intl \
    zip \
    opcache

WORKDIR /app

# Install Composer dependencies
FROM base AS dependencies

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-progress \
    --no-scripts \
    --optimize-autoloader

# Build frontend Vite
FROM node:24-alpine AS assets

WORKDIR /app

COPY package*.json ./

RUN npm ci

COPY . .

RUN npm run build

# Final production image
FROM base AS runtime

WORKDIR /app

COPY . .

COPY --from=dependencies /app/vendor ./vendor

COPY --from=assets /app/public/build ./public/build

COPY Caddyfile /etc/frankenphp/Caddyfile

RUN php artisan package:discover --ansi \
    && mkdir -p storage/framework/cache \
       storage/framework/sessions \
       storage/framework/views \
       bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

ENV PORT=8080

EXPOSE 8080

USER www-data

CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
