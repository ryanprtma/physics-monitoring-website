<?php
// Mode demo: form login otomatis terisi akun admin demo.
// Aktifkan dengan DEMO_MODE=true. WAJIB false di production.
require_once __DIR__ . '/env.php';
$demo_mode     = filter_var(env('DEMO_MODE', 'false'), FILTER_VALIDATE_BOOLEAN);
$demo_username = env('DEMO_USERNAME', 'admin');
$demo_password = env('DEMO_PASSWORD', 'admin123');
?>
