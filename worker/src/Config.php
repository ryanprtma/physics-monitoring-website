<?php
require_once __DIR__ . '/../../config/env.php';

/** Konfigurasi worker: lokasi Universitas Sriwijaya Indralaya + jadwal. */
final class Config
{
    public static function latitude(): float  { return (float) env('WORKER_LATITUDE', '-3.2180'); }
    public static function longitude(): float { return (float) env('WORKER_LONGITUDE', '104.6505'); }
    public static function locationName(): string { return env('WORKER_LOCATION_NAME', 'Universitas Sriwijaya Indralaya'); }
    public static function timezone(): string { return env('WORKER_TIMEZONE', 'Asia/Jakarta'); }
    public static function intervalHours(): float { return max(0.01, (float) env('WORKER_INTERVAL_HOURS', '5')); }
    public static function apiUrl(): string { return env('OPEN_METEO_URL', 'https://api.open-meteo.com/v1/forecast'); }
    /** Path file JSON untuk test/offline; bila di-set, API tidak dipanggil. */
    public static function fixture(): ?string { $f = env('OPEN_METEO_FIXTURE', ''); return $f !== '' ? $f : null; }
}
