<?php

namespace Tests\Unit;

use App\Services\PexelsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PexelsServiceTest extends TestCase
{
    public function test_is_configured_reflects_services_pexels_api_key(): void
    {
        config(['services.pexels.api_key' => '']);
        $this->assertFalse((new PexelsService)->isConfigured());

        config(['services.pexels.api_key' => '   ']);
        $this->assertFalse((new PexelsService)->isConfigured());

        config(['services.pexels.api_key' => 'test-pexels-key-123']);
        $this->assertTrue((new PexelsService)->isConfigured());
    }

    public function test_build_query_chain_enriches_indonesian_landmarks_and_fallbacks(): void
    {
        $service = new PexelsService;

        $chain = $service->buildQueryChain('Candi Borobudur', 'budaya', 'Magelang, Jawa Tengah');

        $this->assertSame('Borobudur temple Indonesia sunrise', $chain[0]);
        $this->assertContains('temple heritage culture Indonesia', $chain);
        $this->assertContains('Indonesia nature travel destination', $chain);

        $customChain = $service->buildQueryChain('Pantai Tersembunyi Selatan', 'pantai', 'Kabupaten Badung, Bali');
        $this->assertContains('beach Tersembunyi Selatan Indonesia', $customChain);
        $this->assertContains('Badung beach Indonesia', $customChain);
        $this->assertContains('tropical beach ocean Indonesia', $customChain);
    }

    public function test_search_photos_sends_authorization_header_caches_results_and_normalizes_shape(): void
    {
        Cache::flush();
        config([
            'services.pexels.api_key' => 'secret-pexels-key',
            'services.pexels.base_url' => 'https://api.pexels.com/v1',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://api.pexels.com/v1/search*' => Http::response([
                'photos' => [
                    [
                        'id' => 1001,
                        'url' => 'https://www.pexels.com/photo/1001/',
                        'photographer' => 'Andi Pratama',
                        'photographer_url' => 'https://www.pexels.com/@andi',
                        'avg_color' => '#1b6f6a',
                        'alt' => 'Raja Ampat aerial view',
                        'src' => [
                            'large' => 'https://images.pexels.com/photos/1001/large.jpg',
                            'large2x' => 'https://images.pexels.com/photos/1001/large2x.jpg',
                            'medium' => 'https://images.pexels.com/photos/1001/medium.jpg',
                            'landscape' => 'https://images.pexels.com/photos/1001/landscape.jpg',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = new PexelsService;
        $photos = $service->searchPhotos('Raja Ampat Indonesia', 6, 'landscape');

        $this->assertCount(1, $photos);
        $this->assertSame(1001, $photos[0]['id']);
        $this->assertSame('Andi Pratama', $photos[0]['photographer']);
        $this->assertSame('#1b6f6a', $photos[0]['avg_color']);
        $this->assertSame('https://images.pexels.com/photos/1001/large2x.jpg', $photos[0]['large_url']);

        Http::assertSent(function (Request $request): bool {
            return str_starts_with($request->url(), 'https://api.pexels.com/v1/search')
                && $request->hasHeader('Authorization', 'secret-pexels-key');
        });

        // Panggilan kedua lewat instance baru harus mengambil dari cache tanpa request HTTP baru
        $freshService = new PexelsService;
        $cachedPhotos = $freshService->searchPhotos('Raja Ampat Indonesia', 6, 'landscape');

        $this->assertSame($photos, $cachedPhotos);
        Http::assertSentCount(1);
    }

    public function test_search_photos_handles_api_failure_and_connection_error_without_caching(): void
    {
        Cache::flush();
        config([
            'services.pexels.api_key' => 'secret-pexels-key',
            'services.pexels.base_url' => 'https://api.pexels.com/v1',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://api.pexels.com/v1/search*' => Http::sequence()
                ->push('Rate limited', 429)
                ->pushFailedConnection()
                ->push([
                    'photos' => [
                        [
                            'id' => 2002,
                            'photographer' => 'Rina',
                            'src' => ['large' => 'https://images.pexels.com/photos/2002/large.jpg'],
                        ],
                    ],
                ], 200),
        ]);

        $this->assertSame([], (new PexelsService)->searchPhotos('Mount Bromo', 8, 'landscape'));
        $this->assertSame([], (new PexelsService)->searchPhotos('Mount Bromo', 8, 'landscape'));

        // Karena kegagalan tidak di-cache, percobaan ketiga berhasil
        $recovered = (new PexelsService)->searchPhotos('Mount Bromo', 8, 'landscape');
        $this->assertCount(1, $recovered);
        $this->assertSame(2002, $recovered[0]['id']);
    }

    public function test_resolve_photo_falls_back_when_primary_query_returns_no_photos(): void
    {
        Cache::flush();
        config([
            'services.pexels.api_key' => 'secret-pexels-key',
            'services.pexels.base_url' => 'https://api.pexels.com/v1',
        ]);

        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $params);
            $q = (string) ($params['query'] ?? '');

            if (str_contains(strtolower($q), 'tropical beach ocean')) {
                return Http::response([
                    'photos' => [
                        [
                            'id' => 3003,
                            'photographer' => 'Budi',
                            'src' => ['large' => 'https://images.pexels.com/photos/3003/large.jpg'],
                        ],
                    ],
                ], 200);
            }

            return Http::response(['photos' => []], 200);
        });

        $service = new PexelsService;
        $photo = $service->resolvePhoto('Spot Misterius X99', 'pantai', 'Desa Terpencil');

        $this->assertNotNull($photo);
        $this->assertSame(3003, $photo['id']);
    }

    public function test_resolve_batch_assigns_distinct_photos_when_items_share_a_pool(): void
    {
        Cache::flush();
        config([
            'services.pexels.api_key' => 'secret-pexels-key',
            'services.pexels.base_url' => 'https://api.pexels.com/v1',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://api.pexels.com/v1/search*' => Http::response([
                'photos' => [
                    ['id' => 401, 'photographer' => 'A', 'src' => ['large' => 'https://images.pexels.com/401.jpg']],
                    ['id' => 402, 'photographer' => 'B', 'src' => ['large' => 'https://images.pexels.com/402.jpg']],
                    ['id' => 403, 'photographer' => 'C', 'src' => ['large' => 'https://images.pexels.com/403.jpg']],
                ],
            ], 200),
        ]);

        $service = new PexelsService;
        $results = $service->resolveBatch([
            ['key' => 'card-1', 'query' => 'Pantai Bali', 'category' => 'pantai', 'location' => 'Bali'],
            ['key' => 'card-2', 'query' => 'Pantai Bali', 'category' => 'pantai', 'location' => 'Bali'],
            ['key' => 'card-3', 'query' => 'Pantai Bali', 'category' => 'pantai', 'location' => 'Bali'],
        ]);

        $ids = array_values(array_map(fn (?array $photo): ?int => $photo['id'] ?? null, $results));

        $this->assertCount(3, array_unique($ids));
    }

    public function test_resolve_gallery_returns_unique_photos_up_to_limit(): void
    {
        Cache::flush();
        config([
            'services.pexels.api_key' => 'secret-pexels-key',
            'services.pexels.base_url' => 'https://api.pexels.com/v1',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://api.pexels.com/v1/search*' => Http::response([
                'photos' => [
                    ['id' => 501, 'photographer' => 'P1', 'src' => ['large' => 'https://images.pexels.com/501.jpg']],
                    ['id' => 502, 'photographer' => 'P2', 'src' => ['large' => 'https://images.pexels.com/502.jpg']],
                    ['id' => 503, 'photographer' => 'P3', 'src' => ['large' => 'https://images.pexels.com/503.jpg']],
                    ['id' => 504, 'photographer' => 'P4', 'src' => ['large' => 'https://images.pexels.com/504.jpg']],
                    ['id' => 505, 'photographer' => 'P5', 'src' => ['large' => 'https://images.pexels.com/505.jpg']],
                ],
            ], 200),
        ]);

        $gallery = (new PexelsService)->resolveGallery('Candi Borobudur', 'budaya', 'Magelang', 4, 'borobudur');

        $this->assertCount(4, $gallery);
        $this->assertCount(4, array_unique(array_column($gallery, 'id')));
    }

    public function test_build_query_chain_does_not_let_street_address_hijack_culinary_or_venue_queries(): void
    {
        $service = new PexelsService;

        $babiGuling = $service->buildQueryChain(
            'Babi Guling Pak Malen',
            'kuliner',
            'Jl. Sunset Road No.554, Seminyak, Kuta, Badung, Bali'
        );
        $this->assertSame('Indonesian roasted pork rice culinary dish', $babiGuling[0]);
        $this->assertNotContains('Bali tropical beach sunset surf', $babiGuling);
        $this->assertNotContains('Bali Indonesia tropical paradise', $babiGuling);
        $this->assertContains('Seminyak Indonesian food culinary Indonesia', $babiGuling);

        $baliZoo = $service->buildQueryChain('Bali Zoo', 'lainnya', 'Gianyar, Bali');
        $this->assertSame('tropical wildlife zoo safari park animals', $baliZoo[0]);

        $iconMall = $service->buildQueryChain('Icon Mall', 'lainnya', 'Gresik');
        $this->assertSame('modern shopping mall interior architecture', $iconMall[0]);
    }

    public function test_empty_200_response_is_cached_to_save_pexels_quota(): void
    {
        Cache::flush();
        config([
            'services.pexels.api_key' => 'secret-pexels-key',
            'services.pexels.base_url' => 'https://api.pexels.com/v1',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://api.pexels.com/v1/search*' => Http::response(['photos' => []], 200),
        ]);

        $this->assertSame([], (new PexelsService)->searchPhotos('Tempat Sangat Langka XYZ', 8, 'landscape'));
        // Panggilan kedua lewat instance baru harus memakai cache hasil kosong tanpa hit API lagi
        $this->assertSame([], (new PexelsService)->searchPhotos('Tempat Sangat Langka XYZ', 8, 'landscape'));
        Http::assertSentCount(1);
    }

    public function test_429_response_trips_circuit_breaker_and_stops_fallback_chain(): void
    {
        Cache::flush();
        config([
            'services.pexels.api_key' => 'secret-pexels-key',
            'services.pexels.base_url' => 'https://api.pexels.com/v1',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://api.pexels.com/v1/search*' => Http::response('Too Many Requests', 429),
        ]);

        $photo = (new PexelsService)->resolvePhoto('Spot Baru Langka', 'pantai', 'Badung, Bali');
        $this->assertNull($photo);
        Http::assertSentCount(1);
    }

    public function test_resolve_batch_pools_fallback_queries_when_primary_queries_return_empty(): void
    {
        Cache::flush();
        config([
            'services.pexels.api_key' => 'secret-pexels-key',
            'services.pexels.base_url' => 'https://api.pexels.com/v1',
        ]);

        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $params);
            $q = strtolower((string) ($params['query'] ?? ''));

            if (str_contains($q, 'indonesian traditional food culinary')) {
                return Http::response([
                    'photos' => [
                        ['id' => 701, 'photographer' => 'Chef A', 'src' => ['large' => 'https://images.pexels.com/701.jpg']],
                        ['id' => 702, 'photographer' => 'Chef B', 'src' => ['large' => 'https://images.pexels.com/702.jpg']],
                    ],
                ], 200);
            }

            return Http::response(['photos' => []], 200);
        });

        $results = (new PexelsService)->resolveBatch([
            ['key' => 'k1', 'query' => 'Warung Rahasia Satu', 'category' => 'kuliner', 'location' => 'Desa Alpha'],
            ['key' => 'k2', 'query' => 'Warung Rahasia Dua', 'category' => 'kuliner', 'location' => 'Desa Beta'],
        ]);

        $this->assertNotNull($results['k1']);
        $this->assertNotNull($results['k2']);
        $this->assertNotSame($results['k1']['id'], $results['k2']['id']);
    }
}
