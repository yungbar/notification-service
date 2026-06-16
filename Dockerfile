# syntax=docker/dockerfile:1

FROM php:8.3-fpm AS app

# System libraries + PHP extensions required by the app
# (pdo_pgsql/pgsql: PostgreSQL, pcntl: queue worker signals, sockets/bcmath: php-amqplib).
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libpq-dev \
        libicu-dev \
        libzip-dev \
    && docker-php-ext-configure intl \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql \
        pgsql \
        pcntl \
        bcmath \
        sockets \
        intl \
        zip \
        opcache \
    && rm -rf /var/lib/apt/lists/*

# Composer (pinned to 2.7 — newer images block all Laravel 11.x patch releases
# over security advisories, which would break the build for everyone).
COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/html

# Copy the application source (vendor/ and the real .env are excluded via .dockerignore).
COPY . .

# Provide a baseline .env (compose environment variables still take precedence at
# runtime); having the file present avoids a noisy missing-.env warning.
# Install dependencies (dev deps included so the test-suite runs inside the image)
# and run Laravel package discovery.
RUN cp .env.example .env \
    && composer install --no-interaction --prefer-dist --optimize-autoloader \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 9000

CMD ["php-fpm"]
