#!/usr/bin/env bash
# Copia de seguridad: base de datos, ficheros de la aplicación (plano, auditoría) y .env.
# Guarda en ./copias (o en COPIAS_DIR) y conserva 14 días. Programar a diario con cron, por ejemplo:
#   15 3 * * * /opt/reservas/docker/copia.sh >> /var/log/reservas-copia.log 2>&1
set -euo pipefail
cd "$(dirname "$0")/.."
DIR="${COPIAS_DIR:-$PWD/copias}"
TS=$(date +%Y%m%d-%H%M%S)
mkdir -p "$DIR"
chmod 700 "$DIR"
set -a; . ./.env; set +a
docker compose exec -T db mariadb-dump -u root -p"$DB_ROOT_PASSWORD" --single-transaction --routines "$DB_DATABASE" | gzip > "$DIR/bd-$TS.sql.gz"
docker compose exec -T app tar -C /var/www/html -czf - storage/app > "$DIR/ficheros-$TS.tar.gz"
cp .env "$DIR/env-$TS"
chmod 600 "$DIR"/*
find "$DIR" -type f -mtime +14 -delete
echo "Copia creada en $DIR ($TS)"
