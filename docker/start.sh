#!/usr/bin/env bash
set -e

# Render provides PORT dynamically (defaults to 10000)
PORT="${PORT:-10000}"
sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure runtime writable directories exist
mkdir -p storage/logs storage/framework/sessions storage/framework/views storage/framework/cache/data bootstrap/cache public/uploads/store public/uploads/favicons

# If using SQLite (default when no external DB is attached), ensure DB_DATABASE points to a writable .sqlite file
if [ -z "${DB_CONNECTION}" ] || [ "${DB_CONNECTION}" = "sqlite" ]; then
    export DB_CONNECTION="sqlite"
    if [ -z "${DB_DATABASE}" ] || [ "${DB_DATABASE}" = "laravel" ]; then
        export DB_DATABASE="/var/www/html/database/database.sqlite"
    fi
    mkdir -p "$(dirname "${DB_DATABASE}")"
    touch "${DB_DATABASE}"
fi

# Generate APP_KEY if not provided (set APP_KEY in Render env vars to keep sessions persistent across deploys)
if [ -z "${APP_KEY}" ]; then
    echo "WARNING: APP_KEY is not set; generating a temporary key for this boot."
    export APP_KEY="$(php artisan key:generate --show)"
fi

# Cache configuration, routes, and views for production speed
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run database migrations & idempotent demo seeder automatically on boot
php artisan migrate --force || echo "WARNING: php artisan migrate failed — check DB_CONNECTION / DB_URL in Render env vars."
php artisan db:seed --force || echo "WARNING: php artisan db:seed skipped."

# Fix ownership AFTER artisan commands so Apache (www-data) can write sessions, logs, views & SQLite
chown -R www-data:www-data storage bootstrap/cache public/uploads database
chmod -R ug+rwx storage bootstrap/cache public/uploads database

exec apache2-foreground
