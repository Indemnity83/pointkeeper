#!/bin/sh
set -e
# Persist APP_KEY in the data volume so sessions survive container recreation.
if [ -z "$APP_KEY" ]; then
  [ -f /data/app_key ] || php -r 'echo "base64:".base64_encode(random_bytes(32));' > /data/app_key
  export APP_KEY="$(cat /data/app_key)"
fi
[ -f "$DB_DATABASE" ] || { touch "$DB_DATABASE"; FRESH=1; }
php artisan migrate --force
[ -n "$FRESH" ] && php artisan db:seed --force
php artisan optimize   # config/route/view cache, built at start so runtime env is honoured
exec "$@"
