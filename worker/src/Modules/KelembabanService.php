<?php
/** Modul Kelembaban: kelembaban relatif udara 2 m (%). */
final class KelembabanService implements ModuleService
{
    use CurrentReading;

    public function name(): string   { return 'kelembaban'; }
    public function table(): string  { return 'tbl_kelembaban'; }
    public function column(): string { return 'kelembaban'; }

    public function extract(array $weather): array
    {
        return $this->timestamp($weather) + ['nilai' => round($this->currentValue($weather, 'relative_humidity_2m'), 2)];
    }
}
