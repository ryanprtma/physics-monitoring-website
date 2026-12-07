# Rencana CI/CD

## Gambaran pipeline

```
push / PR ──► CI ──────────────────────────────────────────────┐
              ├─ lint        php -l semua file                  │
              ├─ secret-scan gitleaks (seluruh history)         │
              ├─ e2e         docker compose up + seeder         │
              │              + scripts/smoke-test.sh            │
              └─ image       (main saja) build & push ke GHCR   │
                                                                ▼
main hijau ──► Deploy (workflow_run) ──► environment "production" (approval opsional)
                ├─ DEPLOY_TARGET=ftp ► upload ke shared hosting + tulis config/env.local.php
                └─ DEPLOY_TARGET=vps ► ssh ► docker compose -f docker-compose.prod.yml pull && up -d
```

File: `.github/workflows/ci.yml`, `.github/workflows/deploy.yml`, `docker-compose.prod.yml`.

## Tahap 1 — CI (aktif sekarang)

| Job | Tujuan | Gagal jika |
|-----|--------|-----------|
| `lint` | Syntax check PHP 8.3 | ada syntax error |
| `secret-scan` | Mencegah kredensial ter-commit (gitleaks) | ada secret terdeteksi |
| `e2e` | Build image, start MySQL, jalankan schema + seeder, smoke test login demo & semua modul | halaman error / data kosong / login gagal |
| `image` | Publish `ghcr.io/ryanprtma/physics-monitoring-website:{latest,sha}` | build gagal |

Tidak perlu konfigurasi tambahan — langsung jalan setelah push.

**Rekomendasi branch protection untuk `main`:** wajib PR, wajib status `PHP lint`, `Secret scan`,
`Seeder + smoke test (Docker)` hijau sebelum merge.

## Tahap 2 — CD (non-aktif sampai dikonfigurasi)

Workflow `Deploy` hanya jalan bila repository variable `DEPLOY_TARGET` di-set.
Buat environment **production** di *Settings → Environments* (tambahkan *required reviewers* bila
ingin approval manual sebelum deploy).

### Opsi A — Shared hosting (FTP), sesuai hosting saat ini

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
3. Preview environment per PR (mis. Render/Railway) memakai image dari GHCR dengan `DEMO_MODE=true`.
4. Backup database terjadwal (cron `mysqldump` di VPS atau scheduled workflow).

## Catatan keamanan

- Kredensial database production lama sebelumnya tertulis langsung di `config/koneksi.php`; kini
  dipindahkan ke environment/secret dan **tidak ikut di-commit**. Karena kredensial itu pernah tersebar di
  file lokal, **ganti password database production** sebelum mengaktifkan CD.
- `ctt.txt` (daftar username/password plaintext) masuk `.gitignore` dan tidak di-push.
