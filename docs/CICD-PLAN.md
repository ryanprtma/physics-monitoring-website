# CI/CD — GitHub Actions → Railway

## Arsitektur (Railway Free plan, project bersama)

```
Railway project "Ryan's Portofolio" (environment production, Free plan: 1 project, maks 3 service)
┌──────────────────────────────────────────────────────────────────────────┐
│  kuantum-api          repo lain — TIDAK dikelola repo ini                 │
│  Postgres             server bersama — TIDAK dikelola repo ini            │
│     ├─ database railway             (milik kuantum-api)                   │
│     └─ database physics_monitoring  (milik aplikasi ini, dibuat otomatis) │
│  physics-monitoring   ← repo ini (php:8.3-apache)                         │
│     pre-deploy: php database/migrate.php   healthcheck: /health.php       │
└──────────────────────────────────────────────────────────────────────────┘
GitHub Actions "Fetch data" ──(tiap 5 jam, POST /cron.php + token)──► physics-monitoring
```

- `.railway/railway.ts` adalah **named partial** (`export const partial = "physics-monitoring"`):
  `railway config apply` hanya mengelola service `physics-monitoring`. Tanpa partial, Railway akan
  merencanakan penghapusan `kuantum-api` dan `Postgres` (sudah dicek dengan `railway config plan`).
- Postgres direferensikan lewat variabel `${{Postgres.PGHOST}}` dkk., tidak dideklarasikan sebagai
  resource, sehingga pengaturannya tidak diubah oleh repo ini.
- Free plan tidak punya cron dan menidurkan service saat idle, sehingga tidak ada service worker terpisah:
  GitHub Actions memanggil `/cron.php` setiap 5 jam (sekaligus membangunkan service). Di Docker lokal,
  service `worker` (scheduler) tetap dipakai.

## Pipeline

```
PR ────────► lint ─ secret-scan ─ e2e ─ iac (typecheck + `railway config plan`)
push main ─► lint ─ secret-scan ─ e2e ─ iac ──► deploy (environment "production")
                                                 1. npm ci (Railway CLI + SDK IaC, versi di-pin)
                                                 2. railway config apply --yes   (hanya partial ini)
                                                 3. echo $GITHUB_SHA > VERSION
                                                 4. railway up --service physics-monitoring --ci
                                                 5. tunggu /health.php melaporkan versi = commit ini
                                                 6. scripts/smoke-test.sh ke URL production
cron 0 */5 * * * ─► fetch-data: POST /cron.php (Bearer CRON_TOKEN) → health.php
```

| Workflow / job | Isi | Gagal jika |
|-----|-----|-----------|
| `CI/CD` › `lint` | `php -l` semua file | syntax error |
| `CI/CD` › `secret-scan` | gitleaks seluruh history | ada secret ter-commit |
| `CI/CD` › `e2e` | docker compose (web + worker + Postgres), smoke test, worker test, `/cron.php` (401/405/200, idempotent), health, migrasi idempotent | halaman error, data kosong, login/worker/cron gagal |
| `CI/CD` › `iac` | typecheck `.railway/railway.ts`; di PR `railway config plan` | tipe IaC salah |
| `CI/CD` › `deploy` | apply IaC, deploy, verifikasi versi live, smoke test production | build/deploy gagal, versi tidak live dalam 10 menit, smoke test gagal |
| `Fetch data` | panggil `/cron.php` (retry untuk cold start) | fetch gagal 5x |

Pengaman:
- Deploy hanya dari `main` setelah semua job hijau; satu deploy pada satu waktu.
- `railway config apply` tanpa `--confirm-destructive`: rencana yang menghapus resource menggagalkan deploy.
  `scripts/railway-bootstrap.sh` juga berhenti bila plan berisi penghapusan.
- Migrasi = pre-deploy command; bila gagal, versi lama tetap melayani.
- Tanpa secret yang diperlukan, job deploy / fetch dilewati dengan peringatan (CI tetap hijau).

## Setup sekali

```bash
npm ci
npx railway login
./scripts/railway-bootstrap.sh
```

Bootstrap: link ke project, `config plan` (berhenti bila ada penghapusan), `config apply` (membuat service
`physics-monitoring`), membuat variable `CRON_TOKEN` acak (tidak ditampilkan), deploy pertama
(membuat database `physics_monitoring` + schema + seeder demo), dan domain `*.up.railway.app`.

Lalu di GitHub (*Settings → Secrets and variables → Actions*):

| Jenis | Nama | Nilai |
|-------|------|-------|
| Secret | `RAILWAY_TOKEN` | Project Token (*Railway → project → Settings → Tokens*, environment `production`) |
| Secret | `CRON_TOKEN` | nilai variable `CRON_TOKEN` di service `physics-monitoring` (*Railway → service → Variables*) |
| Variable | `RAILWAY_PUBLIC_URL` | `https://<domain physics-monitoring>.up.railway.app` |

Opsional: *required reviewers* di environment `production` dan branch protection `main`.

## Operasional

| Kebutuhan | Cara |
|-----------|------|
| Log | `npx railway logs --service physics-monitoring` |
| Status & data terbaru | `curl $RAILWAY_PUBLIC_URL/health.php` |
| Ambil data sekarang | GitHub → Actions → *Fetch data* → *Run workflow* |
| Deploy ulang manual | GitHub → Actions → *Deploy (Railway)* → *Run workflow* |
| Rollback | Railway → service → Deployments → *Redeploy* versi sebelumnya, atau `git revert` + push |
| Ubah infrastruktur | edit `.railway/railway.ts` → PR (lihat plan) → merge |
| Reset data demo | `SEED_DEMO=force` di service, redeploy, kembalikan ke `auto` |
| Shell database | `npx railway connect Postgres`, lalu `\c physics_monitoring` |

## Batasan Free plan

- Maks 1 project dan 3 service: project ini sudah penuh (kuantum-api, Postgres, physics-monitoring).
- Service tidur setelah 5–10 menit tanpa trafik keluar; request pertama setelahnya lebih lambat (cold start).
- Jadwal GitHub memakai UTC (00, 05, 10, 15, 20 UTC); jeda 4 jam di pergantian hari dan bisa tertunda
  beberapa menit. Jadwal otomatis dinonaktifkan GitHub bila repo tidak aktif 60 hari.
- Kredit $5/bulan dipakai bersama semua service di project.
- Upgrade ke Hobby memungkinkan worker sebagai service terpisah yang selalu hidup
  (`php worker/scheduler.php`) dan cron Railway.

## Catatan

- `railway.json` / `railway.toml` tidak dipakai: Railway tidak menerimanya untuk service baru dan berhenti
  membacanya pada 2027-01-01. Penggantinya `.railway/railway.ts`.
- Railway tidak membaca `.railway/` saat deploy; perubahan infrastruktur hanya berlaku lewat `config apply`.

## Pengembangan lanjutan

1. Halaman `modul/admin*.php` hanya cek `$_SESSION['login']` (user biasa bisa membuka halaman admin);
   `registeradmin.php` dan `tambahan/unduh*.php` dapat diakses tanpa login admin.
2. Alert bila data terbaru di `/health.php` lebih tua dari 6 jam.
3. Backup database terjadwal.
