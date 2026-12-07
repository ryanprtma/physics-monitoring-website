<?php
/**
 * Migrasi untuk environment tanpa docker-entrypoint-initdb.d (mis. Railway, pre-deploy command):
 *  - selalu menjalankan 01_schema.sql (CREATE TABLE IF NOT EXISTS, aman diulang)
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

function run_sql_file(mysqli $db, string $file): void
{
    if (!$db->multi_query(file_get_contents($file))) {
        throw new RuntimeException(basename($file) . ': ' . $db->error);
    }
    do {
        if ($result = $db->store_result()) {
            $result->free();
        }
        if ($db->errno) {
            throw new RuntimeException(basename($file) . ': ' . $db->error);
        }
    } while ($db->more_results() && $db->next_result());
    if ($db->errno) {
        throw new RuntimeException(basename($file) . ': ' . $db->error);
    }
}

mysqli_report(MYSQLI_REPORT_OFF);
$db = null;
for ($i = 1; $i <= 10; $i++) {
    $db = @new mysqli(
        env('DB_HOST', 'db'),
        env('DB_USER', 'monitoring'),
        env('DB_PASS', 'monitoring'),
        env('DB_NAME', 'fisika'),
        (int) env('DB_PORT', 3306)
    );
    if (!$db->connect_errno) {
        break;
    }
    out("menunggu database ($i/10): " . $db->connect_error);
    sleep(3);
}
if ($db->connect_errno) {
    out('gagal konek database');
    exit(1);
}
$db->set_charset('utf8mb4');

try {
    run_sql_file($db, __DIR__ . '/01_schema.sql');
    out('schema OK');

    $users = (int) $db->query('SELECT COUNT(*) FROM tbl_user')->fetch_row()[0];
    $mode  = strtolower((string) env('SEED_DEMO', 'auto'));
    if ($mode === 'force' || ($mode === 'auto' && $users === 0)) {
        run_sql_file($db, __DIR__ . '/02_seed.sql');
        out('seeder dijalankan');
    } else {
        out("seeder dilewati (SEED_DEMO=$mode, tbl_user berisi $users akun)");
    }
} catch (Throwable $e) {
    out('ERROR ' . $e->getMessage());
    exit(1);
}
