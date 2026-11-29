# syntax=docker/dockerfile:1
#
# One image, two compose services: `web` (the default command) and `listener`
# (`php artisan mqtt:listen`). Build with Flux Pro credentials as a secret:
#
#   docker build --secret id=composer_auth,src=auth.json -t pointkeeper .   # from the repo root

FROM dunglas/frankenphp:1-php8.5-alpine AS base
RUN install-php-extensions pcntl intl zip opcache
WORKDIR /app

# PHP dependencies. auth.json is mounted for this RUN only, never written to a layer.
FROM base AS vendor
RUN install-php-extensions @composer
ENV COMPOSER_HOME=/root/.composer
COPY composer.json composer.lock ./
RUN --mount=type=secret,id=composer_auth,target=/root/.composer/auth.json \
    composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress \
 && rm -rf /root/.composer/cache

# Front-end assets. The CSS imports Flux's stylesheet and scans its stubs, so it needs vendor/.
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources resources
COPY --from=vendor /app/vendor vendor
RUN npm run build

FROM base
COPY --from=vendor /usr/local/bin/composer /usr/local/bin/composer
COPY --from=vendor /app/vendor vendor
COPY . .
COPY --from=assets /app/public/build public/build
COPY docker/Caddyfile /etc/frankenphp/Caddyfile
# The FrankenPHP image points Caddy's data and config at /data and /config;
# keep them out of the app's volume, which holds only the database, APP_KEY and
# the listener's connected marker (shared so Settings in `web` can read it).
ENV XDG_DATA_HOME=/var/lib/caddy/data XDG_CONFIG_HOME=/var/lib/caddy/config \
    POINTKEEPER_CONNECTED_FILE=/data/listener.connected \
    COMPOSER_HOME=/tmp/composer \
    APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite DB_DATABASE=/data/pointkeeper.sqlite \
    SESSION_DRIVER=database CACHE_STORE=file QUEUE_CONNECTION=sync

RUN composer dump-autoload --optimize --no-dev --classmap-authoritative \
 && php artisan package:discover \
 && rm -rf /usr/local/bin/composer /tmp/composer /data /config \
 && mkdir -p /data /var/lib/caddy/data /var/lib/caddy/config \
    storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && chmod +x docker/entrypoint.sh

# Both processes run as an unprivileged user that owns only what they write:
# the data volume, Caddy's state, storage/ and bootstrap/cache. :8080 needs no
# privilege to bind. /data is chowned before VOLUME, so a new named volume
# starts out owned by this user.
RUN addgroup -S -g 1000 pointkeeper \
 && adduser -S -D -H -u 1000 -G pointkeeper -h /app pointkeeper \
 && chown -R pointkeeper:pointkeeper /data /var/lib/caddy storage bootstrap/cache
USER pointkeeper

VOLUME /data
EXPOSE 8080

ENTRYPOINT ["/app/docker/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
