#!/usr/bin/env bash
# Test worker: memakai fixture Open-Meteo (tanpa jaringan), memastikan tiap modul tersimpan
# tepat satu kali walau dijalankan berulang, lalu membersihkan data test.
#   ./scripts/worker-test.sh
set -euo pipefail
COMPOSE=(docker compose ${COMPOSE_PROJECT:+-p "$COMPOSE_PROJECT"})
FIXTURE=/var/www/html/tests/fixtures/open-meteo.json
fail() { echo "FAIL: $*" >&2; exit 1; }
sql() {
  "${COMPOSE[@]}" exec -T db sh -c 'psql -qAt -F "	" -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"' <<<"$1"
}
run_worker() { "${COMPOSE[@]}" exec -T -e OPEN_METEO_FIXTURE="$FIXTURE" worker php worker/run.php "$@"; }
cleanup() {
  sql "DELETE FROM tbl_suhu WHERE tanggal='2020-01-01'; DELETE FROM tbl_kelembaban WHERE tanggal='2020-01-01'; DELETE FROM tbl_air WHERE tanggal='2020-01-01';" || true
}
trap cleanup EXIT

# Output ditangkap dulu: `cmd | grep -q` + pipefail bisa gagal palsu karena SIGPIPE.
out="$(run_worker --dry-run)"
grep -q 'dry-run' <<<"$out" || fail "dry-run tidak menampilkan hasil"
echo "ok  dry-run"

run_worker
run_worker   # dijalankan ulang: tidak boleh duplikat

check() { # tabel kolom nilai_diharapkan
  local got; got="$(sql "SELECT COUNT(*), MAX($2) FROM $1 WHERE tanggal='2020-01-01' AND waktu='07:15:00';")"
  [[ "$got" == $'1\t'"$3" ]] || fail "$1: diharapkan 1 baris bernilai $3, didapat '$got'"
  echo "ok  $1 = $3 (1 baris, idempotent)"
}
check tbl_suhu suhu 26.90
check tbl_kelembaban kelembaban 95.00
check tbl_air air 0.70          # (0 + 2.1 + 4.3 + 0 + 0.6) mm = 0.70 cm

out="$(run_worker --module=suhu,air --dry-run)"
grep -q 'suhu' <<<"$out" || fail "--module=suhu,air tidak menjalankan suhu"
if grep -q 'kelembaban' <<<"$out"; then fail "--module tidak memfilter"; fi
echo "ok  --module filter"

if "${COMPOSE[@]}" exec -T worker php worker/run.php --module=tidakada >/dev/null 2>&1; then
  fail "modul tidak dikenal harus exit 1"
fi
echo "ok  modul tidak dikenal ditolak"

# Endpoint /cron.php (pemicu fetch di Free plan hosting)
BASE_URL="${BASE_URL:-http://localhost:8080}"
CRON_TOKEN="${CRON_TOKEN:-local-cron-token}"
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
[[ "$(code -X POST "$BASE_URL/cron.php")" == 401 ]] || fail "cron.php tanpa token harus 401"
[[ "$(code -X POST -H 'Authorization: Bearer salah' "$BASE_URL/cron.php")" == 401 ]] || fail "cron.php token salah harus 401"
[[ "$(code "$BASE_URL/cron.php")" == 405 ]] || fail "cron.php GET harus 405"
resp="$(curl -s -X POST -H "Authorization: Bearer $CRON_TOKEN" "$BASE_URL/cron.php")"
grep -q '"status":"ok"' <<<"$resp" || fail "cron.php dengan token gagal: $resp"
check tbl_suhu suhu 26.90   # tetap 1 baris: idempotent juga lewat HTTP
echo "ok  cron.php (401 tanpa/salah token, 405 GET, 200 + idempotent dengan token)"

services="$("${COMPOSE[@]}" ps --status running --services)"
grep -qx worker <<<"$services" || fail "service worker tidak berjalan"
logs="$("${COMPOSE[@]}" logs worker)"
grep -q 'Scheduler aktif' <<<"$logs" || fail "scheduler tidak start"
echo "ok  scheduler berjalan"
echo "Semua worker test lulus."
