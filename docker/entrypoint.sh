#!/usr/bin/env bash

set -euo pipefail

cd /app

# Allow the image to run without a committed .env file.
if [ ! -f .env ]; then
    cp .env.example .env
fi

# Docker Compose supplies APP_KEY, but keep bare `docker run` usable too.
if [ -z "${APP_KEY:-}" ] && ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

mkdir -p \
    bootstrap/cache \
    database \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs

touch database/database.sqlite

php artisan migrate --force --no-interaction
php artisan db:seed --force --no-interaction

exec php artisan octane:start \
    --server=swoole \
    --host=0.0.0.0 \
    --port=8000 \
    "$@"
