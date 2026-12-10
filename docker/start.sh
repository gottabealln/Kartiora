#!/usr/bin/env bash
set -e

# Render provides PORT dynamically (defaults to 10000)
PORT="${PORT:-10000}"
sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure runtime writable directories
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache bootstrap/cache public/uploads/store public/uploads/favicons
chown -R www-data:www-data storage bootstrap/cache public/uploads

# Generate APP_KEY if not provided (recommended to set APP_KEY in Render env vars)
if [ -z "${APP_KEY}" ]; then
    echo "WARNING: APP_KEY is not set; generating a temporary key for this boot."
    export APP_KEY="$(php artisan key:generate --show)"
fi

# Cache configuration & routes for production speed
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run database migrations automatically on boot
php artisan migrate --force

exec apache2-foreground
