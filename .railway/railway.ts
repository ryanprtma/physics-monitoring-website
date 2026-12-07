/**
 * Infrastructure as Code untuk Railway — project bersama "Ryan's Portofolio" (Free plan).
 *
 * File ini HANYA mendeklarasikan service website ini. Postgres dan kuantum-api di project yang sama
 * tidak dideklarasikan di sini; Postgres hanya direferensikan lewat variabel `${{Postgres.*}}`.
 * Aplikasi memakai database terpisah (DB_NAME) di server Postgres tersebut, dibuat otomatis oleh
 * database/migrate.php saat pre-deploy.
 *
 * Free plan: service tidur saat idle dan tidak ada cron, sehingga pengambilan data tiap 5 jam
 * dijalankan oleh GitHub Actions (.github/workflows/fetch-data.yml) yang memanggil /cron.php.
 *
 * Diterapkan oleh GitHub Actions (`railway config apply`) sebelum deploy, atau manual:
 *   npm ci && npx railway config plan && npx railway config apply
 */
import { defineRailway, preserve, project, service } from "railway/iac";

/**
 * Named partial: file ini hanya memiliki resource yang dideklarasikannya. Resource lain di project
 * (kuantum-api, Postgres) dikelola repo/dashboard lain dan TIDAK boleh ikut dihapus saat apply.
 */
export const partial = "physics-monitoring";

export const SERVICE_NAME = "physics-monitoring";

export default defineRailway(() => {
  const web = service(SERVICE_NAME, {
    build: { builder: "DOCKERFILE", dockerfilePath: "Dockerfile" },
    deploy: {
      // Membuat database aplikasi bila belum ada, memastikan schema, dan seeder saat masih kosong.
      preDeployCommand: ["php database/migrate.php"],
      preDeployTimeoutSeconds: 300,
      healthcheckPath: "/health.php",
      healthcheckTimeout: 120,
      restartPolicyType: "ON_FAILURE",
      restartPolicyMaxRetries: 5,
      // Wajib di Free plan ("Free plan deployments must be serverless"): service tidur saat idle
      // dan bangun lagi pada request berikutnya (mis. panggilan /cron.php dari GitHub Actions).
      sleepApplication: true,
    },
    env: {
      // Server Postgres bersama (referensi ke service "Postgres" yang sudah ada).
      PGHOST: "${{Postgres.PGHOST}}",
      PGPORT: "${{Postgres.PGPORT}}",
      PGUSER: "${{Postgres.PGUSER}}",
      PGPASSWORD: "${{Postgres.PGPASSWORD}}",
      // Database bawaan server, dipakai migrate.php hanya untuk membuat DB_NAME.
      PGDATABASE: "${{Postgres.PGDATABASE}}",
      // Database milik aplikasi ini, terpisah dari database kuantum-api.
      DB_NAME: "physics_monitoring",
      DB_CREATE_DATABASE: "true",
      // Website demo: form login otomatis terisi akun admin demo.
      DEMO_MODE: "true",
      DEMO_USERNAME: "admin",
      DEMO_PASSWORD: "admin123",
      SEED_DEMO: "auto",
      // Pengambilan data Open-Meteo untuk Universitas Sriwijaya Indralaya (dipicu lewat /cron.php).
      WORKER_INTERVAL_HOURS: "5",
      WORKER_LATITUDE: "-3.2180",
      WORKER_LONGITUDE: "104.6505",
      WORKER_LOCATION_NAME: "Universitas Sriwijaya Indralaya",
      // Token rahasia /cron.php: di-set sekali oleh scripts/railway-bootstrap.sh, tidak dikelola di sini.
      CRON_TOKEN: preserve(),
    },
  });

  return project("Ryan's Portofolio", {
    id: "574ffdf4-0d9c-443b-a4d0-ca0a39d21434",
    resources: [web],
  });
});
