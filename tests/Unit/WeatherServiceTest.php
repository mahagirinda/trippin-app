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
                ]
            ], 200),
        ]);

        $service = new WeatherService();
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

        $service = new WeatherService();
        $weather = $service->getCurrentWeather(0.0, 0.0);

        $this->assertFalse($weather['available']);
        $this->assertEquals('Cuaca tidak tersedia', $weather['description']);
        $this->assertNull($weather['temperature']);
    }
}
