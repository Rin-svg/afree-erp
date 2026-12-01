#!/bin/sh
set -eu

if [ "${APP_ENV:-local}" != "testing" ]; then
    find bootstrap/cache -maxdepth 1 -type f -name '*.php' -delete
    php artisan migrate --force
    php artisan afree:modules:discover
fi

exec "$@"
