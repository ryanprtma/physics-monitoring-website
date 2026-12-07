#!/usr/bin/env bash
# Setup awal project Railway (sekali saja). Setelah ini, deploy berjalan otomatis lewat GitHub Actions.
#
# Prasyarat: Node >= 22, sudah login Railway:   npx railway login
# Jalankan dari root repo:                      ./scripts/railway-bootstrap.sh
#
# Yang dilakukan:
#   1. membuat project Railway "physics-monitoring" dan me-link folder ini
#   2. membuat resource dari .railway/railway.ts (PostgreSQL, web, worker)
#   3. deploy pertama web + worker (pre-deploy menjalankan migrasi + seeder demo)
#   4. membuat domain publik untuk service web
set -euo pipefail
cd "$(dirname "$0")/.."

PROJECT_NAME="${RAILWAY_PROJECT_NAME:-physics-monitoring}"
rw() { npx --no-install railway "$@"; }

[ -d node_modules/@railway/cli ] || npm ci

echo "==> Akun Railway"
rw whoami

if rw status >/dev/null 2>&1; then
  echo "==> Folder ini sudah ter-link ke project Railway, langkah init dilewati"
else
  echo "==> Membuat project $PROJECT_NAME"
  rw init --name "$PROJECT_NAME"
fi

echo "==> Rencana infrastruktur"
rw config plan

echo "==> Menerapkan infrastruktur (PostgreSQL, web, worker)"
rw config apply --yes

echo "dev-bootstrap" > VERSION
trap 'rm -f VERSION' EXIT

echo "==> Deploy pertama: web"
rw up --service web --ci
echo "==> Deploy pertama: worker"
rw up --service worker --ci

echo "==> Domain publik service web"
rw domain --service web

cat <<'EOF'

Selesai. Langkah terakhir untuk mengaktifkan CD di GitHub Actions:

  1. Railway dashboard -> project physics-monitoring -> Settings -> Tokens
     -> buat Project Token untuk environment "production".
  2. GitHub repo -> Settings -> Secrets and variables -> Actions:
       Secret   RAILWAY_TOKEN      = <project token>
       Variable RAILWAY_PUBLIC_URL = https://<domain dari output di atas>
     (atau dengan gh CLI:
       gh secret set RAILWAY_TOKEN
       gh variable set RAILWAY_PUBLIC_URL --body https://<domain>)

Setiap push ke main yang lolos CI akan otomatis: apply IaC -> deploy web & worker
-> menunggu versi baru live -> smoke test production.
EOF
