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
     * Dapatkan prakiraan cuaca multi-hari (3–7 hari atau disesuaikan rentang tanggal itinerary)
     * dalam satu kali request ke Open-Meteo. Hanya respons berhasil yang di-cache selama 1 jam.
     *
     * @return array{
     *   available: bool,
     *   is_forecast: bool,
     *   start_date: ?string,
     *   end_date: ?string,
     *   days_count: int,
     *   location_label?: ?string,
     *   days: array<int, array{
     *     date: string,
     *     day_label: string,
     *     date_label: string,
     *     temperature: ?float,
     *     temp_min: ?float,
     *     temp_max: ?float,
     *     wind_speed: ?float,
     *     precipitation_probability: ?int,
     *     weather_code: int,
     *     description: string,
     *     icon: string
     *   }>,
     *   fallback_reason?: ?string,
     *   message?: ?string
     * }
     */
    public function getMultiDayForecast(
        float $latitude,
        float $longitude,
        ?int $days = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): array {
        $resolvedDays = $days ?? (int) config('tripin.forecast_days', 7);
        $resolvedDays = max(1, min(16, $resolvedDays));

        $today = Carbon::today();
        $maxForecastDate = $today->copy()->addDays(15);

        try {
            $rangeStart = $startDate ? Carbon::parse($startDate)->startOfDay() : $today->copy();
            $rangeEnd = $endDate
                ? Carbon::parse($endDate)->startOfDay()
                : $rangeStart->copy()->addDays($resolvedDays - 1);

            if ($rangeEnd->lt($rangeStart)) {
                $rangeEnd = $rangeStart->copy()->addDays($resolvedDays - 1);
            }

            // Jika seluruh rentang berada di luar jangkauan forecast Open-Meteo (hari ini s.d. +15 hari)
            if ($rangeEnd->lt($today) || $rangeStart->gt($maxForecastDate)) {
                return [
                    'available' => false,
                    'is_forecast' => false,
                    'start_date' => $rangeStart->format('Y-m-d'),
                    'end_date' => $rangeEnd->format('Y-m-d'),
                    'days_count' => 0,
                    'days' => [],
                    'fallback_reason' => 'out_of_range',
                    'message' => 'Rentang tanggal kunjungan berada di luar jangkauan prakiraan Open-Meteo (maksimal 16 hari ke depan).',
                ];
            }

            $effectiveStart = $rangeStart->lt($today) ? $today->copy() : $rangeStart->copy();
            $effectiveEnd = $rangeEnd->gt($maxForecastDate) ? $maxForecastDate->copy() : $rangeEnd->copy();

            // Batasi rentang efektif maksimal sesuai $resolvedDays (default 7 hari)
            $maxSpanEnd = $effectiveStart->copy()->addDays($resolvedDays - 1);
            if ($effectiveEnd->gt($maxSpanEnd)) {
                $effectiveEnd = $maxSpanEnd;
            }
        } catch (Throwable $e) {
            Log::warning('Invalid date range in getMultiDayForecast: '.$e->getMessage());

            return [
                'available' => false,
                'is_forecast' => false,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'days_count' => 0,
                'days' => [],
                'fallback_reason' => 'invalid_date',
                'message' => 'Format tanggal prakiraan cuaca tidak valid.',
            ];
        }

        $startString = $effectiveStart->format('Y-m-d');
        $endString = $effectiveEnd->format('Y-m-d');
        $cacheKey = sprintf('weather_multiday_%s_%s_%s_%s', round($latitude, 4), round($longitude, 4), $startString, $endString);

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ($cached['available'] ?? false)) {
            return $cached;
        }

        try {
            $response = Http::timeout(5)->get($this->baseUrl, [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max,wind_speed_10m_max',
                'timezone' => 'auto',
                'start_date' => $startString,
                'end_date' => $endString,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $daily = $data['daily'] ?? null;
                $times = is_array($daily['time'] ?? null) ? $daily['time'] : [];

                if (! empty($times)) {
                    $forecastDays = [];

                    foreach ($times as $index => $dateValue) {
                        $code = (int) ($daily['weather_code'][$index] ?? 0);
                        $meta = $this->interpretWeatherCode($code);
                        $tempMax = isset($daily['temperature_2m_max'][$index]) ? (float) $daily['temperature_2m_max'][$index] : null;
                        $tempMin = isset($daily['temperature_2m_min'][$index]) ? (float) $daily['temperature_2m_min'][$index] : null;
                        $avgTemp = ($tempMax !== null && $tempMin !== null) ? round(($tempMax + $tempMin) / 2, 1) : $tempMax;
                        $carbonDate = Carbon::parse($dateValue)->locale('id');

                        $forecastDays[] = [
                            'date' => $carbonDate->format('Y-m-d'),
                            'day_label' => $carbonDate->isToday() ? 'Hari ini' : $carbonDate->translatedFormat('D'),
                            'date_label' => $carbonDate->translatedFormat('d M'),
                            'temperature' => $avgTemp,
                            'temp_min' => $tempMin,
                            'temp_max' => $tempMax,
                            'wind_speed' => isset($daily['wind_speed_10m_max'][$index]) ? (float) $daily['wind_speed_10m_max'][$index] : null,
                            'precipitation_probability' => isset($daily['precipitation_probability_max'][$index]) ? (int) $daily['precipitation_probability_max'][$index] : null,
                            'weather_code' => $code,
                            'description' => $meta['description'],
                            'icon' => $meta['icon'],
                        ];
                    }

                    $result = [
                        'available' => true,
                        'is_forecast' => true,
                        'start_date' => $forecastDays[0]['date'],
                        'end_date' => $forecastDays[count($forecastDays) - 1]['date'],
                        'days_count' => count($forecastDays),
                        'days' => $forecastDays,
                        'fallback_reason' => null,
                        'message' => null,
                    ];

                    Cache::put($cacheKey, $result, 3600);

                    return $result;
                }
            }

            Log::warning('Open-Meteo multi-day forecast returned non-successful response', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Failed fetching Open-Meteo multi-day forecast: '.$e->getMessage());
        }

        // Kegagalan API tidak di-cache agar tombol "Coba Lagi" dapat langsung memuat ulang.
        return [
            'available' => false,
            'is_forecast' => false,
            'start_date' => $startString,
            'end_date' => $endString,
            'days_count' => 0,
            'days' => [],
            'fallback_reason' => 'api_error',
            'message' => 'Layanan prakiraan cuaca multi-hari sementara tidak dapat dihubungi.',
        ];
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
