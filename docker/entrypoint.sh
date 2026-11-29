#!/bin/sh
set -e

# APP_KEY lives in the data volume so sessions survive container recreation.
if [ -z "$APP_KEY" ]; then
  [ -s /data/app_key ] || php -r 'echo "base64:".base64_encode(random_bytes(32));' > /data/app_key
  APP_KEY="$(cat /data/app_key)"
  export APP_KEY
fi

[ -f "$DB_DATABASE" ] || touch "$DB_DATABASE"

# Only web migrates, so the two services never race; listener waits for web to be healthy.
if [ "$1" = "frankenphp" ]; then
  php artisan migrate --force
fi

# Built at start, not in the image, so the runtime environment is honoured.
php artisan optimize

exec "$@"
