#!/bin/sh
set -e
cd /var/www/html

# Render injects $PORT (default 10000); Apache must listen on it
export PORT="${PORT:-10000}"
sed -i -E "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i -E "s/^<VirtualHost \*:.*/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/public bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

if [ ! -L public/storage ]; then
    rm -rf public/storage
    php artisan storage:link || true
fi

# Create/update tables on TiDB every deploy (idempotent).
# NOTE: no route:cache here - this app uses closure routes, which cannot be serialized.
php artisan migrate --force --no-interaction
php artisan config:cache || true
php artisan view:cache || true

exec "$@"
