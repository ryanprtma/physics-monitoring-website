<?php
/**
 * Ambil data cuaca sekali untuk semua modul (atau sebagian), lalu simpan ke database.
 *
 *   php worker/run.php                    # semua modul
 *   php worker/run.php --module=suhu      # satu modul (boleh diulang / dipisah koma)
 *   php worker/run.php --dry-run          # tampilkan saja, tidak menyimpan
 *
 * Exit code 0 bila semua modul sukses. Cocok dipanggil dari cron:
 *   0 0,5,10,15,20 * * * php /path/to/worker/run.php
 */
require __DIR__ . '/bootstrap.php';

$opts   = getopt('', ['module:', 'dry-run']);
$only   = [];
foreach ((array) ($opts['module'] ?? []) as $m) {
    $only = array_merge($only, array_filter(array_map('trim', explode(',', $m))));
}
exit(run_fetch($only, isset($opts['dry-run'])) === 0 ? 0 : 1);
