<?php
// Koneksi PostgreSQL via PDO. Konfigurasi dibaca dari environment variable / config/env.local.php
// (lihat config/env.php). Nilai default dipakai untuk environment Docker lokal (docker-compose.yml).
// Jangan menuliskan kredensial production di file ini.
require_once __DIR__ . '/env.php';

if (!function_exists('db')) {
    function db(): PDO
    {
        static $pdo = null;
        if ($pdo === null) {
            $dsn = sprintf(
                'pgsql:host=%s;port=%d;dbname=%s',
                env('DB_HOST', 'db'),
                (int) env('DB_PORT', 5432),
                env('DB_NAME', 'fisika')
            );
            try {
                $pdo = new PDO($dsn, env('DB_USER', 'monitoring'), env('DB_PASS', 'monitoring'), [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
                $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
            } catch (PDOException $e) {
                http_response_code(500);
                die('Koneksi database gagal.');
            }
        }
        return $pdo;
    }

    /** Jalankan query ber-parameter (prepared statement). */
    function db_query(string $sql, array $params = []): PDOStatement
    {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** @return array<int, array<string, mixed>> semua baris */
    function db_all(string $sql, array $params = []): array
    {
        return db_query($sql, $params)->fetchAll();
    }

    /** @return array<string, mixed> baris pertama, atau [] bila kosong */
    function db_row(string $sql, array $params = []): array
    {
        return db_query($sql, $params)->fetch() ?: [];
    }

    /** @return mixed kolom pertama baris pertama */
    function db_value(string $sql, array $params = [])
    {
        return db_query($sql, $params)->fetchColumn();
    }

    /** @return int jumlah baris yang terpengaruh */
    function db_exec(string $sql, array $params = []): int
    {
        return db_query($sql, $params)->rowCount();
    }
}

$koneksi = db();
 ?>
