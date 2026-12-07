<?php
/** Kontrak service pengambil data untuk satu modul monitoring. */
interface ModuleService
{
    /** Nama modul untuk CLI/log, mis. "suhu". */
    public function name(): string;

    /** Tabel dan kolom nilai tujuan penyimpanan. */
    public function table(): string;
    public function column(): string;

    /**
     * Ubah respons cuaca menjadi satu pembacaan.
     * @return array{tanggal: string, waktu: string, nilai: float}
     */
    public function extract(array $weather): array;
}
