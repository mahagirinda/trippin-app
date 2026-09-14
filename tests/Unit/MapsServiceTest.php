<?php

namespace Tests\Unit;

use App\Services\MapsService;
use PHPUnit\Framework\TestCase;

class MapsServiceTest extends TestCase
{
    protected MapsService $mapsService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mapsService = new MapsService();
    }

    public function test_haversine_distance_between_known_coordinates(): void
    {
        // Pantai Kuta (-8.7185, 115.1686) ke Kintamani (-8.2435, 115.3341)
        $distance = $this->mapsService->calculateDistance(-8.7185, 115.1686, -8.2435, 115.3341);

        // Jarak garis lurus sekitar 55 km (+/- 3 km toleransi)
        $this->assertGreaterThan(50.0, $distance);
        $this->assertLessThan(60.0, $distance);
    }

    public function test_distance_to_same_point_is_zero(): void
    {
        $distance = $this->mapsService->calculateDistance(-7.9425, 112.9530, -7.9425, 112.9530);

        $this->assertEquals(0.0, $distance);
    }

    public function test_estimate_travel_minutes(): void
    {
        // 40 km dengan kecepatan 40 km/jam harus 60 menit
        $minutes = $this->mapsService->estimateTravelMinutes(40.0, 40.0);
        $this->assertEquals(60, $minutes);

        // 20 km dengan kecepatan 40 km/jam harus 30 menit
        $minutesHalf = $this->mapsService->estimateTravelMinutes(20.0, 40.0);
        $this->assertEquals(30, $minutesHalf);

        // Jarak 0 harus 0 menit
        $this->assertEquals(0, $this->mapsService->estimateTravelMinutes(0.0));
    }
}
