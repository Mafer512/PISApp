#!/bin/sh
# Arranque del contenedor de PISApp.
set -e

# El hosting indica el puerto en $PORT (Render: 10000 por omisión).
PORT="${PORT:-8080}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# APP_KEY: se acepta el formato de Laravel (base64:...) o cualquier secreto
# aleatorio (p. ej. el que genera Render); en ese caso se deriva una clave
# válida de 32 bytes con SHA-256, siempre la misma para el mismo secreto.
if [ -z "${APP_KEY}" ]; then
    echo "ERROR: falta la variable APP_KEY (genérala con: php artisan key:generate --show)." >&2
    exit 1
fi
case "${APP_KEY}" in
    base64:*) ;;
    *) APP_KEY="base64:$(php -r 'echo base64_encode(hash("sha256", getenv("APP_KEY"), true));')"
       export APP_KEY ;;
esac

# Render publica la URL del servicio en RENDER_EXTERNAL_URL.
if [ -z "${APP_URL}" ] && [ -n "${RENDER_EXTERNAL_URL}" ]; then
    export APP_URL="${RENDER_EXTERNAL_URL}"
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

# Base nueva (Supabase): migraciones, catálogos iniciales y administrador.
# Para una base institucional existente deja RUN_MIGRATIONS=false y que TI
# revise y ejecute las migraciones manualmente (ver ENTREGA_EMPRESA_LEER_PRIMERO.md).
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force
    php artisan pisapp:catalogos-iniciales
    php artisan pisapp:admin

    # Numeración inicial opcional (solo se aplica la primera vez: los
    # comandos se niegan a reiniciar contadores o series ya en uso).
    if [ -n "${PISAPP_CONSECUTIVO_REC}" ] && [ -n "${PISAPP_CONSECUTIVO_INI}" ]; then
        php artisan pisapp:grupos:configurar-consecutivo \
            "${PISAPP_CONSECUTIVO_REC}" "${PISAPP_CONSECUTIVO_INI}" \
            || echo "Consecutivos de grupo: ya configurados; sin cambios."
    fi

    if [ -n "${PISAPP_FOLIO_INI}" ] && [ -n "${PISAPP_FOLIO_REC}" ]; then
        ANIO="$(date +%Y)"
        for A in "${ANIO}" "$((ANIO + 1))"; do
            php artisan pisapp:folios:configurar-serie "${A}" \
                "${PISAPP_FOLIO_INI}" "${PISAPP_FOLIO_REC}" \
                || echo "Series de folios ${A}: ya configuradas; sin cambios."
        done
    fi
fi

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
