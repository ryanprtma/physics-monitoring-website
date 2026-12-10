<?php
/**
 * Migrasi database (PostgreSQL). Dipakai sebagai pre-deploy command di hosting dan di CI:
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

$host   = env('DB_HOST', 'db');
$port   = (int) env('DB_PORT', 5432);
$dbName = env('DB_NAME', 'fisika');
$user   = env('DB_USER', 'monitoring');
$pass   = env('DB_PASS', 'monitoring');

/** Koneksi dengan retry (database di Free plan hosting bisa sedang tidur). */
function connect(string $host, int $port, string $name, string $user, string $pass): PDO
{
    $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s', $host, $port, $name);
    for ($i = 1; $i <= 10; $i++) {
        try {
            return new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (PDOException $e) {
            out("menunggu database $name ($i/10): " . $e->getMessage());
            sleep(3);
        }
    }
    out("gagal konek database $name");
    exit(1);
}

// Server Postgres bersama: buat database milik aplikasi bila belum ada.
// Koneksi awal memakai database bawaan server (PGDATABASE, database default dari penyedia).
if (filter_var(env('DB_CREATE_DATABASE', 'false'), FILTER_VALIDATE_BOOLEAN)) {
    $maintenance = getenv('PGDATABASE') ?: 'postgres';
    if ($maintenance !== $dbName) {
        if (!preg_match('/^[a-z_][a-z0-9_]{0,62}$/', $dbName)) {
            out("DB_NAME tidak valid: $dbName");
            exit(1);
        }
        $admin  = connect($host, $port, $maintenance, $user, $pass);
        $exists = $admin->prepare('SELECT 1 FROM pg_database WHERE datname = ?');
        $exists->execute([$dbName]);
        if ($exists->fetchColumn()) {
            out("database $dbName sudah ada");
        } else {
            $admin->exec("CREATE DATABASE \"$dbName\"");
            out("database $dbName dibuat");
        }
        $admin = null;
    }
}

$db = connect($host, $port, $dbName, $user, $pass);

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
