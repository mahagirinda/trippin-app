<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WeatherService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('tripin.weather_base_url', 'https://api.open-meteo.com/v1/forecast');
    }

    /**
     * Dapatkan cuaca saat ini berdasarkan latitude & longitude.
     * Hasil di-cache selama 30 menit.
     *
     * @return array{
     *   available: bool,
     *   temperature: ?float,
     *   humidity: ?int,
     *   wind_speed: ?float,
     *   weather_code: ?int,
     *   description: string,
     *   icon: string,
     *   message?: string
     * }
     */
    public function getCurrentWeather(float $latitude, float $longitude): array
    {
        $cacheKey = sprintf('weather_%s_%s', round($latitude, 4), round($longitude, 4));

        return Cache::remember($cacheKey, 1800, function () use ($latitude, $longitude) {
            try {
                $response = Http::timeout(4)->get($this->baseUrl, [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current' => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m',
                    'timezone' => 'auto',
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $current = $data['current'] ?? null;

                    if ($current) {
                        $code = (int) ($current['weather_code'] ?? 0);
                        $meta = $this->interpretWeatherCode($code);

                        return [
                            'available' => true,
                            'temperature' => (float) ($current['temperature_2m'] ?? 0),
                            'humidity' => isset($current['relative_humidity_2m']) ? (int) $current['relative_humidity_2m'] : null,
                            'wind_speed' => isset($current['wind_speed_10m']) ? (float) $current['wind_speed_10m'] : null,
                            'weather_code' => $code,
                            'description' => $meta['description'],
                            'icon' => $meta['icon'],
                        ];
                    }
                }

                Log::warning('Open-Meteo returned non-successful response', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            } catch (Throwable $e) {
                Log::warning('Failed fetching Open-Meteo weather data: ' . $e->getMessage());
            }

            return [
                'available' => false,
                'temperature' => null,
                'humidity' => null,
                'wind_speed' => null,
                'weather_code' => null,
                'description' => 'Cuaca tidak tersedia',
                'icon' => '☁️',
                'message' => 'Layanan cuaca sementara tidak dapat dihubungi.',
            ];
        });
    }

    /**
     * Konversi kode WMO weather code ke deskripsi & icon ramah pengguna.
     */
    public function interpretWeatherCode(int $code): array
    {
        return match (true) {
            $code === 0 => ['description' => 'Cerah Berawan', 'icon' => '☀️'],
            in_array($code, [1, 2, 3]) => ['description' => 'Sebagian Berawan', 'icon' => '⛅'],
            in_array($code, [45, 48]) => ['description' => 'Berkabut', 'icon' => '🌫️'],
            in_array($code, [51, 53, 55]) => ['description' => 'Gerimis', 'icon' => '🌦️'],
            in_array($code, [61, 63, 65]) => ['description' => 'Hujan', 'icon' => '🌧️'],
            in_array($code, [80, 81, 82]) => ['description' => 'Hujan Lebat', 'icon' => '⛈️'],
            in_array($code, [95, 96, 99]) => ['description' => 'Badai Petir', 'icon' => '⚡'],
            default => ['description' => 'Cerah', 'icon' => '🌤️'],
        };
    }
}
