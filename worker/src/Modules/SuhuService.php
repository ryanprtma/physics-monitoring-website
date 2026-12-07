<?php
/** Modul Suhu: temperatur udara 2 m (°C). */
final class SuhuService implements ModuleService
{
    use CurrentReading;

    public function name(): string   { return 'suhu'; }
    public function table(): string  { return 'tbl_suhu'; }
    public function column(): string { return 'suhu'; }

    public function extract(array $weather): array
    {
        return $this->timestamp($weather) + ['nilai' => round($this->currentValue($weather, 'temperature_2m'), 2)];
    }
}
