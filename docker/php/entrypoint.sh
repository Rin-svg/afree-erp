#!/bin/sh
set -eu

if [ "${APP_ENV:-local}" != "testing" ]; then
    php artisan migrate --force
    php artisan afree:modules:discover
fi

exec "$@"
