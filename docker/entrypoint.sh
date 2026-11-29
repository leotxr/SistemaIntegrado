#!/usr/bin/env sh
set -eu

mkdir -p \
    /var/www/html/storage/app/public \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs

chown -R www-data:www-data \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache

key_file=/var/www/html/storage/app/.docker-app-key

if [ -z "${APP_KEY:-}" ]; then
    if [ -f "$key_file" ]; then
        APP_KEY=$(cat "$key_file")
    else
        APP_KEY=$(php artisan key:generate --show --no-ansi)
        printf '%s' "$APP_KEY" > "$key_file"
        chown www-data:www-data "$key_file"
    fi
fi

export APP_KEY

if [ "${DOCKER_AUTO_MIGRATE:-true}" = "true" ]; then
    php artisan migrate --force --no-interaction
fi

exec "$@"
