#!/usr/bin/env bash
# Smoke test end-to-end: halaman demo, login akun demo, dan semua modul.
#   BASE_URL=http://localhost:8080 ./scripts/smoke-test.sh
set -euo pipefail
BASE_URL="${BASE_URL:-http://localhost:8080}"
USER="${DEMO_USERNAME:-admin}"
PASS="${DEMO_PASSWORD:-admin123}"
JAR="$(mktemp)"; trap 'rm -f "$JAR"' EXIT
fail() { echo "FAIL: $*" >&2; exit 1; }

# 1. Kunjungan pertama diarahkan ke login dengan form terisi akun demo
page="$(curl -fsSL -c "$JAR" "$BASE_URL/")"
grep -q 'Mode Demo' <<<"$page" || fail "banner mode demo tidak tampil"
grep -q "value=\"$USER\"" <<<"$page" || fail "username demo tidak terisi"
echo "ok  landing -> login form terisi"

# 2. Login user dengan akun demo
code="$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" \
  --data-urlencode "username=$USER" --data-urlencode "password=$PASS" --data "login=" "$BASE_URL/login.php")"
[[ "$code" == "302" ]] || fail "login user mengembalikan HTTP $code"
echo "ok  login user"

# 3. Semua modul menampilkan data seeder
for p in modul/suhu.php modul/kelembaban.php modul/air.php modul/admin.php modul/admin1.php modul/admin2.php \
         tambahan/grafik.php tambahan/grafik1.php tambahan/grafik2.php; do
  body="$(curl -fsS -b "$JAR" "$BASE_URL/$p")"
  grep -qiE 'fatal error|warning:|deprecated:' <<<"$body" && fail "$p menampilkan error PHP"
  rows="$(grep -c '<td>' <<<"$body" || true)"
  case "$p" in modul/*) [[ "$rows" -gt 0 ]] || fail "$p tidak menampilkan data" ;; esac
  echo "ok  $p"
done
for p in tambahan/unduh.php tambahan/unduh1.php tambahan/unduh2.php; do
  lines="$(curl -fsS -b "$JAR" "$BASE_URL/$p" | wc -l)"
  [[ "$lines" -gt 300 ]] || fail "$p hanya $lines baris"
  echo "ok  $p ($lines baris CSV)"
done

# 4. Login admin dengan akun demo
code="$(curl -s -o /dev/null -w '%{http_code}' \
  --data-urlencode "username=$USER" --data-urlencode "password=$PASS" --data "login1=" "$BASE_URL/admin.php")"
[[ "$code" == "302" ]] || fail "login admin mengembalikan HTTP $code"
echo "ok  login admin"
echo "Semua smoke test lulus."
