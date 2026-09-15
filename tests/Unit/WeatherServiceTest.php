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
}
