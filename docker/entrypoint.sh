#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# Ensure writable storage directories exist (important when mounted as Docker volumes)
mkdir -p \
    storage/app/public/banners \
    storage/app/public/categories \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Ensure public/storage symlink points to storage/app/public
if [ ! -L public/storage ]; then
    php artisan storage:link --force >/dev/null 2>&1 || ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage
fi

# When using SQLite, ensure the database file exists
if [ "${DB_CONNECTION:-mysql}" = "sqlite" ]; then
    SQLITE_PATH="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$SQLITE_PATH")"
    if [ ! -f "$SQLITE_PATH" ]; then
        touch "$SQLITE_PATH"
    fi
fi

# Run migrations and Laravel optimizations only on the main PHP-FPM container
if [ "${1:-php-fpm}" = "php-fpm" ]; then
    if [ "${AUTO_MIGRATE:-true}" = "true" ]; then
        echo "[entrypoint] Running database migrations..."
        ATTEMPTS=0
        until php artisan migrate --force; do
            ATTEMPTS=$((ATTEMPTS + 1))
            if [ "$ATTEMPTS" -ge 15 ]; then
                echo "[entrypoint] Database migration failed after ${ATTEMPTS} attempts." >&2
                exit 1
            fi
            echo "[entrypoint] Waiting for database (${ATTEMPTS}/15)..."
            sleep 2
        done
    fi

    if [ "${AUTO_SEED:-false}" = "true" ]; then
        echo "[entrypoint] Seeding initial catalog & demo data..."
        php artisan db:seed --force
    fi

    if [ "${APP_ENV:-production}" = "production" ]; then
        echo "[entrypoint] Caching Laravel config, routes, and views..."
        php artisan optimize
    fi
fi

exec "$@"
