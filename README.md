# Physics Monitoring Website

Sistem monitoring **Suhu, Kelembaban, dan Ketinggian Air** untuk Laboratorium Oseanografi Fisis
dan Sains Atmosfir, Jurusan Fisika FMIPA Universitas Sriwijaya (Inderalaya, Sumatera Selatan).

## Tech stack

| Lapisan    | Teknologi |
|------------|-----------|
| Backend    | PHP 8.3 native (tanpa framework), PDO `pdo_pgsql` + prepared statement, session + cookie auth, `password_hash` (bcrypt) |
| Database   | PostgreSQL 16 — tabel `tbl_user`, `tbl_useradmin`, `tbl_suhu`, `tbl_kelembaban`, `tbl_air` |
| Frontend   | HTML + CSS kustom (`atur.css`), Bootstrap 4.5 (halaman login/registrasi), jQuery 3.5.1 slim |
| Grafik     | Chart.js 2.x (`config/Chart.js`) |
| Export     | CSV via `tambahan/unduh*.php` |
| Worker     | PHP CLI scheduler (`worker/`) — data cuaca Open-Meteo tiap 5 jam |
| Runtime    | Docker: `php:8.3-apache` + `postgres:16` (docker-compose) |
| Hosting    | Railway (Free plan) — service `physics-monitoring` di project bersama, Postgres bersama dengan database terpisah, didefinisikan di `.railway/railway.ts` (IaC, named partial) |
| CI/CD      | GitHub Actions — lint, secret scan, e2e Docker, typecheck IaC → apply IaC → deploy → smoke test production |

## Struktur

```
index.php, login.php, register.php     halaman publik + login user
admin.php, registeradmin.php           login & registrasi admin
health.php                             health check (DB, versi commit, data terbaru)
cron.php                               pemicu fetch data via HTTP (dipakai jadwal GitHub Actions di Railway)
modul/suhu|kelembaban|air.php          dashboard monitoring (user)
modul/admin|admin1|admin2.php          input data sensor (admin)
tambahan/grafik*.php, unduh*.php       grafik Chart.js & export CSV
config/                                koneksi DB (PDO), helper env, mode demo
database/                              schema, seeder, migrate.php
worker/                                service pengambil data per modul + scheduler
scripts/                               smoke test, worker test, bootstrap Railway
.railway/railway.ts                    infrastruktur Railway (Infrastructure as Code)
.github/workflows/                     ci.yml (CI/CD) + deploy.yml (deploy Railway)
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

Mode demo dikendalikan oleh `DEMO_MODE` (aktif di lokal dan di Railway, karena ini website demo).

## Database & seeder

`database/01_schema.sql` dan `database/02_seed.sql` dijalankan otomatis saat volume PostgreSQL pertama kali dibuat.
Seeder berisi:

- Akun: `admin` dan `mahasiswa` (tbl_user), `admin` (tbl_useradmin) — password `admin123`
- 336 pembacaan per jam (14 hari terakhir hingga jam sekarang) untuk suhu, kelembaban, dan
  ketinggian air hujan, dengan pola harian yang realistis

`php database/migrate.php` (pre-deploy command di Railway): schema selalu dipastikan, seeder hanya bila
database kosong (`SEED_DEMO=auto|force|off`).

```bash
./database/seed.sh                                    # jalankan ulang seeder (data sensor di-reset)
docker compose down -v && docker compose up -d --wait # reset total database
docker compose exec db psql -U monitoring fisika      # shell PostgreSQL
```

## Worker pengambil data

Data untuk **Universitas Sriwijaya Indralaya** (-3.2180, 104.6505) diambil dari
[Open-Meteo](https://open-meteo.com) (gratis, tanpa API key) **setiap 5 jam**, satu service per modul.
Lokal: service `worker` (scheduler) di docker-compose. Railway (Free plan): workflow GitHub Actions
`fetch-data.yml` memanggil `POST /cron.php` dengan header `Authorization: Bearer $CRON_TOKEN`.

| Modul | Service | Data | Tabel |
|-------|---------|------|-------|
| Suhu | `SuhuService` | temperatur udara 2 m (°C) | `tbl_suhu` |
| Kelembaban | `KelembabanService` | kelembaban relatif 2 m (%) | `tbl_kelembaban` |
| Ketinggian Air | `AirService` | ketinggian air hujan, akumulasi 5 jam terakhir (mm → cm) | `tbl_air` |

Tidak ada API publik untuk ketinggian muka air di Unsri, sehingga modul air memakai ketinggian air hujan.
Penyimpanan idempotent: unique index `(tanggal, waktu)` + `ON CONFLICT DO NOTHING`.

```bash
docker compose logs -f worker                                   # pantau scheduler
docker compose exec worker php worker/run.php                   # ambil data sekarang
docker compose exec worker php worker/run.php --module=suhu     # satu modul
docker compose exec worker php worker/run.php --dry-run         # tanpa menyimpan
```

Variabel: `WORKER_INTERVAL_HOURS` (default 5), `WORKER_LATITUDE`, `WORKER_LONGITUDE`,
`WORKER_LOCATION_NAME`, `OPEN_METEO_FIXTURE` (file JSON untuk test/offline).

## Testing

```bash
./scripts/smoke-test.sh     # login demo + semua modul
./scripts/worker-test.sh    # worker per modul (pakai fixture, tanpa jaringan)
npm ci && npm run railway:check   # typecheck .railway/railway.ts
```

## Konfigurasi

Dibaca berurutan dari environment variable → `config/env.local.php` (tidak di-commit) → default Docker lokal.
Variabel: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` (atau standar PostgreSQL `PGHOST`,
`PGPORT`, `PGDATABASE`, `PGUSER`, `PGPASSWORD`, yang dipakai di Railway), `DEMO_MODE`, `DEMO_USERNAME`,
`DEMO_PASSWORD`, `SEED_DEMO`.

## Deploy (Railway) & CI/CD

Lihat [docs/CICD-PLAN.md](docs/CICD-PLAN.md). Ringkasnya: setup sekali dengan
`./scripts/railway-bootstrap.sh`, set secret `RAILWAY_TOKEN` + `CRON_TOKEN` dan variable
`RAILWAY_PUBLIC_URL` di GitHub, lalu setiap push ke `main` yang lolos CI otomatis ter-deploy dan
diverifikasi, dan data diambil otomatis setiap 5 jam.
