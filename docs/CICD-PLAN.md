# CI/CD — GitHub Actions → Hosting (PaaS)

## Arsitektur (Free plan, project bersama)

```
Project hosting "Ryan's Portofolio" (environment production, Free plan: 1 project, maks 3 service)
┌──────────────────────────────────────────────────────────────────────────┐
│  kuantum-api          repo lain — TIDAK dikelola repo ini                 │
│  Postgres             server bersama — TIDAK dikelola repo ini            │
│     ├─ database default             (milik kuantum-api)                   │
│     └─ database physics_monitoring  (milik aplikasi ini, dibuat otomatis) │
│  physics-monitoring   ← repo ini (php:8.3-apache)                         │
│     pre-deploy: php database/migrate.php   healthcheck: /health.php       │
└──────────────────────────────────────────────────────────────────────────┘
GitHub Actions "Fetch data" ──(tiap 5 jam, POST /cron.php + token)──► physics-monitoring
```

- File IaC (`.railway/railway.ts`) adalah **named partial** (`export const partial = "physics-monitoring"`):
  `npm run infra:apply` hanya mengelola service `physics-monitoring`. Tanpa partial, platform akan
  merencanakan penghapusan `kuantum-api` dan `Postgres` (sudah dicek dengan `npm run infra:plan`).
- Postgres direferensikan lewat variabel `${{Postgres.PGHOST}}` dkk., tidak dideklarasikan sebagai
  resource, sehingga pengaturannya tidak diubah oleh repo ini.
- Free plan tidak punya cron dan menidurkan service saat idle, sehingga tidak ada service worker terpisah:
  GitHub Actions memanggil `/cron.php` setiap 5 jam (sekaligus membangunkan service). Di Docker lokal,
  service `worker` (scheduler) tetap dipakai.

## Pipeline

```
PR ────────► lint ─ secret-scan ─ e2e ─ iac (typecheck + `infra:plan`)
push main ─► lint ─ secret-scan ─ e2e ─ iac ──► deploy (environment "production")
                                                 1. npm ci (CLI hosting + SDK IaC, versi di-pin)
                                                 2. npm run infra:apply -- --yes (hanya partial ini)
                                                 3. echo $GITHUB_SHA > VERSION
                                                 4. npm run infra -- up --service physics-monitoring --ci
                                                 5. tunggu /health.php melaporkan versi = commit ini
                                                 6. scripts/smoke-test.sh ke URL production
cron 0 */5 * * * ─► fetch-data: POST /cron.php (Bearer CRON_TOKEN) → health.php
```

| Workflow / job | Isi | Gagal jika |
|-----|-----|-----------|
| `CI/CD` › `lint` | `php -l` semua file | syntax error |
| `CI/CD` › `secret-scan` | gitleaks seluruh history | ada secret ter-commit |
| `CI/CD` › `e2e` | docker compose (web + worker + Postgres), smoke test, worker test, `/cron.php` (401/405/200, idempotent), health, migrasi idempotent | halaman error, data kosong, login/worker/cron gagal |
| `CI/CD` › `iac` | typecheck file IaC; di PR `npm run infra:plan` | tipe IaC salah |
| `CI/CD` › `deploy` | apply IaC, deploy, verifikasi versi live, smoke test production | build/deploy gagal, versi tidak live dalam 10 menit, smoke test gagal |
| `Fetch data` | panggil `/cron.php` (retry untuk cold start) | fetch gagal 5x |

Pengaman:
- Deploy hanya dari `main` setelah semua job hijau; satu deploy pada satu waktu.
- `infra:apply` tanpa `--confirm-destructive`: rencana yang menghapus resource menggagalkan deploy.
  `scripts/deploy-bootstrap.sh` juga berhenti bila plan berisi penghapusan.
- Migrasi = pre-deploy command; bila gagal, versi lama tetap melayani.
- Tanpa secret yang diperlukan, job deploy / fetch dilewati dengan peringatan (CI tetap hijau).

## Setup sekali

```bash
npm ci
npm run infra -- login
./scripts/deploy-bootstrap.sh
```

Bootstrap: link ke project, `config plan` (berhenti bila ada penghapusan), `config apply` (membuat service
`physics-monitoring`), membuat variable `CRON_TOKEN` acak (tidak ditampilkan), deploy pertama
(membuat database `physics_monitoring` + schema + seeder demo), dan domain publik bawaan platform.

Lalu di GitHub (*Settings → Secrets and variables → Actions*):

| Jenis | Nama | Nilai |
|-------|------|-------|
| Secret | `DEPLOY_TOKEN` | Project Token (*dashboard hosting → project → Settings → Tokens*, environment `production`) |
| Secret | `CRON_TOKEN` | nilai variable `CRON_TOKEN` di service `physics-monitoring` (*dashboard hosting → service → Variables*) |
| Variable | `PUBLIC_URL` | `https://<domain publik physics-monitoring>` |

Nama lama `RAILWAY_TOKEN` / `RAILWAY_PUBLIC_URL` masih dibaca workflow sebagai fallback, jadi
repo yang sudah di-setup tidak perlu diubah dulu.

Opsional: *required reviewers* di environment `production` dan branch protection `main`.

## Operasional

| Kebutuhan | Cara |
|-----------|------|
| Log | `npm run infra -- logs --service physics-monitoring` |
| Status & data terbaru | `curl $PUBLIC_URL/health.php` |
| Ambil data sekarang | GitHub → Actions → *Fetch data* → *Run workflow* |
| Deploy ulang manual | GitHub → Actions → *Deploy* → *Run workflow* |
| Rollback | dashboard hosting → service → Deployments → *Redeploy* versi sebelumnya, atau `git revert` + push |
| Ubah infrastruktur | edit file IaC (`.railway/railway.ts`) → PR (lihat plan) → merge |
| Reset data demo | `SEED_DEMO=force` di service, redeploy, kembalikan ke `auto` |
| Shell database | `npm run infra -- connect Postgres`, lalu `\c physics_monitoring` |

## Batasan Free plan

- Maks 1 project dan 3 service: project ini sudah penuh (kuantum-api, Postgres, physics-monitoring).
- Service tidur setelah 5–10 menit tanpa trafik keluar; request pertama setelahnya lebih lambat (cold start).
- Jadwal GitHub memakai UTC (00, 05, 10, 15, 20 UTC); jeda 4 jam di pergantian hari dan bisa tertunda
  beberapa menit. Jadwal otomatis dinonaktifkan GitHub bila repo tidak aktif 60 hari.
- Kredit $5/bulan dipakai bersama semua service di project.
- Upgrade ke Hobby memungkinkan worker sebagai service terpisah yang selalu hidup
  (`php worker/scheduler.php`) dan cron bawaan platform.

## Catatan

- Config file JSON/TOML lama tidak dipakai: platform tidak menerimanya untuk service baru dan berhenti
  membacanya pada 2027-01-01. Penggantinya file IaC di `.railway/`.
- Platform tidak membaca `.railway/` saat deploy; perubahan infrastruktur hanya berlaku lewat `config apply`.

## Pengembangan lanjutan

1. Halaman `modul/admin*.php` hanya cek `$_SESSION['login']` (user biasa bisa membuka halaman admin);
   `registeradmin.php` dan `tambahan/unduh*.php` dapat diakses tanpa login admin.
2. Alert bila data terbaru di `/health.php` lebih tua dari 6 jam.
3. Backup database terjadwal.
