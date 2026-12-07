<?php
spl_autoload_register(function (string $class): void {
    foreach ([__DIR__ . "/src/$class.php", __DIR__ . "/src/Modules/$class.php"] as $file) {
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
require_once __DIR__ . '/src/Modules/CurrentReading.php';
date_default_timezone_set(Config::timezone());

/** @return ModuleService[] */
function module_services(): array
{
    $hours = (int) ceil(Config::intervalHours());
    return [new SuhuService(), new KelembabanService(), new AirService($hours)];
}

/**
 * Jalankan satu siklus pengambilan data.
 * @param string[] $only nama modul yang dijalankan (kosong = semua)
 * @return int jumlah modul yang gagal
 */
function run_fetch(array $only = [], bool $dryRun = false): int
{
    $services = array_filter(module_services(), fn (ModuleService $s) => !$only || in_array($s->name(), $only, true));
    if (!$services) {
        Logger::error('Modul tidak dikenal: ' . implode(', ', $only) . ' (pilihan: suhu, kelembaban, air)');
        return 1;
    }

    Logger::info(sprintf('Mengambil data untuk %s (%.4f, %.4f)', Config::locationName(), Config::latitude(), Config::longitude()));
    try {
        $weather = (new OpenMeteoClient())->fetch((int) ceil(Config::intervalHours()));
    } catch (Throwable $e) {
        Logger::error($e->getMessage());
        return count($services);
    }

    $db = null;
    $failed = 0;
    foreach ($services as $service) {
        try {
            $r = $service->extract($weather);
            $label = sprintf('%-10s %s %s = %s', $service->name(), $r['tanggal'], $r['waktu'], $r['nilai']);
            if ($dryRun) {
                Logger::info("[dry-run] $label");
                continue;
            }
            $db ??= new Database();
            $saved = $db->insertReading($service->table(), $service->column(), $r['tanggal'], $r['waktu'], $r['nilai']);
            Logger::info(($saved ? 'tersimpan ' : 'sudah ada ') . $label);
        } catch (Throwable $e) {
            $failed++;
            Logger::error($service->name() . ': ' . $e->getMessage());
        }
    }
    return $failed;
}
