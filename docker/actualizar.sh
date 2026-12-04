#!/usr/bin/env bash
# Actualiza a la última versión del repositorio. Las migraciones se aplican solas al arrancar.
set -euo pipefail
cd "$(dirname "$0")/.."
docker/copia.sh
git pull --ff-only
docker compose build
docker compose up -d --remove-orphans
docker image prune -f >/dev/null
docker compose ps
