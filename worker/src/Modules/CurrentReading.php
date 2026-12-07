<?php
/** Helper: ambil tanggal & waktu dari blok "current" Open-Meteo (zona waktu lokal). */
trait CurrentReading
{
    private function timestamp(array $weather): array
    {
        $dt = new DateTimeImmutable($weather['current']['time']);
        return ['tanggal' => $dt->format('Y-m-d'), 'waktu' => $dt->format('H:i:s')];
    }

    private function currentValue(array $weather, string $key): float
    {
        $v = $weather['current'][$key] ?? null;
        if (!is_numeric($v)) {
            throw new RuntimeException("Nilai '$key' tidak tersedia pada respons");
        }
        return (float) $v;
    }
}
