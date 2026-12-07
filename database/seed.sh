#!/usr/bin/env sh
# Jalankan ulang schema + seeder (data sensor di-reset) pada container database yang sedang berjalan.
#   ./database/seed.sh
set -eu
cd "$(dirname "$0")/.."
docker compose ${COMPOSE_PROJECT:+-p "$COMPOSE_PROJECT"} exec -T app env SEED_DEMO=force php database/migrate.php
