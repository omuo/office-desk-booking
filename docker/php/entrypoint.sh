#!/bin/sh
# Punto de entrada de la imagen de la aplicación. Papeles:
#   app        PHP-FPM; aplica las migraciones pendientes al arrancar
#   queue      cola de correos
#   scheduler  tareas programadas (liberaciones, auditoría…)
#   otro       se ejecuta tal cual (p. ej. "php artisan reservas:admin usuario")
set -e
cd /var/www/html

esperar_bd() {
    until php -r '
        try { new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); }
        catch (Throwable $e) { exit(1); }'; do
        echo "Esperando a la base de datos…"
        sleep 3
    done
}

preparar() {
    if [ -z "$APP_KEY" ]; then
        echo "Falta APP_KEY en el .env (ejecuta docker/instalar.sh)." >&2
        exit 1
    fi
    php artisan optimize --quiet
}

case "${1:-app}" in
    app)
        preparar
        esperar_bd
        if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
            php artisan migrate --force --no-interaction
        fi
        exec php-fpm
        ;;
    queue)
        preparar
        esperar_bd
        exec php artisan queue:work --sleep=3 --tries=3 --max-time=3600
        ;;
    scheduler)
        preparar
        esperar_bd
        exec php artisan schedule:work
        ;;
    *)
        exec "$@"
        ;;
esac
