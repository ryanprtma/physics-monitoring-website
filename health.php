<?php
// Health check untuk platform hosting & verifikasi pasca-deploy di CI.
// 200 bila database terjangkau; menampilkan versi commit (file VERSION ditulis oleh CI saat deploy)
// dan waktu pembacaan terbaru per modul (untuk memantau worker).
header('Content-Type: application/json');
header('Cache-Control: no-store');

require_once __DIR__ . '/config/env.php';

$versionFile = __DIR__ . '/VERSION';
$result = [
    'status'  => 'ok',
    'version' => is_file($versionFile) ? trim((string) file_get_contents($versionFile)) : 'dev',
];

try {
    $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s',
        env('DB_HOST', 'db'), (int) env('DB_PORT', 5432), env('DB_NAME', 'fisika'));
    $pdo = new PDO($dsn, env('DB_USER', 'monitoring'), env('DB_PASS', 'monitoring'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
    $result['database'] = 'ok';
    foreach (['suhu' => 'tbl_suhu', 'kelembaban' => 'tbl_kelembaban', 'air' => 'tbl_air'] as $modul => $table) {
        $result['latest_reading'][$modul] = $pdo->query("SELECT max(tanggal + waktu) FROM $table")->fetchColumn() ?: null;
    }
} catch (Throwable $e) {
    http_response_code(503);
    $result['status'] = 'error';
    $result['database'] = 'unreachable';
}

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
