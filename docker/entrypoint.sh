#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# Honor Cloud Run dynamic PORT if overridden
PORT="${PORT:-8080}"
sed -i "s/listen 8080/listen ${PORT}/g; s/listen \[::\]:8080/listen [::]:${PORT}/g" /etc/nginx/http.d/default.conf

mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Cache routes & views cleanly (avoid stale config cache if runtime env vars change on Cloud Run)
php artisan route:cache || true
php artisan view:cache || true

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force
fi

exec "$@"
