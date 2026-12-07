# Rencana CI/CD

## Gambaran pipeline

```
push / PR ──► CI ──────────────────────────────────────────────┐
              ├─ lint        php -l semua file                  │
              ├─ secret-scan gitleaks (seluruh history)         │
              ├─ e2e         docker compose up (app+worker+db)  │
              │              + smoke-test + worker-test         │
              │              + migrate.php idempotent           │
              └─ image       (main saja) build & push ke GHCR   │
                                                                ▼
main hijau ──► Deploy
                ├─ Railway GitHub integration ("Wait for CI")  ◄── direkomendasikan
                ├─ DEPLOY_TARGET=railway ► railway up (web + worker) via RAILWAY_TOKEN
                ├─ DEPLOY_TARGET=ftp     ► upload ke shared hosting + tulis config/env.local.php
                └─ DEPLOY_TARGET=vps     ► ssh ► docker compose -f docker-compose.prod.yml pull && up -d
```

File: `.github/workflows/ci.yml`, `.github/workflows/deploy.yml`, `railway.json`, `railway.worker.json`,
`docker-compose.prod.yml`, `database/migrate.php`.

## Tahap 1 — CI (aktif sekarang)

| Job | Tujuan | Gagal jika |
|-----|--------|-----------|
| `lint` | Syntax check PHP 8.3 | ada syntax error |
| `secret-scan` | Mencegah kredensial ter-commit (gitleaks) | ada secret terdeteksi |
| `e2e` | Build image, start app + worker + MySQL, schema + seeder, smoke test login demo & semua modul, worker test (fixture Open-Meteo, idempotensi, filter modul), migrasi idempotent | halaman error / data kosong / login gagal / worker gagal |
| `image` | Publish `ghcr.io/ryanprtma/physics-monitoring-website:{latest,sha}` | build gagal |

Tidak perlu konfigurasi tambahan — langsung jalan setelah push.

**Rekomendasi branch protection untuk `main`:** wajib PR, wajib status `PHP lint`, `Secret scan`,
`Seeder + smoke test (Docker)` hijau sebelum merge.

## Tahap 2 — CD (non-aktif sampai dikonfigurasi)

Workflow `Deploy` hanya jalan bila repository variable `DEPLOY_TARGET` di-set.
Buat environment **production** di *Settings → Environments* (tambahkan *required reviewers* bila
ingin approval manual sebelum deploy).

### Opsi R — Railway (direkomendasikan untuk demo)

Arsitektur: 3 service dalam satu project Railway — **web** (Apache + PHP), **worker** (scheduler 5 jam),
**MySQL** (template database Railway). Web dan worker di-build dari `Dockerfile` yang sama.

| Kebutuhan | Penanganan di repo |
|-----------|--------------------|
| Railway memberi `$PORT` | `docker/entrypoint.sh` mengubah port Apache |
| Variabel MySQL Railway (`MYSQLHOST`, …) | `config/env.php` membaca alias `MYSQL*` bila `DB_*` kosong |
| Tidak ada `docker-entrypoint-initdb.d` | `preDeployCommand: php database/migrate.php` di `railway.json` |
| MySQL Railway memakai UTC | seeder memakai `SET time_zone = '+07:00'`; PHP diset `Asia/Jakarta` |
| Worker sebagai proses terpisah | `railway.worker.json` → `php worker/scheduler.php`, restart `ALWAYS`, berhenti rapi saat SIGTERM |

Langkah setup (sekali, via dashboard Railway):

1. **New Project → Deploy from GitHub repo** → pilih repo ini, beri nama service `web`
   (`railway.json` di root otomatis dipakai).
2. **+ New → Database → MySQL**.
3. Di service `web` → *Variables*, tambahkan reference variables:
   ```
   MYSQLHOST=${{MySQL.MYSQLHOST}}
   MYSQLPORT=${{MySQL.MYSQLPORT}}
   MYSQLUSER=${{MySQL.MYSQLUSER}}
   MYSQLPASSWORD=${{MySQL.MYSQLPASSWORD}}
   MYSQLDATABASE=${{MySQL.MYSQLDATABASE}}
   DEMO_MODE=true
   ```
4. *Settings → Networking → Generate Domain* untuk URL publik.
5. **+ New → GitHub repo** (repo yang sama) → nama `worker` → *Settings → Config-as-code* path
   `/railway.worker.json` → *Variables*: lima variabel `MYSQL*` yang sama (`DEMO_MODE` tidak perlu).
6. Di kedua service: *Settings → Source* → aktifkan **Wait for CI** agar deploy hanya terjadi setelah
   workflow CI di `main` hijau.

Deploy pertama menjalankan `migrate.php`: tabel dibuat dan data demo di-seed karena database masih kosong;
deploy berikutnya hanya memastikan schema tanpa menghapus data worker.

Alternatif tanpa GitHub integration: matikan auto-deploy di Railway, buat *Project Token*, lalu set repository
variable `DEPLOY_TARGET=railway` (opsional `RAILWAY_WEB_SERVICE`, `RAILWAY_WORKER_SERVICE`) dan secret
`RAILWAY_TOKEN`; workflow `Deploy` menjalankan `railway up` untuk kedua service setelah CI hijau.
Jangan aktifkan keduanya sekaligus agar tidak deploy dua kali.

Biaya: web + worker + MySQL berjalan terus; perhitungkan pemakaian kredit Railway (worker sangat ringan,
sebagian besar waktunya tidur).

### Opsi A — Shared hosting (FTP), sesuai hosting saat ini

Catatan: worker butuh proses yang berjalan terus atau cron; shared hosting gratis umumnya tidak mendukung
keduanya, sehingga data otomatis tidak akan masuk di opsi ini.

Variables: `DEPLOY_TARGET=ftp`, `FTP_SERVER_DIR` (mis. `/htdocs/`), `PRODUCTION_URL`, `DEMO_MODE` (opsional).
Secrets: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`.

Workflow menulis `config/env.local.php` dari secrets lalu meng-upload file yang berubah saja.
Schema/seeder dijalankan manual sekali lewat phpMyAdmin hosting (`database/01_schema.sql`,
lalu `02_seed.sql` bila ingin data demo).

### Opsi B — VPS dengan Docker (direkomendasikan untuk jangka panjang)

Variables: `DEPLOY_TARGET=vps`, `VPS_APP_DIR`, `PRODUCTION_URL`.
Secrets: `SSH_HOST`, `SSH_USER`, `SSH_KEY`.

Persiapan server sekali: install Docker, salin `docker-compose.prod.yml`, folder `database/`, dan `.env`
(isi kredensial kuat, `DEMO_MODE=false` kecuali memang server demo), `docker login ghcr.io` bila package private.
Deploy = pull image tag `latest` lalu `up -d`. Rollback = ubah tag ke `sha-<commit>` sebelumnya lalu `up -d`.

## Tahap 3 — Pengembangan lanjutan

1. **Keamanan aplikasi** (prioritas tinggi, sebaiknya sebelum production publik):
   - query masih memakai string interpolasi (`$_POST`, `$_GET['hal']`, cookie `id`) → rawan SQL injection; ganti ke prepared statement;
   - halaman `modul/admin*.php` hanya cek `$_SESSION['login']`, sehingga user biasa bisa membuka halaman admin; pisahkan session admin;
   - `registeradmin.php` dapat diakses publik tanpa login;
   - `tambahan/unduh*.php` tidak memerlukan login.
2. Tambah static analysis (PHPStan level rendah) dan test PHPUnit untuk `config/function.php`.
3. Preview environment per PR (Railway PR environments) dengan `DEMO_MODE=true`.
4. Alert bila worker gagal berturut-turut (mis. cek umur data terbaru > 6 jam di endpoint health).
5. Backup database terjadwal (cron `mysqldump` di VPS atau scheduled workflow).

## Catatan keamanan

- Kredensial database production lama sebelumnya tertulis langsung di `config/koneksi.php`; kini
  dipindahkan ke environment/secret dan **tidak ikut di-commit**. Karena kredensial itu pernah tersebar di
  file lokal, **ganti password database production** sebelum mengaktifkan CD.
- `ctt.txt` (daftar username/password plaintext) masuk `.gitignore` dan tidak di-push.
