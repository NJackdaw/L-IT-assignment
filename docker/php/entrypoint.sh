#!/usr/bin/env bash
set -e

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist --optimize-autoloader
fi

if [ -n "${DB_HOST:-}" ]; then
    echo "Waiting for PostgreSQL at ${DB_HOST}:${DB_PORT:-5432}..."
    until pg_isready -h "${DB_HOST}" -p "${DB_PORT:-5432}" -U "${DB_USER:-app}" >/dev/null 2>&1; do
        sleep 1
    done
    echo "PostgreSQL is ready."

    if [ "${APP_ENV:-dev}" != "test" ]; then
        php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
    fi
fi

mkdir -p var/cache var/log
chown -R www-data:www-data var

exec "$@"
