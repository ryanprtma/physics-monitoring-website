<?php
/**
 * Scheduler long-running: menjalankan pengambilan data saat start, lalu setiap
 * WORKER_INTERVAL_HOURS jam (default 5). Dipakai oleh service "worker" di docker-compose.
 */
require __DIR__ . '/bootstrap.php';

$running = true;
if (function_exists('pcntl_async_signals')) {
    pcntl_async_signals(true);
    $stop = function (int $sig) use (&$running): void {
        Logger::info("Sinyal $sig diterima, scheduler berhenti.");
        $running = false;
    };
    pcntl_signal(SIGTERM, $stop);
    pcntl_signal(SIGINT, $stop);
    // Image php:*-apache memakai STOPSIGNAL SIGWINCH (graceful stop Apache); `docker stop` mengirim ini.
    pcntl_signal(SIGWINCH, $stop);
}

$interval = (int) round(Config::intervalHours() * 3600);
Logger::info(sprintf('Scheduler aktif: setiap %s jam untuk %s', Config::intervalHours(), Config::locationName()));

while ($running) {
    $started = time();
    $failed  = run_fetch();
    $next    = $started + $interval;
    Logger::info(($failed ? "Selesai dengan $failed modul gagal. " : 'Selesai. ') . 'Jadwal berikutnya: ' . date('Y-m-d H:i:s', $next));
    while ($running && time() < $next) {
        sleep(min(30, max(1, $next - time())));
    }
}
