#!/bin/sh
set -e

cd /var/www/html

# Izinkan perintah one-off (mis. php artisan ...) tanpa menyalakan web server.
if [ "$#" -gt 0 ] && [ "$1" != "php-fpm" ]; then
    exec "$@"
fi

if [ "${SKIP_MIGRATIONS:-false}" != "true" ]; then
    php artisan migrate --force --no-interaction
fi

if [ "${SKIP_SEED:-false}" != "true" ]; then
    php artisan db:seed --class=RolePermissionSeeder --force --no-interaction
    php artisan db:seed --class=AdminUserSeeder --force --no-interaction

    # Katalog demo untuk tugas kuliah: aman dijalankan ulang (upsert/updateOrCreate).
    php artisan db:seed --class=FacilitySeeder --force --no-interaction
    php artisan db:seed --class=CanteenSeeder --force --no-interaction
fi

# Worker antrean email/notifikasi. Jalankan di container yang sama dengan web;
# loop sederhana menyalakan ulang worker jika prosesnya berhenti.
(
    while true; do
        php artisan queue:work --tries=3 --timeout=60 --sleep=3 --max-time=3600
        sleep 1
    done
) > /dev/stdout 2>&1 &

# Penjadwal command terjadwal (expire, release-no-show, complete,
# send-reminders). Jalankan di container yang sama dengan web;
# loop sederhana menyalakan ulang scheduler jika prosesnya berhenti.
(
    while true; do
        php artisan schedule:work
        sleep 1
    done
) > /dev/stdout 2>&1 &

export PORT="${PORT:-10000}"
envsubst '${PORT}' < /nginx.conf.template > /etc/nginx/http.d/default.conf

php-fpm -D
exec nginx -g 'daemon off;'
