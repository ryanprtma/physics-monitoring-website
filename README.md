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
| Runtime    | Docker: `php:8.3-apache` + `mysql:8.0` (docker-compose) |
| CI/CD      | GitHub Actions — lint, secret scan, smoke test e2e, image ke GHCR, deploy FTP/VPS |

## Struktur

```
index.php, login.php, register.php     halaman publik + login user
admin.php, registeradmin.php           login & registrasi admin
modul/suhu|kelembaban|air.php          dashboard monitoring (user)
modul/admin|admin1|admin2.php          input data sensor (admin)
tambahan/grafik*.php, unduh*.php       grafik Chart.js & export CSV
config/                                koneksi DB, helper env, mode demo
database/                              schema + seeder
scripts/smoke-test.sh                  smoke test end-to-end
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
- 336 pembacaan per jam (14 hari terakhir hingga jam sekarang) untuk suhu, kelembaban, dan ketinggian air,
  dengan pola harian yang realistis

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
./scripts/smoke-test.sh
```

## Konfigurasi

Konfigurasi dibaca berurutan dari environment variable → `config/env.local.php` (untuk shared hosting,
tidak di-commit) → default Docker lokal. Variabel: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`,
`DEMO_MODE`, `DEMO_USERNAME`, `DEMO_PASSWORD`.

## CI/CD

Lihat [docs/CICD-PLAN.md](docs/CICD-PLAN.md).
