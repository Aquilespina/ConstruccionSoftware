#!/bin/sh
set -e
export PORT="${PORT:-10000}"

if [ -z "$APP_KEY" ]; then
    echo "ERROR: falta la variable de entorno APP_KEY" >&2
    exit 1
fi

echo "Listen ${PORT}" > /etc/apache2/ports.conf
php artisan config:cache
php artisan view:cache

# Tablas del panel de administración. Es seguro repetirlo en cada arranque.
if [ "$DB_CONNECTION" = "mysql" ]; then
    php artisan migrate --force --path=database/migrations/panel
fi

# Desactivado por defecto: las migraciones del repo no crean todas las tablas.
if [ "$RUN_MIGRATIONS" = "true" ]; then
    php artisan migrate --force
fi

chown -R www-data:www-data storage bootstrap/cache
exec apache2-foreground
