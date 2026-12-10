<?php
// Helper konfigurasi: environment variable -> config/env.local.php -> default.
// config/env.local.php (tidak di-commit) dipakai di shared hosting yang tidak mendukung env var.
// Format: <?php return ['DB_HOST' => '...', 'DB_PASS' => '...', 'DEMO_MODE' => 'false'];
if (!function_exists('env')) {
    function env($key, $default = null)
    {
        static $local = null;
        if ($local === null) {
            $file  = __DIR__ . '/env.local.php';
            $local = is_file($file) ? (array) require $file : [];
        }
        // Alias variabel standar PostgreSQL (dipakai juga oleh layanan Postgres di hosting),
        // agar DB_* tidak wajib di-set manual.
        $aliases = [
            'DB_HOST' => 'PGHOST', 'DB_PORT' => 'PGPORT', 'DB_USER' => 'PGUSER',
            'DB_PASS' => 'PGPASSWORD', 'DB_NAME' => 'PGDATABASE',
        ];
        foreach (array_filter([$key, $aliases[$key] ?? null]) as $name) {
            $value = getenv($name);
            if ($value !== false && $value !== '') {
                return $value;
            }
        }
        return array_key_exists($key, $local) ? $local[$key] : $default;
    }
}
