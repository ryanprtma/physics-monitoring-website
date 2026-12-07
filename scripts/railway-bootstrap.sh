#!/usr/bin/env bash
# Setup awal di project Railway yang SUDAH ADA ("Ryan's Portofolio", Free plan, dipakai bersama
# kuantum-api). Jalankan sekali; setelah itu deploy berjalan otomatis lewat GitHub Actions.
#
# Prasyarat: Node >= 22, sudah login:   npx railway login
# Jalankan dari root repo:              ./scripts/railway-bootstrap.sh
#
# Yang dilakukan:
#   1. link folder ini ke project + environment production
#   2. `railway config plan` — BERHENTI bila ada resource yang akan dihapus
#   3. `railway config apply` — hanya membuat/mengubah service physics-monitoring (named partial)
#   4. set variable CRON_TOKEN acak di service (tidak ditampilkan)
#   5. deploy pertama (pre-deploy: buat database physics_monitoring + schema + seeder demo)
#   6. domain publik *.up.railway.app
set -euo pipefail
cd "$(dirname "$0")/.."

PROJECT_ID="${RAILWAY_PROJECT_ID:-574ffdf4-0d9c-443b-a4d0-ca0a39d21434}"
ENVIRONMENT="${RAILWAY_ENVIRONMENT:-production}"
SERVICE="physics-monitoring"
rw() { npx --no-install railway "$@"; }

[ -d node_modules/@railway/cli ] || npm ci

echo "==> Akun Railway"
rw whoami

echo "==> Link ke project $PROJECT_ID ($ENVIRONMENT)"
rw link --project "$PROJECT_ID" --environment "$ENVIRONMENT" >/dev/null
rw status | sed -n '1,8p'

echo "==> Rencana infrastruktur"
plan="$(rw config plan 2>&1)"
echo "$plan"
if ! grep -qE 'Plan: .* 0 to destroy' <<<"$plan" && ! grep -qiE 'no changes' <<<"$plan"; then
  echo "!! Plan berisi penghapusan resource atau tidak bisa dibaca. Dibatalkan, tidak ada yang diubah." >&2
  exit 1
fi

echo "==> Menerapkan infrastruktur (service $SERVICE)"
rw config apply --yes

echo "==> CRON_TOKEN"
if rw variable list --service "$SERVICE" --kv 2>/dev/null | cut -d= -f1 | grep -qx CRON_TOKEN; then
  echo "CRON_TOKEN sudah ada, tidak diubah."
else
  # Lewat stdin agar token tidak muncul di argumen proses maupun di layar.
  openssl rand -hex 32 | tr -d '\n' | rw variable set CRON_TOKEN --stdin --service "$SERVICE" --skip-deploys >/dev/null
  echo "CRON_TOKEN acak dibuat di service $SERVICE (lihat nilainya di dashboard Railway -> Variables)."
fi

echo "dev-bootstrap" > VERSION
trap 'rm -f VERSION' EXIT

echo "==> Deploy pertama"
rw up --service "$SERVICE" --ci

echo "==> Domain publik"
if rw domain list --service "$SERVICE" 2>/dev/null | grep -q 'up.railway.app'; then
  rw domain list --service "$SERVICE"
else
  rw domain --service "$SERVICE"
fi

cat <<EOF

Selesai. Langkah terakhir di GitHub (Settings -> Secrets and variables -> Actions):

  Secret   RAILWAY_TOKEN      = Project Token Railway (Project Settings -> Tokens, environment $ENVIRONMENT)
  Secret   CRON_TOKEN         = nilai variable CRON_TOKEN di service $SERVICE (dashboard Railway -> Variables)
  Variable RAILWAY_PUBLIC_URL = https://<domain di atas>

Setelah itu:
  - push ke main yang lolos CI -> deploy otomatis + smoke test production
  - setiap 5 jam workflow "Fetch data" memanggil /cron.php untuk mengambil data Open-Meteo
EOF
