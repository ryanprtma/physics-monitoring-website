#!/usr/bin/env bash
# Setup awal di project hosting yang SUDAH ADA ("Ryan's Portofolio", Free plan, dipakai bersama
# kuantum-api). Jalankan sekali; setelah itu deploy berjalan otomatis lewat GitHub Actions.
#
# Prasyarat: Node >= 22, sudah login:   npm run infra -- login
# Jalankan dari root repo:              ./scripts/deploy-bootstrap.sh
#
# Yang dilakukan:
#   1. link folder ini ke project + environment production
#   2. `config plan` — BERHENTI bila ada resource yang akan dihapus
#   3. `config apply` — hanya membuat/mengubah service physics-monitoring (named partial)
#   4. set variable CRON_TOKEN acak di service (tidak ditampilkan)
#   5. deploy pertama (pre-deploy: buat database physics_monitoring + schema + seeder demo)
#   6. domain publik bawaan platform
set -euo pipefail
cd "$(dirname "$0")/.."

PROJECT_ID="${DEPLOY_PROJECT_ID:-574ffdf4-0d9c-443b-a4d0-ca0a39d21434}"
ENVIRONMENT="${DEPLOY_ENVIRONMENT:-production}"
SERVICE="physics-monitoring"
cli() { npx --no-install railway "$@"; }

[ -d node_modules/@railway/cli ] || npm ci

echo "==> Akun hosting"
cli whoami

echo "==> Link ke project $PROJECT_ID ($ENVIRONMENT)"
cli link --project "$PROJECT_ID" --environment "$ENVIRONMENT" >/dev/null
cli status | sed -n '1,8p'

echo "==> Rencana infrastruktur"
plan="$(cli config plan 2>&1)"
echo "$plan"
if ! grep -qE 'Plan: .* 0 to destroy' <<<"$plan" && ! grep -qiE 'no changes' <<<"$plan"; then
  echo "!! Plan berisi penghapusan resource atau tidak bisa dibaca. Dibatalkan, tidak ada yang diubah." >&2
  exit 1
fi

echo "==> Menerapkan infrastruktur (service $SERVICE)"
cli config apply --yes

echo "==> CRON_TOKEN"
if cli variable list --service "$SERVICE" --kv 2>/dev/null | cut -d= -f1 | grep -qx CRON_TOKEN; then
  echo "CRON_TOKEN sudah ada, tidak diubah."
else
  # Lewat stdin agar token tidak muncul di argumen proses maupun di layar.
  openssl rand -hex 32 | tr -d '\n' | cli variable set CRON_TOKEN --stdin --service "$SERVICE" --skip-deploys >/dev/null
  echo "CRON_TOKEN acak dibuat di service $SERVICE (lihat nilainya di dashboard hosting -> Variables)."
fi

echo "dev-bootstrap" > VERSION
trap 'rm -f VERSION' EXIT

echo "==> Deploy pertama"
cli up --service "$SERVICE" --ci

echo "==> Domain publik"
if cli domain list --service "$SERVICE" 2>/dev/null | grep -q 'up.railway.app'; then
  cli domain list --service "$SERVICE"
else
  cli domain --service "$SERVICE"
fi

cat <<EOF

Selesai. Langkah terakhir di GitHub (Settings -> Secrets and variables -> Actions):

  Secret   DEPLOY_TOKEN       = Project Token (Project Settings -> Tokens, environment $ENVIRONMENT)
  Secret   CRON_TOKEN         = nilai variable CRON_TOKEN di service $SERVICE (dashboard hosting -> Variables)
  Variable PUBLIC_URL         = https://<domain di atas>

Setelah itu:
  - push ke main yang lolos CI -> deploy otomatis + smoke test production
  - setiap 5 jam workflow "Fetch data" memanggil /cron.php untuk mengambil data Open-Meteo
EOF
