# CI/CD — GitHub Actions → Railway

## Arsitektur

```
Railway project "physics-monitoring" (environment production)
┌────────────────────────────────────────────────────────────────────┐
│  web       php:8.3-apache  pre-deploy: php database/migrate.php     │
│            healthcheck /health.php, domain *.up.railway.app         │
│  worker    php worker/scheduler.php — Open-Meteo tiap 5 jam         │
│  postgres  PostgreSQL (PGHOST/PGUSER/... direferensikan ke web,     │
│            worker lewat private network)                            │
└────────────────────────────────────────────────────────────────────┘
Didefinisikan di .railway/railway.ts (Infrastructure as Code).
```

Web dan worker dibangun dari `Dockerfile` yang sama; worker hanya mengganti start command.

## Pipeline (`.github/workflows/ci.yml` + `deploy.yml`)

```
PR ────────► lint ─ secret-scan ─ e2e ─ iac (typecheck + `railway config plan`)
push main ─► lint ─ secret-scan ─ e2e ─ iac ──► deploy (environment "production")
                                                 1. npm ci (Railway CLI + SDK IaC, versi di-pin)
                                                 2. railway config apply --yes      (infra)
                                                 3. echo $GITHUB_SHA > VERSION
                                                 4. railway up --service web --ci
                                                 5. railway up --service worker --ci
                                                 6. tunggu /health.php melaporkan versi = commit ini
                                                 7. scripts/smoke-test.sh ke URL production
```

| Job | Isi | Gagal jika |
|-----|-----|-----------|
| `lint` | `php -l` semua file (PHP 8.3) | syntax error |
| `secret-scan` | gitleaks atas seluruh history | ada secret ter-commit |
| `e2e` | docker compose (web + worker + Postgres + seeder), smoke test, worker test (fixture Open-Meteo), health check, migrasi idempotent | halaman error, data kosong, login gagal, worker gagal |
| `iac` | typecheck `.railway/railway.ts`; di PR menampilkan `railway config plan` | tipe IaC salah |
| `deploy` | apply IaC, deploy web & worker, verifikasi versi live + smoke test production | build/deploy gagal, versi tidak live dalam 10 menit, smoke test gagal |

Pengaman:
- Deploy hanya dari `main` dan hanya setelah semua job hijau; satu deploy berjalan pada satu waktu.
- `railway config apply` tanpa `--confirm-destructive`: perubahan yang menghapus resource (mis. database)
  menggagalkan deploy alih-alih menghapus data.
- Migrasi berjalan sebagai pre-deploy command; kalau gagal, versi lama tetap melayani.
- Bila `RAILWAY_TOKEN` belum di-set, job deploy dilewati dengan peringatan (CI tetap hijau).

## Setup sekali

Prasyarat: akun Railway, Node ≥ 22.

```bash
npm ci
npx railway login
./scripts/railway-bootstrap.sh
```

Script bootstrap membuat project, menerapkan IaC (Postgres, web, worker), deploy pertama (database kosong →
schema + seeder demo), lalu membuat domain publik untuk `web`.

Lalu aktifkan CD di GitHub (*Settings → Secrets and variables → Actions*):

| Jenis | Nama | Nilai |
|-------|------|-------|
| Secret | `RAILWAY_TOKEN` | Project Token dari Railway (*Project Settings → Tokens*, environment `production`) |
| Variable | `RAILWAY_PUBLIC_URL` | `https://<domain web>.up.railway.app` (output bootstrap) |

Opsional: di *Settings → Environments → production* tambahkan *required reviewers* untuk approval manual
sebelum deploy, dan branch protection `main` yang mewajibkan job CI hijau.

## Operasional

| Kebutuhan | Cara |
|-----------|------|
| Lihat log | `npx railway logs --service web` / `--service worker` |
| Status & data terbaru | `curl $RAILWAY_PUBLIC_URL/health.php` |
| Deploy ulang manual | GitHub → Actions → *Deploy (Railway)* → *Run workflow* |
| Rollback | Railway dashboard → service → Deployments → *Redeploy* versi sebelumnya, atau `git revert` lalu push |
| Ubah infrastruktur | edit `.railway/railway.ts` → PR (lihat plan) → merge (di-apply otomatis) |
| Reset data demo | set variable `SEED_DEMO=force` pada `web`, redeploy, lalu kembalikan ke `auto` |
| Shell database | `npx railway connect postgres` |

## Catatan

- `railway.json` / `railway.toml` (Config as Code) tidak dipakai: Railway tidak menerimanya untuk service baru
  dan berhenti membacanya pada 2027-01-01. Penggantinya adalah `.railway/railway.ts`.
- Railway tidak membaca `.railway/` saat deploy; perubahan infrastruktur hanya berlaku lewat
  `railway config apply` (dijalankan otomatis oleh pipeline).
- Biaya: web, worker, dan Postgres berjalan terus; worker sangat ringan karena hampir selalu tidur.
- Kredensial database hosting lama (byethost) pernah tertulis di kode lokal dan tidak ikut di-commit;
  tetap disarankan menggantinya bila hosting itu masih aktif.

## Pengembangan lanjutan

1. Halaman `modul/admin*.php` hanya cek `$_SESSION['login']` (user biasa bisa membuka halaman admin);
   `registeradmin.php` dan `tambahan/unduh*.php` dapat diakses tanpa login admin.
2. PR preview environment Railway dengan database terpisah.
3. Alert bila data terbaru di `/health.php` lebih tua dari 6 jam (worker berhenti).
4. Backup database terjadwal (fitur backup Postgres Railway).
