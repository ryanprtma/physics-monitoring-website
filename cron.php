<?php
/**
 * Pemicu pengambilan data per modul (suhu, kelembaban, air) lewat HTTP.
 *
 * Dipakai di Free plan hosting, yang tidak punya cron dan menidurkan service saat idle:
 * GitHub Actions (.github/workflows/fetch-data.yml) memanggil endpoint ini setiap 5 jam,
 * sekaligus membangunkan service web.
 *
 *   curl -X POST -H "Authorization: Bearer $CRON_TOKEN" https://<domain>/cron.php
 *
 * Nonaktif (503) bila CRON_TOKEN belum di-set. Di Docker lokal, service `worker` yang menjadwalkan.
 */
header('Content-Type: application/json');
header('Cache-Control: no-store');

require __DIR__ . '/worker/bootstrap.php';

$token = (string) env('CRON_TOKEN', '');
if ($token === '') {
    http_response_code(503);
    exit(json_encode(['status' => 'disabled', 'message' => 'CRON_TOKEN belum di-set']) . "\n");
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit(json_encode(['status' => 'error', 'message' => 'Gunakan POST']) . "\n");
}
// mod_php tidak selalu mengisi $_SERVER['HTTP_AUTHORIZATION'] untuk skema Bearer.
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
if ($auth === '' && function_exists('getallheaders')) {
    $auth = array_change_key_case(getallheaders(), CASE_LOWER)['authorization'] ?? '';
}
if (!hash_equals('Bearer ' . $token, $auth)) {
    http_response_code(401);
    exit(json_encode(['status' => 'unauthorized']) . "\n");
}

ignore_user_abort(true);
set_time_limit(120);

$modules = array_values(array_filter(array_map('trim', explode(',', (string) ($_GET['module'] ?? '')))));
$failed  = run_fetch($modules);

http_response_code($failed === 0 ? 200 : 502);
echo json_encode(['status' => $failed === 0 ? 'ok' : 'error', 'failed_modules' => $failed]), "\n";
