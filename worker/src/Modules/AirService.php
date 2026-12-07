<?php
/**
 * Modul Ketinggian Air: curah hujan terakumulasi selama periode jadwal (default 5 jam terakhir),
 * dikonversi dari mm ke cm. Tidak ada API publik untuk ketinggian muka air di Unsri,
 * sehingga ketinggian air hujan dipakai sebagai sumber data.
 */
final class AirService implements ModuleService
{
    use CurrentReading;

    public function __construct(private int $hours) {}

    public function name(): string   { return 'air'; }
    public function table(): string  { return 'tbl_air'; }
    public function column(): string { return 'air'; }

    public function extract(array $weather): array
    {
        $values = array_slice($weather['hourly']['precipitation'] ?? [], -$this->hours);
        if (count($values) === 0) {
            throw new RuntimeException('Data curah hujan per jam tidak tersedia');
        }
        $mm = array_sum(array_map('floatval', array_filter($values, 'is_numeric')));
        return $this->timestamp($weather) + ['nilai' => round($mm / 10, 2)];
    }
}
