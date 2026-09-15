<?php

namespace App\Services;

use Illuminate\Support\Carbon;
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
                Log::warning('Failed fetching Open-Meteo weather data: '.$e->getMessage());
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
     * Dapatkan cuaca pada tanggal tertentu (forecast) atau cuaca terkini jika di luar rentang.
     * Hasil di-cache selama 1 jam.
     *
     * @return array{
     *   available: bool,
     *   temperature: ?float,
     *   temp_min?: ?float,
     *   temp_max?: ?float,
     *   humidity: ?int,
     *   wind_speed: ?float,
     *   precipitation_probability?: ?int,
     *   weather_code: ?int,
     *   description: string,
     *   icon: string,
     *   is_forecast: bool,
     *   fallback_current?: bool,
     *   date?: ?string,
     *   message?: string
     * }
     */
    public function getWeatherForDate(float $latitude, float $longitude, ?string $date = null): array
    {
        if (! $date) {
            $current = $this->getCurrentWeather($latitude, $longitude);
            $current['is_forecast'] = false;
            $current['fallback_current'] = true;
            $current['date'] = null;

            return $current;
        }

        try {
            $targetDate = Carbon::parse($date)->startOfDay();
            $today = Carbon::today();
            $maxForecastDate = Carbon::today()->addDays(15);

            // Open-Meteo forecast mendukung dari hari ini hingga ~16 hari ke depan
            if ($targetDate->lt($today) || $targetDate->gt($maxForecastDate)) {
                $current = $this->getCurrentWeather($latitude, $longitude);
                $current['is_forecast'] = false;
                $current['fallback_current'] = true;
                $current['date'] = $targetDate->format('Y-m-d');

                return $current;
            }

            $dateString = $targetDate->format('Y-m-d');
            $cacheKey = sprintf('weather_daily_%s_%s_%s', round($latitude, 4), round($longitude, 4), $dateString);

            return Cache::remember($cacheKey, 3600, function () use ($latitude, $longitude, $dateString) {
                try {
                    $response = Http::timeout(4)->get($this->baseUrl, [
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max,wind_speed_10m_max',
                        'timezone' => 'auto',
                        'start_date' => $dateString,
                        'end_date' => $dateString,
                    ]);

                    if ($response->successful()) {
                        $data = $response->json();
                        $daily = $data['daily'] ?? null;

                        if ($daily && isset($daily['weather_code'][0])) {
                            $code = (int) $daily['weather_code'][0];
                            $meta = $this->interpretWeatherCode($code);
                            $tempMax = isset($daily['temperature_2m_max'][0]) ? (float) $daily['temperature_2m_max'][0] : null;
                            $tempMin = isset($daily['temperature_2m_min'][0]) ? (float) $daily['temperature_2m_min'][0] : null;
                            $avgTemp = ($tempMax !== null && $tempMin !== null) ? round(($tempMax + $tempMin) / 2, 1) : $tempMax;

                            return [
                                'available' => true,
                                'temperature' => $avgTemp,
                                'temp_min' => $tempMin,
                                'temp_max' => $tempMax,
                                'humidity' => null,
                                'wind_speed' => isset($daily['wind_speed_10m_max'][0]) ? (float) $daily['wind_speed_10m_max'][0] : null,
                                'precipitation_probability' => isset($daily['precipitation_probability_max'][0]) ? (int) $daily['precipitation_probability_max'][0] : null,
                                'weather_code' => $code,
                                'description' => $meta['description'],
                                'icon' => $meta['icon'],
                                'is_forecast' => true,
                                'fallback_current' => false,
                                'date' => $dateString,
                            ];
                        }
                    }

                    Log::warning('Open-Meteo daily forecast returned non-successful response', [
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                } catch (Throwable $e) {
                    Log::warning('Failed fetching Open-Meteo daily weather data: '.$e->getMessage());
                }

                // Fallback ke cuaca saat ini jika forecast gagal
                $current = $this->getCurrentWeather($latitude, $longitude);
                $current['is_forecast'] = false;
                $current['fallback_current'] = true;
                $current['date'] = $dateString;

                return $current;
            });
        } catch (Throwable $e) {
            Log::warning('Invalid date or error in getWeatherForDate: '.$e->getMessage());

            $current = $this->getCurrentWeather($latitude, $longitude);
            $current['is_forecast'] = false;
            $current['fallback_current'] = true;
            $current['date'] = $date;

            return $current;
        }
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
