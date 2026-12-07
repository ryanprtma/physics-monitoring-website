# Physics Monitoring Website

Sistem monitoring **Suhu, Kelembaban, dan Ketinggian Air** untuk Laboratorium Oseanografi Fisis
dan Sains Atmosfir, Jurusan Fisika FMIPA Universitas Sriwijaya (Inderalaya, Sumatera Selatan).

## Tech stack

| Lapisan    | Teknologi |
|------------|-----------|
| Backend    | PHP native (tanpa framework), ekstensi `mysqli`, session + cookie auth, `password_hash` (bcrypt) |
| Database   | MySQL 8 — tabel `tbl_user`, `tbl_useradmin`, `tbl_suhu`, `tbl_kelembaban`, `tbl_air` |
| Frontend   | HTML + CSS kustom (`atur.css`), Bootstrap 4.5 (halaman login/registrasi), jQuery 3.5.1 slim |
| Grafik     | Chart.js 2.x (`config/Chart.js`) |
| Export     | CSV via `tambahan/unduh*.php` |
| Worker     | PHP CLI scheduler (`worker/`) — data cuaca Open-Meteo tiap 5 jam |
| Runtime    | Docker: `php:8.3-apache` + `mysql:8.0` (docker-compose) |
| CI/CD      | GitHub Actions — lint, secret scan, smoke test e2e, image ke GHCR, deploy Railway/FTP/VPS |

## Struktur

```
index.php, login.php, register.php     halaman publik + login user
admin.php, registeradmin.php           login & registrasi admin
modul/suhu|kelembaban|air.php          dashboard monitoring (user)
modul/admin|admin1|admin2.php          input data sensor (admin)
tambahan/grafik*.php, unduh*.php       grafik Chart.js & export CSV
config/                                koneksi DB, helper env, mode demo
database/                              schema, seeder, migrate.php
worker/                                service pengambil data per modul + scheduler
scripts/                               smoke test & worker test
railway.json, railway.worker.json      konfigurasi deploy Railway (web & worker)
```

## Menjalankan lokal

```bash
cp .env.example .env
docker compose up -d --build --wait
```

Buka http://localhost:8080 — saat pertama kali dibuka langsung diarahkan ke form login yang
**sudah terisi akun admin demo**; cukup klik **Sign in**.

| Halaman | Username | Password |
|---------|----------|----------|
| Login user (`/login.php`) | `admin` | `admin123` |
| Login admin (`/admin.php`) | `admin` | `admin123` |

Mode demo dikendalikan oleh `DEMO_MODE` (default `true` di docker-compose lokal, `false` di production).

## Seeder

`database/01_schema.sql` dan `database/02_seed.sql` dijalankan otomatis saat volume MySQL pertama kali dibuat.
Seeder berisi:

- Akun: `admin` dan `mahasiswa` (tbl_user), `admin` (tbl_useradmin) — password `admin123`
- 336 pembacaan per jam (14 hari terakhir hingga jam sekarang) untuk suhu, kelembaban, dan
  ketinggian air hujan, dengan pola harian yang realistis

Di environment tanpa `docker-entrypoint-initdb.d` (Railway), pakai `php database/migrate.php`: schema
selalu dijalankan, seeder hanya bila database kosong (`SEED_DEMO=auto|force|off`).

## Worker pengambil data

Service `worker` (docker-compose) mengambil data untuk **Universitas Sriwijaya Indralaya**
(-3.2180, 104.6505) dari [Open-Meteo](https://open-meteo.com) (gratis, tanpa API key) saat start lalu
**setiap 5 jam**, satu service per modul:

| Modul | Service | Data | Tabel |
|-------|---------|------|-------|
| Suhu | `SuhuService` | temperatur udara 2 m (°C) | `tbl_suhu` |
| Kelembaban | `KelembabanService` | kelembaban relatif 2 m (%) | `tbl_kelembaban` |
| Ketinggian Air | `AirService` | ketinggian air hujan, akumulasi 5 jam terakhir (mm → cm) | `tbl_air` |

Tidak ada API publik untuk ketinggian muka air di Unsri, sehingga modul air memakai ketinggian air hujan.
Penyimpanan idempotent: pembacaan dengan tanggal + waktu yang sama tidak diduplikasi.

```bash
docker compose logs -f worker                                   # pantau scheduler
docker compose exec worker php worker/run.php                   # ambil data sekarang
docker compose exec worker php worker/run.php --module=suhu     # satu modul
docker compose exec worker php worker/run.php --dry-run         # tanpa menyimpan
```

Variabel: `WORKER_INTERVAL_HOURS` (default 5), `WORKER_LATITUDE`, `WORKER_LONGITUDE`,
`WORKER_LOCATION_NAME`, `OPEN_METEO_FIXTURE` (file JSON untuk test/offline).
Tanpa Docker (cron): `0 0,5,10,15,20 * * * php /path/worker/run.php` — cron tidak bisa tepat 5 jam
lintas hari, jadi ada jeda 4 jam di pergantian hari.

Menjalankan ulang seeder (data sensor di-reset):

```bash
./database/seed.sh
```

Reset total database:

```bash
docker compose down -v && docker compose up -d --wait
```

## Testing

```bash
./scripts/smoke-test.sh     # login demo + semua modul
./scripts/worker-test.sh    # worker per modul (pakai fixture, tanpa jaringan)
```

## Konfigurasi

Konfigurasi dibaca berurutan dari environment variable → `config/env.local.php` (untuk shared hosting,
tidak di-commit) → default Docker lokal. Variabel: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`
(atau `MYSQLHOST`, `MYSQLPORT`, `MYSQLUSER`, `MYSQLPASSWORD`, `MYSQLDATABASE` dari Railway),
`DEMO_MODE`, `DEMO_USERNAME`, `DEMO_PASSWORD`, `SEED_DEMO`.

## CI/CD

Lihat [docs/CICD-PLAN.md](docs/CICD-PLAN.md) — termasuk langkah deploy ke Railway.
