#!/bin/sh
set -eu

# PHP-FPM workers run as www-data. With a bind-mounted checkout (Linux host,
# files owned by the host user) storage/ and bootstrap/cache/ are not
# writable for them: logs, compiled views and caches fail with HTTP 500.
writable_dirs() {
    chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
}

# Only local development prepares the database at application startup.
if [ "${APP_ENV:-local}" = "local" ]; then
    find bootstrap/cache -maxdepth 1 -type f -name '*.php' -delete
    writable_dirs
    php artisan migrate --force
    php artisan afree:modules:discover
    # Files created by the commands above belong to root.
    writable_dirs
elif [ "${APP_ENV:-local}" != "testing" ]; then
    writable_dirs
fi

exec "$@"
