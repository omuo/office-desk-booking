#!/usr/bin/env bash
# Instalación de Reserva de puestos con Docker (primera vez).
#   docker/instalar.sh [dirección]
# dirección: dominio (reservas.midominio.es) o IP pública del servidor. Si no se indica, se pregunta.
set -euo pipefail
cd "$(dirname "$0")/.."

command -v docker >/dev/null || { echo "Docker no está instalado (ver docker/README.md)."; exit 1; }
docker compose version >/dev/null 2>&1 || { echo "Falta el plugin docker compose."; exit 1; }

if [ ! -f .env ]; then
    SITE="${1:-}"
    if [ -z "$SITE" ]; then
        read -rp "Dominio o IP pública del servidor: " SITE
    fi
    cp docker/env.example .env
    chmod 600 .env
    sed -i "s|__SITE__|$SITE|g; s|__DB_PASSWORD__|$(openssl rand -hex 20)|; s|__DB_ROOT_PASSWORD__|$(openssl rand -hex 20)|" .env
    echo "Creado .env para $SITE (revisa ACME_EMAIL y el correo cuando los tengas)."
fi

echo "== Construyendo imágenes (la primera vez tarda unos minutos)…"
docker compose build

if ! grep -q '^APP_KEY=base64:' .env; then
    KEY=$(docker compose run --rm --no-deps -T app php artisan key:generate --show)
    sed -i "s|^APP_KEY=.*|APP_KEY=$KEY|" .env
    echo "Clave de la aplicación generada."
fi

echo "== Arrancando…"
docker compose up -d

echo "== Esperando a que la aplicación esté lista…"
for i in $(seq 1 60); do
    if [ "$(docker inspect -f '{{.State.Health.Status}}' "$(docker compose ps -q app)")" = "healthy" ]; then break; fi
    sleep 3
done

if [ "$(docker compose exec -T app php artisan tinker --execute='echo App\Models\Desk::count();' 2>/dev/null | tail -1)" = "0" ]; then
    echo "== Cargando el plano de ejemplo…"
    docker compose exec -T app php artisan plan:import
fi

docker compose ps
cat <<TXT

Instalación terminada. Siguiente paso, crear el primer administrador:

  docker compose exec app php artisan reservas:admin <usuario> [--email=correo]

Después entra en $(grep '^APP_URL=' .env | cut -d= -f2) con ese usuario y la contraseña provisional.
TXT
