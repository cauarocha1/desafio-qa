#!/bin/sh
# Prepara o sistema na primeira vez e sobe o servidor em http://localhost:8000
set -e

cd /app

[ -d vendor ] || composer install --no-interaction --prefer-dist
[ -f .env ] || cp .env.example .env
grep -q '^APP_KEY=base64' .env || php artisan key:generate --force

if [ ! -f database/database.sqlite ]; then
    touch database/database.sqlite
    php artisan migrate --seed --force
fi

exec php artisan serve --host=0.0.0.0 --port=8000
