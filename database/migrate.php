<?php
/**
 * Migrasi database (PostgreSQL). Dipakai sebagai pre-deploy command di Railway dan di CI:
 *  - selalu menjalankan 01_schema.sql (CREATE ... IF NOT EXISTS, aman diulang)
 *  - menjalankan 02_seed.sql hanya bila database masih kosong (SEED_DEMO=auto, default),
 *    selalu bila SEED_DEMO=force, tidak pernah bila SEED_DEMO=off
 *
 *   php database/migrate.php
 */
require_once __DIR__ . '/../config/env.php';

function out(string $m): void
{
    echo '[migrate] ' . $m . PHP_EOL;
}

$dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s',
    env('DB_HOST', 'db'), (int) env('DB_PORT', 5432), env('DB_NAME', 'fisika'));

$db = null;
for ($i = 1; $i <= 10; $i++) {
    try {
        $db = new PDO($dsn, env('DB_USER', 'monitoring'), env('DB_PASS', 'monitoring'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        break;
    } catch (PDOException $e) {
        out("menunggu database ($i/10): " . $e->getMessage());
        sleep(3);
    }
}
if ($db === null) {
    out('gagal konek database');
    exit(1);
}

try {
    // exec() tanpa parameter menjalankan banyak statement sekaligus (PQexec).
    $db->exec(file_get_contents(__DIR__ . '/01_schema.sql'));
    out('schema OK');

    $users = (int) $db->query('SELECT COUNT(*) FROM tbl_user')->fetchColumn();
    $mode  = strtolower((string) env('SEED_DEMO', 'auto'));
    if ($mode === 'force' || ($mode === 'auto' && $users === 0)) {
        $db->exec(file_get_contents(__DIR__ . '/02_seed.sql'));
        out('seeder dijalankan');
    } else {
        out("seeder dilewati (SEED_DEMO=$mode, tbl_user berisi $users akun)");
    }
} catch (Throwable $e) {
    out('ERROR ' . $e->getMessage());
    exit(1);
}
