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

# Development convenience: fill empty secrets in the bind-mounted .env on
# first run, so `docker compose up` works out of the box. Values are
# re-exported because the container env (empty values loaded from env_file)
# would otherwise take precedence over what was written to .env.
read_env() {
    grep -E "^$1=" .env | head -n1 | cut -d= -f2- | tr -d '"\r'
}

ensure_secret() {
    name=$1
    eval "current=\${$name:-}"
    [ -n "$current" ] && return 0

    value=$(read_env "$name")
    if [ -z "$value" ]; then
        if [ "$name" = "APP_KEY" ]; then
            php artisan key:generate --force --no-interaction >/dev/null
        else
            value=$(php -r 'echo bin2hex(random_bytes(32));')
            if grep -qE "^$name=" .env; then
                sed -i "s|^$name=.*|$name=$value|" .env
            else
                printf '\n%s=%s\n' "$name" "$value" >> .env
            fi
        fi
        echo "$name was empty: generated a value in .env"
        value=$(read_env "$name")
    fi

    export "$name=$value"
}

if [ "$APP_ENV" != "production" ]; then
    sync_composer

    if [ -w .env ]; then
        for secret in APP_KEY TOTEM_API_TOKEN PARTNER_API_TOKEN CPF_HASH_KEY; do
            ensure_secret "$secret"
        done
    fi
fi

# Only the main FPM container prepares the application; the queue worker
# and one-off commands (artisan, tests) start straight away.
if [ "$1" = "php-fpm" ]; then
    if [ -z "$APP_KEY" ]; then
        echo "APP_KEY is not set. Generate one with: php artisan key:generate --show" >&2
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
