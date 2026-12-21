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
else
    # Banco que já existia (por exemplo, depois de um git pull): aplica só as migrations novas, sem apagar dados.
    php artisan migrate --force
fi

exec php artisan serve --host=0.0.0.0 --port=8000
