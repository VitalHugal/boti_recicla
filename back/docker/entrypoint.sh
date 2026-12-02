#!/bin/sh
set -e

# Reinstall dependencies only when the lock file changed since the
# volume was last populated, so restarts stay fast.
sync_composer() {
    [ -f composer.lock ] || return 0
    current=$(md5sum composer.lock | cut -d' ' -f1)
    if [ ! -f vendor/autoload.php ] || [ "$current" != "$(cat vendor/.composer-lock.md5 2>/dev/null)" ]; then
        echo "composer.lock changed: installing PHP dependencies..."
        composer install --no-interaction --prefer-dist
        echo "$current" > vendor/.composer-lock.md5
    fi
}

if [ "$APP_ENV" != "production" ]; then
    sync_composer
fi

# Only the main FPM container prepares the application; the queue worker
# and one-off commands (artisan, tests) start straight away.
if [ "$1" = "php-fpm" ]; then
    if [ -z "$APP_KEY" ]; then
        echo "APP_KEY is not set. Generate one with: docker compose run --rm --no-deps app php artisan key:generate --show" >&2
        exit 1
    fi

    if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
        php artisan migrate --force
    fi

    if [ "$APP_ENV" = "production" ]; then
        php artisan optimize
    fi
fi

exec docker-php-entrypoint "$@"
