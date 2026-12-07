#!/usr/bin/env sh
# Jalankan ulang schema + seeder pada container database yang sedang berjalan.
#   ./database/seed.sh
set -eu
cd "$(dirname "$0")/.."
for f in database/01_schema.sql database/02_seed.sql; do
  echo ">> $f"
  docker compose ${COMPOSE_PROJECT:+-p "$COMPOSE_PROJECT"} exec -T db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < "$f"
done
echo "Seeder selesai."
