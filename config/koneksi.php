<?php
// Konfigurasi database dibaca dari environment variable / config/env.local.php.
// Nilai default di bawah dipakai untuk environment Docker lokal (docker-compose.yml).
// Jangan menuliskan kredensial production di file ini.
require_once __DIR__ . '/env.php';
$server   = env('DB_HOST', 'db');
$user     = env('DB_USER', 'monitoring');
$pass     = env('DB_PASS', 'monitoring');
$database = env('DB_NAME', 'fisika');
$port     = (int) env('DB_PORT', 3306);

mysqli_report(MYSQLI_REPORT_OFF);
$koneksi = mysqli_connect($server, $user, $pass, $database, $port)
    or die('Koneksi database gagal: ' . mysqli_connect_error());
mysqli_set_charset($koneksi, 'utf8mb4');
 ?>
