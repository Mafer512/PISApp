#!/bin/sh
# Arranque del contenedor de PISApp.
set -e

# El hosting indica el puerto en $PORT (Render: 10000 por omisión).
PORT="${PORT:-8080}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

if [ -z "${APP_KEY}" ]; then
    echo "ERROR: falta la variable APP_KEY (genérala con: php artisan key:generate --show)." >&2
    exit 1
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache

# Base nueva (Supabase): migraciones, catálogos iniciales y administrador.
# Para una base institucional existente deja RUN_MIGRATIONS=false y que TI
# revise y ejecute las migraciones manualmente (ver ENTREGA_EMPRESA_LEER_PRIMERO.md).
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force
    php artisan pisapp:catalogos-iniciales
    php artisan pisapp:admin
fi

exec apache2-foreground
