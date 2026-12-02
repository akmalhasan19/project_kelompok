#!/bin/sh
set -e

cd /var/www/html

# Aiven MySQL memerlukan TLS. Render tidak bisa menyimpan file CA di image,
# jadi sertifikat disuntik dari environment variable saat runtime.
if [ -n "${AIVEN_CA_PEM:-}" ]; then
    printf '%s\n' "$AIVEN_CA_PEM" > /tmp/aiven-ca.pem
    export MYSQL_ATTR_SSL_CA=/tmp/aiven-ca.pem
fi

# Izinkan perintah one-off (mis. php artisan ...) tanpa menyalakan web server.
if [ "$#" -gt 0 ] && [ "$1" != "php-fpm" ]; then
    exec "$@"
fi

php artisan migrate --force --no-interaction
php artisan db:seed --class=RolePermissionSeeder --force --no-interaction
php artisan db:seed --class=AdminUserSeeder --force --no-interaction

export PORT="${PORT:-10000}"
envsubst '${PORT}' < /nginx.conf.template > /etc/nginx/http.d/default.conf

php-fpm -D
exec nginx -g 'daemon off;'
