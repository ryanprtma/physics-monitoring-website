<?php
require_once __DIR__ . '/../../config/env.php';

final class Database
{
    private PDO $db;

    public function __construct()
    {
        $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s',
            env('DB_HOST', 'db'), (int) env('DB_PORT', 5432), env('DB_NAME', 'fisika'));
        $this->db = new PDO($dsn, env('DB_USER', 'monitoring'), env('DB_PASS', 'monitoring'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $this->db->exec("SET TIME ZONE 'Asia/Jakarta'");
    }

    /**
     * Simpan satu pembacaan. Idempotent: pembacaan dengan tanggal + waktu yang sama tidak diduplikasi
     * (unique index uq_*_waktu + ON CONFLICT DO NOTHING).
     * @return bool true bila baris baru disimpan
     */
    public function insertReading(string $table, string $column, string $tanggal, string $waktu, float $value): bool
    {
        // $table dan $column berasal dari kelas modul (konstanta), bukan input pengguna.
        $stmt = $this->db->prepare(
            "INSERT INTO \"$table\" (tanggal, waktu, \"$column\") VALUES (?, ?, ?)
             ON CONFLICT (tanggal, waktu) DO NOTHING"
        );
        $stmt->execute([$tanggal, $waktu, $value]);
        return $stmt->rowCount() === 1;
    }
}
