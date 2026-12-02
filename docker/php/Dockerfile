# syntax=docker/dockerfile:1.6
# Image used by lg-php, lg-queue and lg-scheduler (tag: lamgamevn_php).
# Reconstructed from the image that has been running in production
# (docker history), so that `docker compose build php` is reproducible.
FROM php:8.3-fpm

# System deps (libwebp-dev is required for WebP support in GD)
RUN apt-get update && apt-get install -y \
    git unzip libzip-dev libicu-dev libpq-dev libonig-dev libxml2-dev libfreetype6-dev \
    libjpeg62-turbo-dev libpng-dev libwebp-dev libxslt1-dev libssl-dev libcurl4-openssl-dev libgmp-dev \
    && rm -rf /var/lib/apt/lists/*

# PHP extensions (calendar is required by composer.json: ext-calendar)
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) gd intl pdo_mysql bcmath opcache pcntl zip exif calendar

# Redis extension
RUN pecl install redis && docker-php-ext-enable redis

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# OPcache defaults (overridden at runtime by docker/php/zz-opcache.ini on lg-php)
RUN { \
  echo 'opcache.enable=1'; \
  echo 'opcache.enable_cli=1'; \
  echo 'opcache.validate_timestamps=1'; \
  echo 'opcache.max_accelerated_files=10000'; \
  echo 'opcache.memory_consumption=192'; \
  echo 'opcache.interned_strings_buffer=16'; \
} > /usr/local/etc/php/conf.d/opcache.ini

# Node.js 20 (npm ci / npm run build run inside the container during deploy)
RUN curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y nodejs \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

# Non-root user
RUN useradd -u 1000 -ms /bin/bash laravel
USER laravel
