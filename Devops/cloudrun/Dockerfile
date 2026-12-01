# syntax=docker/dockerfile:1.7

FROM node:22-alpine AS frontend-build

WORKDIR /frontend

COPY Front-end/package.json Front-end/package-lock.json ./
RUN npm ci --include=dev

COPY Front-end/ ./

ARG VITE_API_URL=/
ARG VITE_APP_ENV=staging
ENV VITE_API_URL=${VITE_API_URL}
ENV VITE_APP_ENV=${VITE_APP_ENV}

RUN npm run build

FROM php:8.4-fpm-bookworm AS backend-vendor

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_HOME=/tmp/composer

WORKDIR /app

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libpq-dev libzip-dev libicu-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libxml2-dev libonig-dev \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY Back-end/composer.json Back-end/composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --prefer-dist

FROM php:8.4-fpm-bookworm AS production

ENV APP_ENV=staging \
    APP_DEBUG=false \
    PHP_OPCACHE_VALIDATE_TIMESTAMPS=0

WORKDIR /app

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        curl \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libpq-dev \
        libxml2-dev \
        libzip-dev \
        nginx \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        dom \
        gd \
        intl \
        mbstring \
        opcache \
        pcntl \
        pdo_pgsql \
        xml \
        zip \
    && rm -rf /var/lib/apt/lists/* \
    && rm -f /etc/nginx/sites-enabled/default /etc/nginx/conf.d/default.conf

COPY Back-end/docker/php.ini /usr/local/etc/php/conf.d/99-sindicopro.ini
COPY --from=backend-vendor /app/vendor /app/vendor
COPY Back-end/ /app/
COPY --from=frontend-build /frontend/dist /var/www/frontend
COPY Devops/cloudrun/nginx.conf.template /etc/nginx/conf.d/default.conf.template
COPY Devops/cloudrun/entrypoint.sh /usr/local/bin/sindicopro-cloudrun

RUN composer dump-autoload --classmap-authoritative --no-dev --no-interaction \
    && chmod +x /usr/local/bin/sindicopro-cloudrun \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache /var/www/frontend

EXPOSE 8080

ENTRYPOINT ["sindicopro-cloudrun"]
