<?php

namespace App\Services;

class MapsService
{
    /**
     * Radius bumi dalam kilometer.
     */
    public const EARTH_RADIUS_KM = 6371.0;

    /**
     * Hitung jarak garis lurus antara dua pasang koordinat menggunakan formula Haversine.
     *
     * @return float Jarak dalam kilometer (dibulatkan ke 2 tempat desimal)
     */
    public function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $lat1Rad = deg2rad($lat1);
        $lon1Rad = deg2rad($lon1);
        $lat2Rad = deg2rad($lat2);
        $lon2Rad = deg2rad($lon2);

        $dLat = $lat2Rad - $lat1Rad;
        $dLon = $lon2Rad - $lon1Rad;

        $a = sin($dLat / 2) ** 2 +
            cos($lat1Rad) * cos($lat2Rad) * (sin($dLon / 2) ** 2);

        $a = min(1.0, max(0.0, $a));
        $c = 2 * atan2(sqrt($a), sqrt(1.0 - $a));

        $distance = self::EARTH_RADIUS_KM * $c;

        return round($distance, 2);
    }

    /**
     * Estimasi waktu tempuh sederhana (dalam menit) berdasarkan jarak.
     *
     * @param  float  $distanceKm  Jarak dalam kilometer
     * @param  float  $averageSpeedKmh  Kecepatan rata-rata dalam km/jam (default 40 km/h)
     */
    public function estimateTravelMinutes(float $distanceKm, float $averageSpeedKmh = 40.0): int
    {
        if ($distanceKm <= 0 || $averageSpeedKmh <= 0) {
            return 0;
        }

        $hours = $distanceKm / $averageSpeedKmh;
        $minutes = (int) round($hours * 60);

        return max(1, $minutes);
    }
}
