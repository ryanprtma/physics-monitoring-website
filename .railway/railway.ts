/**
 * Infrastructure as Code untuk Railway.
 *
 * Diterapkan oleh GitHub Actions (`railway config apply`) sebelum setiap deploy, atau manual:
 *   npm ci && npx railway config plan && npx railway config apply
 *
 * Catatan: Railway tidak membaca file ini saat deploy; perubahan hanya berlaku lewat
 * `railway config apply`. Kode dideploy oleh `railway up` (lihat .github/workflows/deploy.yml).
 */
import { defineRailway, postgres, project, service } from "railway/iac";

export default defineRailway(() => {
  const db = postgres("postgres");

  // Variabel standar PostgreSQL; config/env.php membacanya sebagai fallback DB_*.
  const dbEnv = {
    PGHOST: db.env.PGHOST,
    PGPORT: db.env.PGPORT,
    PGUSER: db.env.PGUSER,
    PGPASSWORD: db.env.PGPASSWORD,
    PGDATABASE: db.env.PGDATABASE,
  };

  const dockerBuild = { builder: "DOCKERFILE", dockerfilePath: "Dockerfile" } as const;

  const web = service("web", {
    build: dockerBuild,
    deploy: {
      // Schema selalu dipastikan; seeder hanya saat database masih kosong (SEED_DEMO=auto).
      preDeployCommand: ["php database/migrate.php"],
      preDeployTimeoutSeconds: 300,
      healthcheckPath: "/health.php",
      healthcheckTimeout: 120,
      restartPolicyType: "ON_FAILURE",
      restartPolicyMaxRetries: 5,
    },
    env: {
      ...dbEnv,
      // Website demo: form login otomatis terisi akun admin demo.
      DEMO_MODE: "true",
      DEMO_USERNAME: "admin",
      DEMO_PASSWORD: "admin123",
      SEED_DEMO: "auto",
    },
  });

  const worker = service("worker", {
    build: dockerBuild,
    deploy: {
      // Scheduler pengambil data Open-Meteo untuk Universitas Sriwijaya Indralaya.
      startCommand: "php worker/scheduler.php",
      restartPolicyType: "ALWAYS",
      // Railway mengirim SIGTERM ke deployment lama; beri waktu berhenti dengan rapi.
      drainingSeconds: 15,
    },
    env: {
      ...dbEnv,
      WORKER_INTERVAL_HOURS: "5",
      WORKER_LATITUDE: "-3.2180",
      WORKER_LONGITUDE: "104.6505",
      WORKER_LOCATION_NAME: "Universitas Sriwijaya Indralaya",
    },
  });

  return project("physics-monitoring", { resources: [db, web, worker] });
});
