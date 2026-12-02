#!/usr/bin/env sh
set -eu

PORT_VALUE="${PORT:-8080}"
sed "s|__PORT__|${PORT_VALUE}|g" /etc/nginx/conf.d/default.conf.template > /etc/nginx/conf.d/default.conf

mkdir -p \
    /app/bootstrap/cache \
    /app/storage/framework/cache \
    /app/storage/framework/sessions \
    /app/storage/framework/views \
    /app/storage/logs

chown -R www-data:www-data /app/storage /app/bootstrap/cache

if [ "${RUN_MIGRATIONS:-true}" = "true" ] && [ -n "${DB_HOST:-}" ]; then
    echo "SindicoPro Cloud Run: aplicando migrations e seed inicial..." >&2
    php /app/artisan migrate --force
    php /app/artisan db:seed --force
fi

php-fpm -D
exec nginx -g "daemon off;"
