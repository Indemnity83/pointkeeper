# ChoreOps spike: one container, two long-running processes under supervisord.
FROM dunglas/frankenphp:1-php8.5-alpine

RUN install-php-extensions pcntl intl zip opcache @composer \
 && apk add --no-cache supervisor

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative \
 && php artisan package:discover \
 && mkdir -p /data storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
 && chmod +x docker/entrypoint.sh

ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite DB_DATABASE=/data/choreops.sqlite \
    SESSION_DRIVER=file CACHE_STORE=file QUEUE_CONNECTION=sync \
    CHOREOPS_HEARTBEAT_FILE=/tmp/listener.heartbeat \
    SERVER_NAME=:8080

VOLUME /data
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=3s --start-period=20s \
  CMD wget -qO- http://127.0.0.1:8080/up-full >/dev/null || exit 1

ENTRYPOINT ["/app/docker/entrypoint.sh"]
CMD ["supervisord", "-c", "/app/docker/supervisord.conf"]
