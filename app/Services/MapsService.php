<?php

namespace App\Services;

use App\Models\Destination;
use App\Models\ItineraryItem;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MapsService
{
    /**
     * Radius bumi dalam kilometer.
     */
    public const EARTH_RADIUS_KM = 6371.0;

    private const int EXACT_ROUTE_LIMIT = 12;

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

    /**
     * Cari destinasi wisata terdekat dalam radius tertentu menggunakan formula Haversine.
     *
     * @return Collection<int, array{destination: Destination, distance_km: float, travel_minutes: int}>
     */
    public function getNearbyDestinations(Destination $origin, ?float $radiusKm = null, int $limit = 5): Collection
    {
        $radius = $radiusKm ?? (float) config('tripin.nearby_radius_km', 15.0);

        if ($radius <= 0 || $limit <= 0) {
            return collect();
        }

        $originLat = (float) $origin->latitude;
        $originLon = (float) $origin->longitude;

        // Bounding-box pre-filter (~111.045 km per derajat lintang) agar kompatibel di SQLite & MySQL.
        $latDelta = $radius / 111.045;
        $cosLat = abs(cos(deg2rad($originLat)));
        $lonDelta = $cosLat > 0.0001
            ? min(180.0, $radius / (111.045 * $cosLat))
            : 180.0;

        $query = Destination::query()
            ->with(['images'])
            ->withAvg('reviews', 'rating')
            ->whereKeyNot($origin->id)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [
                max(-90.0, $originLat - $latDelta),
                min(90.0, $originLat + $latDelta),
            ]);

        if ($lonDelta < 180.0 && ($originLon - $lonDelta) >= -180.0 && ($originLon + $lonDelta) <= 180.0) {
            $query->whereBetween('longitude', [
                $originLon - $lonDelta,
                $originLon + $lonDelta,
            ]);
        }

        return $query->get()
            ->map(function (Destination $candidate) use ($originLat, $originLon): array {
                $distanceKm = $this->calculateDistance(
                    $originLat,
                    $originLon,
                    (float) $candidate->latitude,
                    (float) $candidate->longitude
                );

                return [
                    'destination' => $candidate,
                    'distance_km' => $distanceKm,
                    'travel_minutes' => $this->estimateTravelMinutes($distanceKm),
                ];
            })
            ->filter(fn (array $entry): bool => $entry['distance_km'] <= $radius)
            ->sort(function (array $a, array $b): int {
                $distanceCmp = $a['distance_km'] <=> $b['distance_km'];

                if ($distanceCmp !== 0) {
                    return $distanceCmp;
                }

                return strcmp($a['destination']->name, $b['destination']->name);
            })
            ->take($limit)
            ->values();
    }

    /**
     * Cari lokasi / destinasi wisata langsung dari OpenStreetMap (Nominatim).
     *
     * @return array<int, array{name: string, display_name: string, latitude: float, longitude: float, location_name: string, category: string, osm_id: string|int|null}>
     */
    public function searchPlaces(string $query, int $limit = 10): array
    {
        $cleanQuery = trim($query);
        if (mb_strlen($cleanQuery) < 2) {
            return [];
        }

        $cacheKey = 'osm_place_search_'.md5(mb_strtolower($cleanQuery).'_'.$limit);

        return Cache::remember($cacheKey, now()->addDay(), function () use ($cleanQuery, $limit): array {
            try {
                $response = Http::timeout(6)
                    ->withUserAgent('TripinTravelPlanner/1.0 (trippin-app.local; contact@tripin.test)')
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'format' => 'json',
                        'q' => $cleanQuery,
                        'countrycodes' => 'id',
                        'addressdetails' => 1,
                        'limit' => $limit,
                    ]);

                if (! $response->successful()) {
                    return [];
                }

                $results = [];
                $data = $response->json();

                if (! is_array($data)) {
                    return [];
                }

                foreach ($data as $item) {
                    $name = $item['name'] ?? null;
                    $displayName = $item['display_name'] ?? '';

                    if (! $name) {
                        $parts = explode(',', $displayName);
                        $name = trim($parts[0] ?? 'Lokasi Tanpa Nama');
                    }

                    $address = $item['address'] ?? [];
                    $cityOrRegion = $address['city']
                        ?? $address['regency']
                        ?? $address['county']
                        ?? $address['state']
                        ?? $address['island']
                        ?? 'Indonesia';

                    $category = $this->detectCategory(
                        $item['type'] ?? '',
                        $item['class'] ?? '',
                        $name.' '.$displayName
                    );

                    $results[] = [
                        'name' => $name,
                        'display_name' => $displayName,
                        'latitude' => (float) $item['lat'],
                        'longitude' => (float) $item['lon'],
                        'location_name' => $cityOrRegion,
                        'category' => $category,
                        'osm_id' => $item['osm_id'] ?? null,
                    ];
                }

                return $results;
            } catch (\Throwable $e) {
                Log::warning('MapsService OpenStreetMap search failed: '.$e->getMessage());

                return [];
            }
        });
    }

    /**
     * Deteksi kategori destinasi Tripin berdasarkan tipe OpenStreetMap dan nama lokasi.
     */
    public function detectCategory(string $type, string $class, string $text = ''): string
    {
        $haystack = mb_strtolower($type.' '.$class.' '.$text);

        if (preg_match('/(pantai|beach|coast|teluk|bay|laut|island|pulau|tanjung)/i', $haystack)) {
            return 'pantai';
        }

        if (preg_match('/(gunung|mountain|volcano|peak|kawah|crater|bukit|hill|cliff|ngarai|waterfall|curug|air terjun)/i', $haystack)) {
            return 'gunung';
        }

        if (preg_match('/(candi|temple|museum|historic|monument|heritage|istana|palace|benteng|fort|pura|masjid|church|vihara|budaya|culture|makam)/i', $haystack)) {
            return 'budaya';
        }

        if (preg_match('/(kuliner|food|resto|restoran|restaurant|cafe|kafe|warung|pasar|bakso|soto|gudeg|kopi)/i', $haystack)) {
            return 'kuliner';
        }

        return 'lainnya';
    }

    /**
     * Cari atau buat objek Destination berdasarkan data dari Maps.
     */
    public function findOrCreateFromMap(array $placeData, ?int $createdBy = null): Destination
    {
        $name = trim($placeData['name']);
        $lat = (float) $placeData['latitude'];
        $lon = (float) $placeData['longitude'];

        // Cek apakah destinasi dengan koordinat sangat dekat (toleransi ~0.002 deg) atau nama sama sudah ada
        $existing = Destination::where(function ($query) use ($name, $lat, $lon) {
            $query->where('name', $name)
                ->orWhere(function ($q) use ($lat, $lon) {
                    $q->whereBetween('latitude', [$lat - 0.002, $lat + 0.002])
                        ->whereBetween('longitude', [$lon - 0.002, $lon + 0.002]);
                });
        })->first();

        if ($existing) {
            return $existing;
        }

        $creatorId = $createdBy;
        if (! $creatorId) {
            $adminUser = User::where('role', 'admin')->first();
            $creatorId = $adminUser ? $adminUser->id : (Auth::id() ?? 1);
        }

        $baseSlug = Str::slug($name);
        $slug = $baseSlug ?: 'destinasi-'.time();
        $counter = 1;
        while (Destination::withTrashed()->where('slug', $slug)->exists()) {
            $slug = ($baseSlug ?: 'destinasi').'-'.$counter++;
        }

        $category = in_array($placeData['category'] ?? '', ['pantai', 'gunung', 'budaya', 'kuliner', 'lainnya'], true)
            ? $placeData['category']
            : 'lainnya';

        $locationName = ! empty($placeData['location_name'])
            ? $placeData['location_name']
            : 'Indonesia';

        $description = ! empty($placeData['description'])
            ? $placeData['description']
            : 'Destinasi wisata '.$name.' berlokasi di '.$locationName.'. Diambil langsung melalui integrasi peta interaktif Tripin.';

        return Destination::create([
            'name' => $name,
            'slug' => $slug,
            'category' => $category,
            'description' => $description,
            'location_name' => $locationName,
            'latitude' => $lat,
            'longitude' => $lon,
            'price_estimate' => $placeData['price_estimate'] ?? 15000,
            'opening_hours' => $placeData['opening_hours'] ?? '08.00 - 17.00 WIB',
            'created_by' => $creatorId,
        ]);
    }

    /**
     * Cari lintasan terbuka terpendek. Pertahankan urutan pengguna jika jaraknya sama.
     *
     * @param  Collection<int, ItineraryItem>  $items
     * @return array{items: list<ItineraryItem>, saved_km: float}|null
     */
    public function optimizeDailyRoute(Collection $items): ?array
    {
        $stops = $items->sortBy('order_in_day')->values()->all();
        if (count($stops) < 3) {
            return null;
        }

        $distances = [];
        foreach ($stops as $index => $stop) {
            $destination = $stop->destination;
            if ($destination?->latitude === null || $destination->longitude === null) {
                return null;
            }

            $distances[$index][$index] = 0;
            for ($other = 0; $other < $index; $other++) {
                $previous = $stops[$other]->destination;
                $kilometers = $this->calculateDistance(
                    $destination->latitude, $destination->longitude,
                    $previous->latitude, $previous->longitude
                );
                // Bandingkan dalam satuan 0,01 km sesuai presisi jarak di ringkasan.
                $distances[$index][$other] = $distances[$other][$index] = (int) round($kilometers * 100);
            }
        }

        $original = array_keys($stops);
        $route = count($stops) <= self::EXACT_ROUTE_LIMIT
            ? $this->shortestPath($distances)
            : $this->improvePath($distances);

        $saved = 0;
        for ($i = 1; $i < count($stops); $i++) {
            $saved += $distances[$i - 1][$i] - $distances[$route[$i - 1]][$route[$i]];
        }

        $order = $saved > 0 ? $route : $original;

        return [
            'items' => array_map(fn (int $index): ItineraryItem => $stops[$index], $order),
            'saved_km' => max(0, $saved) / 100,
        ];
    }

    /**
     * Held–Karp: biaya minimum dari tiap titik awal untuk setiap himpunan tujuan tersisa.
     *
     * @param  array<int, array<int, int>>  $distances
     * @return list<int>
     */
    private function shortestPath(array $distances): array
    {
        $all = (1 << count($distances)) - 1;
        $cost = [];
        $next = [];

        for ($mask = 1; $mask <= $all; $mask++) {
            foreach ($distances as $start => $legs) {
                if (! ($mask & (1 << $start))) {
                    continue;
                }

                $remaining = $mask ^ (1 << $start);
                if ($remaining === 0) {
                    $cost[$mask][$start] = 0;

                    continue;
                }

                $bestCost = PHP_INT_MAX;
                foreach ($cost[$remaining] as $candidate => $tailCost) {
                    $total = $legs[$candidate] + $tailCost;
                    if ($total < $bestCost) {
                        $bestCost = $total;
                        $next[$mask][$start] = $candidate;
                    }
                }
                $cost[$mask][$start] = $bestCost;
            }
        }

        $current = array_search(min($cost[$all]), $cost[$all], true);
        $path = [$current];
        $mask = $all;
        while (isset($next[$mask][$current])) {
            $following = $next[$mask][$current];
            $mask ^= 1 << $current;
            $current = $following;
            $path[] = $current;
        }

        return $path;
    }

    /**
     * 2-opt untuk hari yang panjang, termasuk pembalikan segmen di awal dan akhir.
     *
     * @param  array<int, array<int, int>>  $distances
     * @return list<int>
     */
    private function improvePath(array $distances): array
    {
        $path = array_keys($distances);
        $count = count($path);
        for ($pass = 0; $pass < 30; $pass++) {
            $bestGain = 0;
            for ($i = 0; $i < $count - 1; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    $gain = 0;
                    if ($i > 0) {
                        $gain += $distances[$path[$i - 1]][$path[$i]] - $distances[$path[$i - 1]][$path[$j]];
                    }
                    if ($j + 1 < $count) {
                        $gain += $distances[$path[$j + 1]][$path[$j]] - $distances[$path[$j + 1]][$path[$i]];
                    }
                    if ($gain > $bestGain) {
                        $bestGain = $gain;
                        $start = $i;
                        $length = $j - $i + 1;
                    }
                }
            }
            if ($bestGain === 0) {
                break;
            }
            array_splice($path, $start, $length, array_reverse(array_slice($path, $start, $length)));
        }

        return $path;
    }
}
