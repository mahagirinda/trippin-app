<?php

namespace Tests\Unit;

use App\Services\WeatherService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherServiceTest extends TestCase
{
    public function test_get_current_weather_with_mocked_response_and_caching(): void
    {
        Cache::flush();

        Http::fake([
            '*open-meteo.com*' => Http::response([
                'current' => [
                    'temperature_2m' => 28.5,
                    'relative_humidity_2m' => 75,
                    'wind_speed_10m' => 12.3,
                    'weather_code' => 1,
                ],
            ], 200),
        ]);

        $service = new WeatherService;
        $weather = $service->getCurrentWeather(-8.7185, 115.1686);

        $this->assertTrue($weather['available']);
        $this->assertEquals(28.5, $weather['temperature']);
        $this->assertEquals(75, $weather['humidity']);
        $this->assertEquals(12.3, $weather['wind_speed']);
        $this->assertEquals('Sebagian Berawan', $weather['description']);

        // Verifikasi hasil tersimpan di cache
        $cacheKey = sprintf('weather_%s_%s', round(-8.7185, 4), round(115.1686, 4));
        $this->assertTrue(Cache::has($cacheKey));

        // Panggilan kedua harus mengambil dari cache tanpa request HTTP baru
        Http::fake([
            '*open-meteo.com*' => Http::response(null, 500),
        ]);

        $cachedWeather = $service->getCurrentWeather(-8.7185, 115.1686);
        $this->assertTrue($cachedWeather['available']);
        $this->assertEquals(28.5, $cachedWeather['temperature']);
    }

    public function test_graceful_fallback_when_weather_api_fails(): void
    {
        Cache::flush();

        Http::fake([
            '*open-meteo.com*' => Http::response('Server Error', 500),
        ]);

        $service = new WeatherService;
        $weather = $service->getCurrentWeather(0.0, 0.0);

        $this->assertFalse($weather['available']);
        $this->assertEquals('Cuaca tidak tersedia', $weather['description']);
        $this->assertNull($weather['temperature']);
        $this->assertFalse(Cache::has('weather_0_0'));
    }

    public function test_get_weather_for_date_with_mocked_forecast_response_and_caching(): void
    {
        Cache::flush();

        $targetDate = now()->addDays(2)->format('Y-m-d');

        Http::fake([
            '*open-meteo.com*' => Http::response([
                'daily' => [
                    'time' => [$targetDate],
                    'weather_code' => [51],
                    'temperature_2m_max' => [30.0],
                    'temperature_2m_min' => [24.0],
                    'precipitation_probability_max' => [35],
                    'wind_speed_10m_max' => [15.2],
                ],
            ], 200),
        ]);

        $service = new WeatherService;
        $weather = $service->getWeatherForDate(-8.7185, 115.1686, $targetDate);

        $this->assertTrue($weather['available']);
        $this->assertTrue($weather['is_forecast']);
        $this->assertFalse($weather['fallback_current']);
        $this->assertEquals(27.0, $weather['temperature']);
        $this->assertEquals(24.0, $weather['temp_min']);
        $this->assertEquals(30.0, $weather['temp_max']);
        $this->assertEquals(35, $weather['precipitation_probability']);
        $this->assertEquals(15.2, $weather['wind_speed']);
        $this->assertEquals('Gerimis', $weather['description']);
        $this->assertEquals('🌦️', $weather['icon']);
        $this->assertEquals($targetDate, $weather['date']);

        // Verifikasi caching
        $cacheKey = sprintf('weather_daily_%s_%s_%s', round(-8.7185, 4), round(115.1686, 4), $targetDate);
        $this->assertTrue(Cache::has($cacheKey));

        // Panggilan kedua membaca cache
        Http::fake([
            '*open-meteo.com*' => Http::response(null, 500),
        ]);

        $cached = $service->getWeatherForDate(-8.7185, 115.1686, $targetDate);
        $this->assertTrue($cached['available']);
        $this->assertEquals(27.0, $cached['temperature']);
    }

    public function test_get_weather_for_date_fallback_when_date_is_outside_forecast_range(): void
    {
        Cache::flush();

        // Tanggal 30 hari ke depan (di luar rentang 16 hari Open-Meteo)
        $farFutureDate = now()->addDays(30)->format('Y-m-d');

        Http::fake([
            '*open-meteo.com*' => Http::response([
                'current' => [
                    'temperature_2m' => 29.0,
                    'relative_humidity_2m' => 80,
                    'wind_speed_10m' => 10.0,
                    'weather_code' => 0,
                ],
            ], 200),
        ]);

        $service = new WeatherService;
        $weather = $service->getWeatherForDate(-8.7185, 115.1686, $farFutureDate);

        $this->assertTrue($weather['available']);
        $this->assertFalse($weather['is_forecast']);
        $this->assertTrue($weather['fallback_current']);
        $this->assertEquals(29.0, $weather['temperature']);
        $this->assertEquals('Cerah Berawan', $weather['description']);
    }

    public function test_get_weather_for_date_fallback_when_date_is_null(): void
    {
        Cache::flush();

        Http::fake([
            '*open-meteo.com*' => Http::response([
                'current' => [
                    'temperature_2m' => 27.5,
                    'relative_humidity_2m' => 70,
                    'wind_speed_10m' => 8.5,
                    'weather_code' => 2,
                ],
            ], 200),
        ]);

        $service = new WeatherService;
        $weather = $service->getWeatherForDate(-8.7185, 115.1686, null);

        $this->assertTrue($weather['available']);
        $this->assertFalse($weather['is_forecast']);
        $this->assertTrue($weather['fallback_current']);
        $this->assertEquals(27.5, $weather['temperature']);
    }

    public function test_get_multi_day_forecast_with_mocked_response_and_caching(): void
    {
        Cache::flush();

        $startDate = now()->format('Y-m-d');
        $dates = [
            now()->format('Y-m-d'),
            now()->addDays(1)->format('Y-m-d'),
            now()->addDays(2)->format('Y-m-d'),
        ];

        Http::fake([
            '*open-meteo.com*' => Http::response([
                'daily' => [
                    'time' => $dates,
                    'weather_code' => [0, 2, 61],
                    'temperature_2m_max' => [31.0, 30.0, 27.0],
                    'temperature_2m_min' => [25.0, 24.0, 23.0],
                    'precipitation_probability_max' => [10, 25, 80],
                    'wind_speed_10m_max' => [12.0, 14.0, 19.0],
                ],
            ], 200),
        ]);

        $service = new WeatherService;
        $forecast = $service->getMultiDayForecast(-8.7185, 115.1686, 3);

        $this->assertTrue($forecast['available']);
        $this->assertTrue($forecast['is_forecast']);
        $this->assertEquals(3, $forecast['days_count']);
        $this->assertEquals($startDate, $forecast['start_date']);
        $this->assertEquals($dates[2], $forecast['end_date']);
        $this->assertEquals('Hari ini', $forecast['days'][0]['day_label']);
        $this->assertEquals('Hujan', $forecast['days'][2]['description']);
        $this->assertEquals(80, $forecast['days'][2]['precipitation_probability']);

        $cacheKey = sprintf('weather_multiday_%s_%s_%s_%s', round(-8.7185, 4), round(115.1686, 4), $dates[0], $dates[2]);
        $this->assertTrue(Cache::has($cacheKey));

        // Panggilan kedua membaca cache tanpa request baru
        Http::fake([
            '*open-meteo.com*' => Http::response(null, 500),
        ]);

        $cached = $service->getMultiDayForecast(-8.7185, 115.1686, 3);
        $this->assertTrue($cached['available']);
        $this->assertEquals(3, $cached['days_count']);
    }

    public function test_get_multi_day_forecast_respects_itinerary_date_range(): void
    {
        Cache::flush();

        $startDate = now()->addDays(2)->format('Y-m-d');
        $endDate = now()->addDays(5)->format('Y-m-d');
        $dates = [
            now()->addDays(2)->format('Y-m-d'),
            now()->addDays(3)->format('Y-m-d'),
            now()->addDays(4)->format('Y-m-d'),
            now()->addDays(5)->format('Y-m-d'),
        ];

        Http::fake([
            '*open-meteo.com*' => Http::response([
                'daily' => [
                    'time' => $dates,
                    'weather_code' => [1, 1, 51, 0],
                    'temperature_2m_max' => [30.0, 29.5, 28.0, 31.0],
                    'temperature_2m_min' => [24.0, 24.5, 23.0, 25.0],
                    'precipitation_probability_max' => [15, 20, 50, 5],
                    'wind_speed_10m_max' => [10.0, 11.0, 16.0, 9.0],
                ],
            ], 200),
        ]);

        $service = new WeatherService;
        $forecast = $service->getMultiDayForecast(-8.7185, 115.1686, 7, $startDate, $endDate);

        $this->assertTrue($forecast['available']);
        $this->assertEquals(4, $forecast['days_count']);
        $this->assertEquals($startDate, $forecast['start_date']);
        $this->assertEquals($endDate, $forecast['end_date']);
        $this->assertEquals('Gerimis', $forecast['days'][2]['description']);
    }

    public function test_get_multi_day_forecast_returns_fallback_without_caching_failure(): void
    {
        Cache::flush();

        $startDate = now()->format('Y-m-d');
        $endDate = now()->addDays(2)->format('Y-m-d');

        Http::fake([
            '*open-meteo.com*' => Http::response('Server Error', 500),
        ]);

        $service = new WeatherService;
        $failed = $service->getMultiDayForecast(-8.7185, 115.1686, 3);

        $this->assertFalse($failed['available']);
        $this->assertEquals('api_error', $failed['fallback_reason']);
        $this->assertEmpty($failed['days']);

        $cacheKey = sprintf('weather_multiday_%s_%s_%s_%s', round(-8.7185, 4), round(115.1686, 4), $startDate, $endDate);
        $this->assertFalse(Cache::has($cacheKey));
    }

    public function test_get_multi_day_forecast_returns_out_of_range_fallback(): void
    {
        Cache::flush();

        $service = new WeatherService;
        $forecast = $service->getMultiDayForecast(
            -8.7185,
            115.1686,
            7,
            now()->addDays(25)->format('Y-m-d'),
            now()->addDays(28)->format('Y-m-d')
        );

        $this->assertFalse($forecast['available']);
        $this->assertEquals('out_of_range', $forecast['fallback_reason']);
        $this->assertEmpty($forecast['days']);
    }
}
