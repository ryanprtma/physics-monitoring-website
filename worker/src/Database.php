<?php
require_once __DIR__ . '/../../config/env.php';

final class Database
{
    private mysqli $db;

    public function __construct()
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->db = new mysqli(
            env('DB_HOST', 'db'),
            env('DB_USER', 'monitoring'),
            env('DB_PASS', 'monitoring'),
            env('DB_NAME', 'fisika'),
            (int) env('DB_PORT', 3306)
        );
        $this->db->set_charset('utf8mb4');
    }

    /**
     * Simpan satu pembacaan. Idempotent: pembacaan dengan tanggal + waktu yang sama tidak diduplikasi.
     * @return bool true bila baris baru disimpan
     */
    public function insertReading(string $table, string $column, string $tanggal, string $waktu, float $value): bool
    {
        // $table dan $column berasal dari kelas modul (konstanta), bukan input pengguna.
        $check = $this->db->prepare("SELECT 1 FROM `$table` WHERE tanggal = ? AND waktu = ? LIMIT 1");
        $check->bind_param('ss', $tanggal, $waktu);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            return false;
        }
        $stmt = $this->db->prepare("INSERT INTO `$table` (tanggal, waktu, `$column`) VALUES (?, ?, ?)");
        $stmt->bind_param('ssd', $tanggal, $waktu, $value);
        $stmt->execute();
        return true;
    }
}
