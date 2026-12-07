<?php
/**
 * Mengambil data cuaca Open-Meteo (gratis, tanpa API key) untuk satu titik koordinat.
 * Satu request dipakai bersama oleh semua modul agar hemat kuota.
 */
final class OpenMeteoClient
{
    /** @return array{current: array, hourly: array} */
    public function fetch(int $precipitationHours): array
    {
        $fixture = Config::fixture();
        if ($fixture !== null) {
            $body = @file_get_contents($fixture);
            if ($body === false) {
                throw new RuntimeException("Fixture tidak ditemukan: $fixture");
            }
            return $this->decode($body);
        }

        $query = http_build_query([
            'latitude'       => Config::latitude(),
            'longitude'      => Config::longitude(),
            'current'        => 'temperature_2m,relative_humidity_2m',
            'hourly'         => 'precipitation',
            'past_hours'     => $precipitationHours,
            'forecast_hours' => 0,
            'timezone'       => Config::timezone(),
        ]);
        $url = Config::apiUrl() . '?' . $query;

        $lastError = '';
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $ctx = stream_context_create(['http' => [
                'timeout'       => 15,
                'ignore_errors' => true,
                'header'        => "User-Agent: physics-monitoring-worker/1.0\r\n",
            ]]);
            $body   = @file_get_contents($url, false, $ctx);
            $status = $this->statusCode($http_response_header ?? []);
            if ($body !== false && $status === 200) {
                return $this->decode($body);
            }
            $lastError = $body === false ? 'request gagal' : "HTTP $status: " . substr($body, 0, 200);
            Logger::error("Open-Meteo percobaan $attempt/3 gagal ($lastError)");
            if ($attempt < 3) {
                sleep(5 * $attempt);
            }
        }
        throw new RuntimeException("Open-Meteo tidak bisa diakses: $lastError");
    }

    private function decode(string $body): array
    {
        $data = json_decode($body, true);
        if (!is_array($data) || !isset($data['current']['time'], $data['hourly']['time'])) {
            throw new RuntimeException('Respons Open-Meteo tidak valid');
        }
        return ['current' => $data['current'], 'hourly' => $data['hourly']];
    }

    private function statusCode(array $headers): int
    {
        foreach (array_reverse($headers) as $h) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) {
                return (int) $m[1];
            }
        }
        return 0;
    }
}
