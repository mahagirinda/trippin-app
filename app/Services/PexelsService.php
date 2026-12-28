<?php

namespace App\Services;

use App\Models\Destination;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PexelsService
{
    /**
     * Pemetaan destinasi, tempat, & kuliner spesifik Indonesia ke kueri Pexels berakurasi tinggi.
     * Dicocokkan terhadap nama destinasi dengan batas kata (\b) agar tidak tertimpa alamat jalan.
     *
     * @var array<string, string>
     */
    private const SPECIFIC_ICONIC_QUERY_MAP = [
        // Kuliner & hidangan spesifik (didahulukan agar resto di Bali/Kuta tetap mendapat foto makanan)
        'babi guling' => 'Indonesian roasted pork rice culinary dish',
        'nasi goreng' => 'Indonesian fried rice traditional food',
        'roti canai' => 'flatbread roti canai curry Asian food',
        'chinese food' => 'Asian Chinese stir fry noodles restaurant food',
        'jimbaran seafood' => 'Bali beach seafood sunset',
        'seafood' => 'grilled seafood platter tropical beach',
        'rawon' => 'Indonesian beef soup culinary bowl',
        'gudeg' => 'Indonesian traditional rice meal culinary',
        'rendang' => 'Indonesian spicy beef curry dish',
        'sate' => 'Indonesian satay grilled skewers food',
        'rujak' => 'tropical fruit salad spicy Asian food',
        'bakso' => 'Asian meatball noodle soup bowl',
        'soto' => 'Indonesian traditional turmeric soup bowl',
        'mie' => 'Indonesian fried noodles culinary bowl',
        'kopi' => 'Indonesian specialty coffee cafe cup',
        'kafe' => 'tropical cafe coffee interior Bali',
        'cafe' => 'tropical cafe coffee interior Bali',

        // Tempat wisata spesifik & landmark
        'raja ampat' => 'Raja Ampat island Indonesia aerial',
        'borobudur' => 'Borobudur temple Indonesia sunrise',
        'prambanan' => 'Prambanan temple Indonesia',
        'bromo' => 'Mount Bromo volcano Indonesia',
        'rinjani' => 'Mount Rinjani mountain Lombok Indonesia',
        'kintamani' => 'Mount Batur Kintamani Bali Indonesia',
        'gunung batur' => 'Mount Batur lake sunrise Bali',
        'komodo' => 'Komodo Padar Island Indonesia',
        'labuan bajo' => 'Labuan Bajo Padar Island Indonesia',
        'padar' => 'Padar Island Indonesia ocean',
        'danau toba' => 'Lake Toba Sumatra Indonesia',
        'samosir' => 'Lake Toba mountain Indonesia',
        'kelingking' => 'Nusa Penida Kelingking beach Bali',
        'nusa penida' => 'Nusa Penida cliff beach Bali',
        'gili trawangan' => 'Gili Islands tropical beach Lombok',
        'gili' => 'tropical island turquoise sea Indonesia',
        'nihiwatu' => 'Sumba exotic beach Indonesia',
        'sumba' => 'Sumba island savanna beach Indonesia',
        'tanjung tinggi' => 'Belitung granite rocks tropical beach',
        'belitung' => 'tropical beach granite boulders Indonesia',
        'malioboro' => 'Yogyakarta traditional street food Indonesia',
        'ubud' => 'Ubud Bali rice terrace tropical',
        'tanah lot' => 'Tanah Lot temple Bali ocean sunset',
        'uluwatu' => 'Uluwatu cliff temple Bali ocean',
        'jimbaran' => 'Bali beach seafood sunset',
        'pandawa' => 'Bali turquoise beach cliff',
        'sanur' => 'Bali sunrise beach boat',
        'kuta' => 'Bali tropical beach sunset surf',
        'seminyak' => 'Bali beach resort sunset',
        'ijen' => 'volcano crater lake Java Indonesia',
        'derawan' => 'tropical coral island turquoise water',
        'wakatobi' => 'coral reef underwater diving tropical',
        'bunaken' => 'tropical coral reef snorkeling Indonesia',
        'toraja' => 'traditional wooden house mountain Indonesia',
        'zoo' => 'tropical wildlife zoo safari park animals',
        'safari' => 'wildlife safari park nature animals',
        'mall' => 'modern shopping mall interior architecture',
        'living world' => 'modern shopping mall lifestyle plaza',
        'waterpark' => 'tropical waterpark swimming pool resort',
        'taman tirta' => 'Bali water temple garden pond',
        'tirta' => 'Bali holy spring water temple',
    ];

    /**
     * Pemetaan nama wilayah/pulau luas (hanya dipakai jika nama destinasi memang merujuk wilayah tersebut).
     *
     * @var array<string, string>
     */
    private const REGIONAL_QUERY_MAP = [
        'yogyakarta' => 'Yogyakarta temple culture Indonesia',
        'bali' => 'Bali Indonesia tropical paradise',
        'lombok' => 'Lombok Indonesia tropical beach',
        'bandung' => 'tea plantation highlands Java Indonesia',
        'jakarta' => 'Jakarta city skyline Indonesia',
    ];

    /**
     * Kata kunci penanda tempat kuliner agar alamat wisata (mis. Kuta/Bali) tidak menimpa kueri makanan.
     *
     * @var list<string>
     */
    private const CULINARY_NAME_HINTS = [
        'kuliner', 'warung', 'wr', 'restoran', 'restaurant', 'rumah makan', 'rm',
        'seafood', 'babi guling', 'sate', 'bakso', 'soto', 'rawon', 'gudeg',
        'rendang', 'rujak', 'roti', 'nasi', 'mie', 'ayam', 'bebek', 'ikan',
        'chinese food', 'kopi', 'cafe', 'kafe', 'bakery', 'kedai', 'depot',
    ];

    /**
     * Kueri fallback per kategori destinasi agar setiap kartu mendapat foto relevan.
     *
     * @var array<string, string>
     */
    private const CATEGORY_QUERY_MAP = [
        'pantai' => 'tropical beach ocean Indonesia',
        'gunung' => 'volcano mountain landscape Indonesia',
        'budaya' => 'temple heritage culture Indonesia',
        'kuliner' => 'Indonesian traditional food culinary',
        'lainnya' => 'Indonesia nature travel landscape',
    ];

    /**
     * Terjemahan kata kunci wisata Bahasa Indonesia ke Bahasa Inggris untuk hasil Pexels optimal.
     *
     * @var array<string, string>
     */
    private const TERM_TRANSLATIONS = [
        'pantai' => 'beach',
        'gunung' => 'mountain',
        'candi' => 'temple',
        'pura' => 'Bali temple',
        'danau' => 'lake',
        'air terjun' => 'waterfall',
        'pulau' => 'island',
        'kuliner' => 'Indonesian food',
        'taman nasional' => 'national park',
        'kawasan wisata' => 'scenic',
        'wisata' => 'travel',
        'bukit' => 'hill',
        'tebing' => 'cliff',
        'hutan' => 'tropical forest',
        'pasar' => 'traditional market',
        'desa' => 'village',
        'jalan' => 'street',
        'warung' => 'street food',
        'restoran' => 'restaurant food',
        'kafe' => 'tropical cafe',
        'hotel' => 'tropical resort hotel',
        'pemandian' => 'hot spring',
    ];

    private const BATCH_PER_PAGE = 12;

    private const EMPTY_RESULT_CACHE_TTL = 3600;

    /**
     * Memoisasi hasil pencarian selama satu siklus HTTP request.
     *
     * @var array<string, list<array<string, mixed>>>
     */
    private array $requestCache = [];

    /**
     * Circuit breaker per-request saat Pexels mengembalikan 401/403/429 agar tidak memboroskan fallback.
     */
    private bool $abortedForRequest = false;

    public function isConfigured(): bool
    {
        return $this->apiKey() !== '';
    }

    public function apiKey(): string
    {
        return trim((string) config('services.pexels.api_key', ''));
    }

    public function baseUrl(): string
    {
        $configured = trim((string) config('services.pexels.base_url', 'https://api.pexels.com/v1'));

        return rtrim($configured !== '' ? $configured : 'https://api.pexels.com/v1', '/');
    }

    public function timeout(): int
    {
        return max(3, (int) config('services.pexels.timeout', 8));
    }

    public function cacheTtl(): int
    {
        return max(300, (int) config('services.pexels.cache_ttl', 86400));
    }

    /**
     * Cari foto dari Pexels API dengan cache 24 jam (hasil error/timeout tidak di-cache).
     *
     * @return list<array{
     *     id: int,
     *     url: string,
     *     large_url: string,
     *     medium_url: string,
     *     landscape_url: string,
     *     alt: string,
     *     photographer: string,
     *     photographer_url: string,
     *     pexels_url: string,
     *     avg_color: string
     * }>
     */
    public function searchPhotos(string $query, int $perPage = 8, string $orientation = 'landscape'): array
    {
        if (! $this->isConfigured() || $this->abortedForRequest) {
            return [];
        }

        $cleanQuery = $this->sanitizeQuery($query);
        if ($cleanQuery === '') {
            return [];
        }

        $perPage = max(1, min(15, $perPage));
        $orientation = $this->normalizeOrientation($orientation);
        $cacheKey = $this->cacheKey($cleanQuery, $perPage, $orientation);

        if (array_key_exists($cacheKey, $this->requestCache)) {
            return $this->requestCache[$cacheKey];
        }

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            $this->requestCache[$cacheKey] = $cached;

            return $cached;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => $this->apiKey(),
                'Accept' => 'application/json',
            ])
                ->connectTimeout(3)
                ->timeout($this->timeout())
                ->get($this->baseUrl().'/search', [
                    'query' => $cleanQuery,
                    'per_page' => $perPage,
                    'orientation' => $orientation,
                ]);

            $photos = $this->parseSearchResponse($response, $cleanQuery);

            if ($response->successful()) {
                $ttl = $photos !== [] ? $this->cacheTtl() : self::EMPTY_RESULT_CACHE_TTL;
                Cache::put($cacheKey, $photos, $ttl);
                $this->requestCache[$cacheKey] = $photos;
            }

            return $photos;
        } catch (Throwable $exception) {
            Log::warning('Gagal mengambil foto dari Pexels API.', [
                'query' => $cleanQuery,
                'message' => $exception->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Selesaikan 1 foto terbaik untuk sebuah kueri/destinasi dengan fallback bertingkat dan pemilihan deterministik.
     *
     * @return array{
     *     id: int,
     *     url: string,
     *     large_url: string,
     *     medium_url: string,
     *     landscape_url: string,
     *     alt: string,
     *     photographer: string,
     *     photographer_url: string,
     *     pexels_url: string,
     *     avg_color: string
     * }|null
     */
    public function resolvePhoto(
        string $query,
        ?string $category = null,
        ?string $location = null,
        ?string $seed = null,
        string $orientation = 'landscape',
    ): ?array {
        if (! $this->isConfigured()) {
            return null;
        }

        $chain = $this->buildQueryChain($query, $category, $location);
        $seedValue = $seed ?? ($query.'|'.($location ?? '').'|'.($category ?? ''));

        foreach ($chain as $candidateQuery) {
            if ($this->abortedForRequest) {
                return null;
            }

            $photos = $this->searchPhotos($candidateQuery, self::BATCH_PER_PAGE, $orientation);
            if ($photos !== []) {
                $index = abs(crc32($seedValue)) % count($photos);

                return $photos[$index];
            }
        }

        return null;
    }

    /**
     * Selesaikan beberapa foto unik untuk galeri detail destinasi.
     *
     * @return list<array{
     *     id: int,
     *     url: string,
     *     large_url: string,
     *     medium_url: string,
     *     landscape_url: string,
     *     alt: string,
     *     photographer: string,
     *     photographer_url: string,
     *     pexels_url: string,
     *     avg_color: string
     * }>
     */
    public function resolveGallery(
        string $query,
        ?string $category = null,
        ?string $location = null,
        int $limit = 4,
        ?string $seed = null,
        string $orientation = 'landscape',
    ): array {
        if (! $this->isConfigured()) {
            return [];
        }

        $limit = max(1, min(8, $limit));
        $chain = $this->buildQueryChain($query, $category, $location);
        $collected = [];
        $seenIds = [];

        foreach ($chain as $candidateQuery) {
            if ($this->abortedForRequest) {
                break;
            }

            $photos = $this->searchPhotos($candidateQuery, max(8, $limit + 2), $orientation);
            if ($photos === []) {
                continue;
            }

            // Mulai dari offset deterministik agar destinasi dengan fallback sama punya variasi galeri berbeda
            $offset = $seed !== null ? (abs(crc32($seed)) % count($photos)) : 0;
            $ordered = array_merge(array_slice($photos, $offset), array_slice($photos, 0, $offset));

            foreach ($ordered as $photo) {
                $photoId = $photo['id'];
                if (isset($seenIds[$photoId])) {
                    continue;
                }

                $seenIds[$photoId] = true;
                $collected[] = $photo;

                if (count($collected) >= $limit) {
                    return $collected;
                }
            }
        }

        return $collected;
    }

    /**
     * Selesaikan galeri Pexels khusus untuk sebuah model Destination.
     *
     * @return list<array<string, mixed>>
     */
    public function forDestinationGallery(Destination $destination, int $limit = 4): array
    {
        return $this->resolveGallery(
            query: $destination->name,
            category: $destination->category,
            location: $destination->location_name,
            limit: $limit,
            seed: 'destination-'.$destination->slug,
            orientation: 'landscape',
        );
    }

    /**
     * Selesaikan banyak permintaan foto sekaligus secara paralel menggunakan Http::pool().
     *
     * @param  list<array{
     *     key: string,
     *     query: string,
     *     category?: ?string,
     *     location?: ?string,
     *     orientation?: ?string
     * }>  $items
     * @return array<string, array<string, mixed>|null>
     */
    public function resolveBatch(array $items): array
    {
        if (! $this->isConfigured() || $items === []) {
            return [];
        }

        $itemChains = [];

        foreach ($items as $item) {
            $key = (string) ($item['key'] ?? '');
            $query = (string) ($item['query'] ?? '');
            if ($key === '' || trim($query) === '') {
                continue;
            }

            $category = isset($item['category']) ? (string) $item['category'] : null;
            $location = isset($item['location']) ? (string) $item['location'] : null;
            $orientation = $this->normalizeOrientation((string) ($item['orientation'] ?? 'landscape'));
            $chain = $this->buildQueryChain($query, $category, $location);

            $itemChains[$key] = [
                'chain' => $chain,
                'orientation' => $orientation,
                'seed' => $key.'|'.$query,
            ];
        }

        if ($itemChains === []) {
            return [];
        }

        // Prefetch level-by-level secara paralel via Http::pool() hanya untuk item yang belum mendapat foto
        $maxChainDepth = 0;
        foreach ($itemChains as $meta) {
            $maxChainDepth = max($maxChainDepth, count($meta['chain']));
        }

        for ($level = 0; $level < $maxChainDepth; $level++) {
            if ($this->abortedForRequest) {
                break;
            }

            $lookups = [];

            foreach ($itemChains as $meta) {
                if ($this->hasResolvedPhotosInChainPrefix($meta['chain'], $level, $meta['orientation'])) {
                    continue;
                }

                $candidate = $meta['chain'][$level] ?? '';
                if ($candidate === '') {
                    continue;
                }

                $cacheKey = $this->cacheKey($candidate, self::BATCH_PER_PAGE, $meta['orientation']);
                if (array_key_exists($cacheKey, $this->requestCache)) {
                    continue;
                }

                $cached = Cache::get($cacheKey);
                if (is_array($cached)) {
                    $this->requestCache[$cacheKey] = $cached;

                    continue;
                }

                $lookups[$cacheKey] = [
                    'query' => $candidate,
                    'orientation' => $meta['orientation'],
                ];
            }

            if ($lookups !== []) {
                $this->prefetchQueriesInPool($lookups, self::BATCH_PER_PAGE);
            }
        }

        // Pilih foto unik terbaik untuk setiap item (hindari duplikasi ID dalam 1 batch bila memungkinkan)
        $results = [];
        $usedPhotoIds = [];

        foreach ($itemChains as $key => $meta) {
            $chosen = null;

            foreach ($meta['chain'] as $candidateQuery) {
                $cacheKey = $this->cacheKey($candidateQuery, self::BATCH_PER_PAGE, $meta['orientation']);
                $photos = $this->requestCache[$cacheKey] ?? [];
                if ($photos === []) {
                    continue;
                }

                $startIndex = abs(crc32($meta['seed'])) % count($photos);
                $ordered = array_merge(array_slice($photos, $startIndex), array_slice($photos, 0, $startIndex));

                // Utamakan foto yang belum dipakai kartu lain dalam batch ini
                foreach ($ordered as $photo) {
                    if (! isset($usedPhotoIds[$photo['id']])) {
                        $chosen = $photo;
                        $usedPhotoIds[$photo['id']] = true;
                        break;
                    }
                }

                if ($chosen === null) {
                    $chosen = $ordered[0];
                }

                break;
            }

            $results[$key] = $chosen;
        }

        return $results;
    }

    /**
     * Bangun rantai kueri Pexels berurutan dari paling spesifik hingga fallback umum Indonesia.
     *
     * @return list<string>
     */
    public function buildQueryChain(string $query, ?string $category = null, ?string $location = null): array
    {
        $cleanQuery = $this->sanitizeQuery($query);
        $cleanLocation = $location !== null ? $this->sanitizeQuery($location) : '';
        $normalizedCategory = $category !== null ? strtolower(trim($category)) : '';
        $isCulinary = $normalizedCategory === 'kuliner' || $this->looksLikeCulinaryName($cleanQuery);

        $chain = [];

        // 1. Cocokkan nama destinasi terhadap peta landmark & kuliner spesifik (dengan batas kata)
        $matchedFromName = $this->matchKeywordMap($cleanQuery, self::SPECIFIC_ICONIC_QUERY_MAP);
        if ($matchedFromName !== null) {
            $chain[] = $matchedFromName;
        }

        // 2. Cocokkan nama wilayah luas hanya jika disebut langsung di nama (dan bukan nama tempat kuliner)
        if ($matchedFromName === null && ! $isCulinary) {
            $matchedRegional = $this->matchKeywordMap($cleanQuery, self::REGIONAL_QUERY_MAP);
            if ($matchedRegional !== null) {
                $chain[] = $matchedRegional;
            }
        }

        // 3. Kueri spesifik hasil translasi istilah wisata Indonesia dari nama destinasi
        if ($cleanQuery !== '') {
            $translated = $this->translateTourismTerms($cleanQuery);
            if ($isCulinary && ! str_contains(strtolower($translated), 'food') && ! str_contains(strtolower($translated), 'culinary')) {
                $chain[] = trim($translated.' Indonesian food');
            } elseif (! str_contains(strtolower($translated), 'indonesia') && ! str_contains(strtolower($translated), 'bali')) {
                $chain[] = trim($translated.' Indonesia');
            } else {
                $chain[] = $translated;
            }
        }

        // 4. Kombinasi wilayah + kategori dalam Bahasa Inggris
        if ($location !== null && trim($location) !== '') {
            $region = $this->extractPrimaryRegion($location);

            if ($region !== '') {
                $catWord = $isCulinary
                    ? 'Indonesian food culinary'
                    : match ($normalizedCategory) {
                        'pantai' => 'beach',
                        'gunung' => 'mountain',
                        'budaya' => 'temple culture',
                        'kuliner' => 'Indonesian food culinary',
                        default => 'travel landscape',
                    };

                $chain[] = trim($region.' '.$catWord.' Indonesia');
            }
        }

        // 5. Fallback kategori wisata Indonesia
        if ($isCulinary) {
            $chain[] = self::CATEGORY_QUERY_MAP['kuliner'];
        } elseif ($normalizedCategory !== '' && isset(self::CATEGORY_QUERY_MAP[$normalizedCategory])) {
            $chain[] = self::CATEGORY_QUERY_MAP[$normalizedCategory];
        }

        // 6. Fallback terakhir wisata Indonesia
        $chain[] = 'Indonesia nature travel destination';

        $deduplicated = [];
        $seen = [];
        foreach ($chain as $candidate) {
            $normalized = $this->sanitizeQuery($candidate);
            $lower = strtolower($normalized);
            if ($normalized !== '' && ! isset($seen[$lower])) {
                $seen[$lower] = true;
                $deduplicated[] = $normalized;
            }
        }

        return $deduplicated;
    }

    /**
     * Ambil banyak kueri Pexels secara paralel via Http::pool().
     *
     * @param  array<string, array{query: string, orientation: string}>  $lookups
     */
    private function prefetchQueriesInPool(array $lookups, int $perPage = self::BATCH_PER_PAGE): void
    {
        try {
            $apiKey = $this->apiKey();
            $baseUrl = $this->baseUrl();
            $timeout = $this->timeout();

            $responses = Http::pool(function (Pool $pool) use ($lookups, $apiKey, $baseUrl, $timeout, $perPage): array {
                $requests = [];

                foreach ($lookups as $cacheKey => $meta) {
                    $requests[] = $pool->as($cacheKey)
                        ->withHeaders([
                            'Authorization' => $apiKey,
                            'Accept' => 'application/json',
                        ])
                        ->connectTimeout(3)
                        ->timeout($timeout)
                        ->get($baseUrl.'/search', [
                            'query' => $meta['query'],
                            'per_page' => $perPage,
                            'orientation' => $meta['orientation'],
                        ]);
                }

                return $requests;
            });

            foreach ($lookups as $cacheKey => $meta) {
                $response = $responses[$cacheKey] ?? null;

                if ($response instanceof Response) {
                    $photos = $this->parseSearchResponse($response, $meta['query']);
                    if ($response->successful()) {
                        $ttl = $photos !== [] ? $this->cacheTtl() : self::EMPTY_RESULT_CACHE_TTL;
                        Cache::put($cacheKey, $photos, $ttl);
                    }
                    $this->requestCache[$cacheKey] = $photos;
                } else {
                    $this->requestCache[$cacheKey] = [];
                }
            }
        } catch (Throwable $exception) {
            Log::warning('Gagal menjalankan batch pool Pexels API.', [
                'message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Cek apakah item sudah mendapatkan foto dari level rantai kueri sebelumnya.
     *
     * @param  list<string>  $chain
     */
    private function hasResolvedPhotosInChainPrefix(array $chain, int $level, string $orientation): bool
    {
        for ($i = 0; $i < $level; $i++) {
            $candidate = $chain[$i] ?? '';
            if ($candidate === '') {
                continue;
            }

            $cacheKey = $this->cacheKey($candidate, self::BATCH_PER_PAGE, $orientation);
            if (! empty($this->requestCache[$cacheKey])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Parse dan normalisasi payload respons JSON dari Pexels Search API.
     *
     * @return list<array{
     *     id: int,
     *     url: string,
     *     large_url: string,
     *     medium_url: string,
     *     landscape_url: string,
     *     alt: string,
     *     photographer: string,
     *     photographer_url: string,
     *     pexels_url: string,
     *     avg_color: string
     * }>
     */
    private function parseSearchResponse(Response $response, string $fallbackAlt): array
    {
        if (! $response->successful()) {
            $status = $response->status();
            if (in_array($status, [401, 403, 429], true)) {
                $this->abortedForRequest = true;
            }

            Log::warning('Pexels API mengembalikan respons non-sukses.', [
                'status' => $status,
                'query' => $fallbackAlt,
            ]);

            return [];
        }

        $rawPhotos = $response->json('photos');
        if (! is_array($rawPhotos)) {
            return [];
        }

        $normalized = [];
        foreach ($rawPhotos as $photo) {
            if (! is_array($photo) || ! isset($photo['id'], $photo['src']) || ! is_array($photo['src'])) {
                continue;
            }

            $src = $photo['src'];
            $url = (string) ($src['large'] ?? $src['medium'] ?? $src['original'] ?? '');
            if ($url === '') {
                continue;
            }

            $normalized[] = [
                'id' => (int) $photo['id'],
                'url' => $url,
                'large_url' => (string) ($src['large2x'] ?? $src['large'] ?? $url),
                'medium_url' => (string) ($src['medium'] ?? $url),
                'landscape_url' => (string) ($src['landscape'] ?? $url),
                'alt' => trim((string) ($photo['alt'] ?? '')) !== '' ? trim((string) $photo['alt']) : $fallbackAlt,
                'photographer' => trim((string) ($photo['photographer'] ?? '')) !== '' ? trim((string) $photo['photographer']) : 'Pexels',
                'photographer_url' => (string) ($photo['photographer_url'] ?? 'https://www.pexels.com'),
                'pexels_url' => (string) ($photo['url'] ?? 'https://www.pexels.com'),
                'avg_color' => (string) ($photo['avg_color'] ?? '#0f766e'),
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<string, string>  $map
     */
    private function matchKeywordMap(string $text, array $map): ?string
    {
        if ($text === '') {
            return null;
        }

        foreach ($map as $keyword => $mappedQuery) {
            $pattern = '/\b'.preg_quote($keyword, '/').'\b/iu';
            if (preg_match($pattern, $text) === 1) {
                return $mappedQuery;
            }
        }

        return null;
    }

    private function looksLikeCulinaryName(string $text): bool
    {
        if ($text === '') {
            return false;
        }

        foreach (self::CULINARY_NAME_HINTS as $hint) {
            $pattern = '/\b'.preg_quote($hint, '/').'\b/iu';
            if (preg_match($pattern, $text) === 1) {
                return true;
            }
        }

        return false;
    }

    private function extractPrimaryRegion(string $location): string
    {
        $segments = array_values(array_filter(array_map('trim', explode(',', $location))));
        if ($segments === []) {
            return '';
        }

        // Lewati segmen alamat jalan (mis. "Jl. Sunset Road No.554") agar kota/wilayah utama yang diambil
        foreach ($segments as $segment) {
            if (preg_match('/^(jl\.?|jalan|gg\.?|gang|no\.?)\b/iu', $segment) === 1) {
                continue;
            }

            $region = $this->sanitizeQuery($segment);
            $region = preg_replace('/^(kabupaten|kota|provinsi)\s+/i', '', $region) ?? $region;
            $region = trim($region);

            if ($region !== '') {
                return $region;
            }
        }

        $fallback = $this->sanitizeQuery($segments[0]);
        $fallback = preg_replace('/^(kabupaten|kota|provinsi)\s+/i', '', $fallback) ?? $fallback;

        return trim($fallback);
    }

    private function translateTourismTerms(string $query): string
    {
        $result = $query;

        foreach (self::TERM_TRANSLATIONS as $indonesian => $english) {
            $pattern = '/\b'.preg_quote($indonesian, '/').'\b/iu';
            $result = preg_replace($pattern, $english, $result) ?? $result;
        }

        return $this->sanitizeQuery($result);
    }

    private function sanitizeQuery(string $query): string
    {
        $clean = preg_replace('/[^\p{L}\p{N}\s\-&]/u', ' ', $query) ?? '';
        $clean = preg_replace('/\s+/u', ' ', trim($clean)) ?? '';

        return Str::limit($clean, 120, '');
    }

    private function normalizeOrientation(string $orientation): string
    {
        $normalized = strtolower(trim($orientation));

        return in_array($normalized, ['landscape', 'portrait', 'square'], true)
            ? $normalized
            : 'landscape';
    }

    private function cacheKey(string $query, int $perPage, string $orientation): string
    {
        return 'pexels_search_v1_'.md5(strtolower($query).'|'.$perPage.'|'.$orientation);
    }
}
