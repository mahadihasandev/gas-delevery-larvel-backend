# syntax=docker/dockerfile:1.7

# ------------------------------------------------------------------------------
# Stage 1: Build Vite frontend assets (Tailwind CSS v4, Alpine.js, Leaflet)
# ------------------------------------------------------------------------------
FROM node:22-alpine AS assets
WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY resources ./resources
COPY public ./public
COPY vite.config.js ./
RUN npm run build

# ------------------------------------------------------------------------------
# Stage 2: Install production PHP dependencies via Composer
# ------------------------------------------------------------------------------
FROM composer:2.8 AS vendor
WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

# ------------------------------------------------------------------------------
# Stage 3: Production PHP 8.4-FPM Alpine runtime
# ------------------------------------------------------------------------------
FROM php:8.4-fpm-alpine AS app

LABEL org.opencontainers.image.title="GasDelivery Laravel 13 Backend" \
      org.opencontainers.image.description="Online LPG Cylinder Delivery API & Admin Dashboard"

WORKDIR /var/www/html

# Install minimal runtime packages and PHP extensions (GD w/ WebP, MySQL, SQLite, Redis, OPcache)
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/

RUN apk add --no-cache \
        bash \
        curl \
        fcgi \
        sqlite-libs \
        tzdata \
    && install-php-extensions \
        bcmath \
        exif \
        gd \
        intl \
        opcache \
        pcntl \
        pdo_mysql \
        pdo_sqlite \
        redis \
        zip \
    && rm -rf /tmp/* /var/cache/apk/*

# Copy tuned PHP, OPcache, and PHP-FPM configs
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-gasdelivery.ini
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/99-opcache.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-gasdelivery.conf

# Copy application source, Composer vendor, and compiled Vite assets
COPY --chown=www-data:www-data . /var/www/html
COPY --from=vendor --chown=www-data:www-data /app/vendor /var/www/html/vendor
COPY --from=assets --chown=www-data:www-data /app/public/build /var/www/html/public/build

# Install container entrypoint (ensure Unix LF line endings)
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache public

USER www-data

EXPOSE 9000

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD SCRIPT_NAME=/ping SCRIPT_FILENAME=/ping REQUEST_METHOD=GET cgi-fcgi -bind -connect 127.0.0.1:9000 | grep -q "pong" || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]

# ------------------------------------------------------------------------------
# Stage 4: Lightweight Nginx static & reverse-proxy runtime
# ------------------------------------------------------------------------------
FROM nginx:1.27-alpine AS web

WORKDIR /var/www/html

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD wget -qO- http://127.0.0.1/api/health || exit 1

