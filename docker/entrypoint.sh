#!/bin/sh
set -e

DB_PATH="${DB_DATABASE:-/app/database/database.sqlite}"
mkdir -p "$(dirname "$DB_PATH")"

IS_FRESH_DB=0
if [ ! -f "$DB_PATH" ]; then
    touch "$DB_PATH"
    IS_FRESH_DB=1
fi

if [ -z "$APP_KEY" ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
fi

php artisan migrate --force --no-interaction

if [ "$IS_FRESH_DB" = "1" ]; then
    php artisan db:seed --class=KanvaSeeder --force --no-interaction
fi

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8000}"
