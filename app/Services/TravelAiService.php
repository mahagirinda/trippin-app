<?php

namespace App\Services;

use App\Models\Destination;
use App\Models\Itinerary;
use App\Models\ItineraryExpense;
use App\Models\ItineraryItem;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class TravelAiService
{
    /**
     * Daftar kategori destinasi yang valid pada aplikasi.
     *
     * @var list<string>
     */
    public const VALID_CATEGORIES = ['pantai', 'gunung', 'budaya', 'kuliner', 'lainnya'];

    public function __construct(
        protected DeepSeekService $deepSeek,
        protected MapsService $mapsService,
        protected WeatherService $weatherService,
    ) {}

    public function isEnabled(): bool
    {
        return $this->deepSeek->isConfigured();
    }

    public function forgetReviewSummaryCache(int $destinationId): void
    {
        Cache::forget($this->reviewSummaryCacheKey($destinationId));
    }

    public function forgetRecommendationsCache(int $userId): void
    {
        Cache::forget($this->recommendationsCacheKey($userId));
    }

    public function forgetItineraryAnalysisCache(int $itineraryId): void
    {
        Cache::forget($this->itineraryAnalysisCacheKey($itineraryId));
    }

    /**
     * Mengambil hasil analisis AI itinerary yang sudah di-cache (untuk Print/PDF & halaman detail).
     *
     * @return array<string, mixed>|null
     */
    public function getCachedItineraryAnalysis(Itinerary $itinerary): ?array
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $cached = Cache::get($this->itineraryAnalysisCacheKey($itinerary->id));

        return is_array($cached) ? $cached : null;
    }

    /**
     * Fitur 1: AI Itinerary Generator.
     * Membuat rencana perjalanan lengkap berbasis katalog destinasi internal dan optimasi rute.
     *
     * @param  array{
     *     location?: ?string,
     *     days: int,
     *     destinations_per_day?: ?int,
     *     categories?: list<string>,
     *     budget?: ?int,
     *     start_date?: ?string,
     *     use_favorites?: bool,
     *     preferences?: ?string
     * }  $input
     *
     * @throws RuntimeException
     */
    public function generateItinerary(User $user, array $input): Itinerary
    {
        $days = max(1, min(7, (int) $input['days']));
        $destinationsPerDay = max(1, min(6, (int) ($input['destinations_per_day'] ?? 3)));
        $location = $this->deepSeek->sanitizeForPrompt($input['location'] ?? null, 120);
        $preferences = $this->deepSeek->sanitizeForPrompt($input['preferences'] ?? null, 300);
        $categories = array_values(array_intersect(
            array_map('strtolower', $input['categories'] ?? []),
            self::VALID_CATEGORIES
        ));
        $budget = isset($input['budget']) && is_numeric($input['budget']) ? max(0, (int) $input['budget']) : null;
        $useFavorites = (bool) ($input['use_favorites'] ?? false);

        $favoriteIds = $user->favorites()->pluck('destination_id')->all();
        $candidateLimit = max(40, min(60, $days * $destinationsPerDay * 2));
        $combinedIntentText = trim($location.' '.$preferences);
        $excludedTerms = $this->extractExcludedTerms($combinedIntentText);
        $preferenceKeywords = $this->extractPreferenceKeywords($combinedIntentText);
        $targetRegions = $this->extractTargetRegions($location, $preferences);

        $candidates = $this->selectCandidateDestinations(
            location: $location,
            targetRegions: $targetRegions,
            categories: $categories,
            favoriteIds: $useFavorites ? $favoriteIds : [],
            limit: $candidateLimit,
            excludedTerms: $excludedTerms,
            preferenceKeywords: $preferenceKeywords,
        );

        // Integrasi OpenStreetMap: cari kandidat live dengan kueri bersih (kata kunci + wilayah bersih)
        $osmCandidates = $this->fetchOsmItineraryCandidates(
            targetRegions: $targetRegions,
            categories: $categories,
            preferenceKeywords: $preferenceKeywords,
            excludedTerms: $excludedTerms,
            existingCandidates: $candidates,
            targetCount: $days * $destinationsPerDay,
        );

        $catalogPayload = $candidates->map(fn (Destination $dest): array => [
            'id' => (string) $dest->id,
            'source' => 'catalog',
            'name' => $dest->name,
            'location' => $dest->location_name,
            'category' => $dest->category,
            'description' => Str::limit($this->deepSeek->sanitizeForPrompt($dest->description, 140), 130),
            'price_estimate' => (int) ($dest->price_estimate ?? 0),
            'opening_hours' => $dest->opening_hours,
            'latitude' => (float) $dest->latitude,
            'longitude' => (float) $dest->longitude,
            'is_favorite' => in_array($dest->id, $favoriteIds, true),
        ])->values()->all();

        foreach ($osmCandidates as $osmKey => $osmPlace) {
            $catalogPayload[] = [
                'id' => $osmKey,
                'source' => 'openstreetmap',
                'name' => $osmPlace['name'],
                'location' => $osmPlace['location_name'],
                'category' => $osmPlace['category'],
                'description' => Str::limit($osmPlace['display_name'], 130),
                'price_estimate' => 0,
                'opening_hours' => null,
                'latitude' => $osmPlace['latitude'],
                'longitude' => $osmPlace['longitude'],
                'is_favorite' => false,
            ];
        }

        $targetTotal = $days * $destinationsPerDay;

        $systemPrompt = <<<PROMPT
Anda adalah perencana perjalanan wisata Indonesia (Trippin Assistant) yang sangat akurat dan mengenal tempat wisata serta kuliner terkenal di Indonesia.
Tugas Anda menyusun rencana perjalanan multi-hari yang 100% relevan dengan tujuan, wilayah, kategori, budget, dan preferensi pengguna.

Aturan ketat:
1. Selalu jawab dalam format JSON object yang valid dalam Bahasa Indonesia.
2. Untuk setiap item destinasi, Anda memiliki DUA pilihan:
   a) Memilih kandidat yang BENAR-BENAR COCOK dari daftar "katalog_destinasi" dengan mengisi "destination_id" (angka string seperti "12" atau "osm:0") dan "new_place": null.
   b) Jika kandidat yang cocok di daftar belum mencukupi atau tidak relevan dengan permintaan spesifik pengguna (mis. seafood di Denpasar & Badung, kafe estetik di Bandung, kuliner halal di Jogja, wisata keluarga di Batu), isi "destination_id": null dan usulkan tempat NYATA & TERKENAL di Indonesia pada field "new_place" (tempat yang benar-benar ada di OpenStreetMap agar koordinatnya terverifikasi).
3. DILARANG KERAS memasukkan tempat yang tidak relevan dengan permintaan (contoh: jangan pernah masukkan warung rujak, mall seperti Living World, minimarket, atau babi guling ketika pengguna meminta wisata kuliner seafood!).
4. Jangan duplikasi tempat yang sama di seluruh hari.
5. Buat jadwal untuk {$days} hari dengan TEPAT {$destinationsPerDay} destinasi per hari (total {$targetTotal} destinasi) sesuai wilayah yang diminta, dan kelompokkan lokasi berdekatan di hari yang sama.
6. Field "category" pada "new_place" WAJIB salah satu dari: "pantai", "gunung", "budaya", "kuliner", "lainnya".
7. Gunakan "budget_category" hanya dari: "tiket", "transport", "akomodasi", "kuliner", "lainnya".

Contoh skema JSON wajib:
{
  "title": "Wisata Kuliner Seafood Denpasar & Badung 1 Hari",
  "days": [
    {
      "day_number": 1,
      "items": [
        {
          "destination_id": "12",
          "new_place": null,
          "notes": "Datang pagi untuk menikmati sup ikan segar.",
          "custom_budget": 100000,
          "budget_category": "kuliner"
        },
        {
          "destination_id": null,
          "new_place": {
            "name": "Menega Cafe Jimbaran",
            "search_query": "Menega Cafe Jimbaran Bali",
            "location_name": "Jimbaran, Badung, Bali",
            "category": "kuliner",
            "description": "Restoran seafood tepi pantai ikonik di Jimbaran yang terkenal dengan ikan bakar bumbu khas Bali dan panorama matahari terbenam.",
            "opening_hours": "11.00 - 22.00 WITA",
            "price_estimate": 150000
          },
          "notes": "Makan malam seafood bakar sambil menikmati sunset Jimbaran.",
          "custom_budget": 200000,
          "budget_category": "kuliner"
        }
      ]
    }
  ],
  "expenses": [
    {
      "day_number": 1,
      "category": "transport",
      "title": "Sewa kendaraan & parkir harian",
      "amount": 250000
    }
  ]
}
PROMPT;

        $userPrompt = json_encode([
            'permintaan_pengguna' => [
                'tujuan_kota' => $location !== '' ? $location : 'Bebas (pilih yang sejalur)',
                'wilayah_terdeteksi' => $targetRegions,
                'jumlah_hari' => $days,
                'destinasi_per_hari' => $destinationsPerDay,
                'kategori_minat' => $categories !== [] ? $categories : ['semua'],
                'topik_spesifik' => $preferenceKeywords,
                'target_budget_rupiah' => $budget,
                'prioritaskan_favorit' => $useFavorites,
                'catatan_tambahan' => $preferences !== '' ? $preferences : 'Tidak ada',
                'larangan_otomatis' => $excludedTerms,
            ],
            'katalog_destinasi' => $catalogPayload,
        ], JSON_UNESCAPED_UNICODE);

        $result = $this->deepSeek->chatJson($systemPrompt, (string) $userPrompt, [
            'max_tokens' => 3000,
            'temperature' => 0.35,
        ]);

        $allowedById = $candidates->keyBy('id');
        $validBudgetCategories = array_keys(ItineraryItem::BUDGET_CATEGORIES);

        $title = $this->deepSeek->sanitizeForPrompt(
            is_string($result['title'] ?? null) ? $result['title'] : null,
            180
        );
        if ($title === '') {
            $title = $location !== ''
                ? "Rencana Wisata {$location} {$days} Hari"
                : "Rencana Liburan {$days} Hari";
        }

        $startDate = null;
        $endDate = null;
        if (! empty($input['start_date'])) {
            $startDate = Carbon::parse((string) $input['start_date'])->startOfDay();
            $endDate = $startDate->copy()->addDays($days - 1);
        }

        $usedKeys = [];
        $usedNames = [];
        $countPerDay = [];
        $normalizedItems = [];

        $rawDays = is_array($result['days'] ?? null) ? $result['days'] : [];
        foreach ($rawDays as $dayEntry) {
            if (! is_array($dayEntry)) {
                continue;
            }

            $dayNumber = max(1, min($days, (int) ($dayEntry['day_number'] ?? 1)));
            $rawItems = is_array($dayEntry['items'] ?? null) ? $dayEntry['items'] : [];
            $countPerDay[$dayNumber] = $countPerDay[$dayNumber] ?? 0;

            foreach ($rawItems as $itemEntry) {
                if (! is_array($itemEntry)) {
                    continue;
                }

                if ($countPerDay[$dayNumber] >= $destinationsPerDay) {
                    break;
                }

                $rawDestRef = trim((string) ($itemEntry['destination_id'] ?? ''));
                $rawNewPlace = is_array($itemEntry['new_place'] ?? null) ? $itemEntry['new_place'] : null;

                $localDestination = null;
                $osmPlace = null;
                $dedupeKey = '';
                $candidateNameLower = '';

                if ($rawDestRef !== '' && str_starts_with($rawDestRef, 'osm:') && isset($osmCandidates[$rawDestRef])) {
                    $candidatePlace = $osmCandidates[$rawDestRef];
                    $candidateText = $candidatePlace['name'].' '.$candidatePlace['display_name'];

                    if (! $this->isValidItineraryCandidate($candidatePlace['name'], $candidateText, $candidatePlace['category'], $categories, $preferenceKeywords, $excludedTerms)) {
                        continue;
                    }

                    $osmPlace = $candidatePlace;
                    $dedupeKey = $rawDestRef;
                    $candidateNameLower = Str::lower($candidatePlace['name']);
                } elseif ($rawDestRef !== '' && ctype_digit($rawDestRef) && $allowedById->has((int) $rawDestRef)) {
                    /** @var Destination $candidateDest */
                    $candidateDest = $allowedById->get((int) $rawDestRef);
                    $candidateText = $candidateDest->name.' '.$candidateDest->description;

                    if (! $this->isValidItineraryCandidate($candidateDest->name, $candidateText, $candidateDest->category, $categories, $preferenceKeywords, $excludedTerms)) {
                        continue;
                    }

                    $localDestination = $candidateDest;
                    $dedupeKey = $rawDestRef;
                    $candidateNameLower = Str::lower($candidateDest->name);
                } elseif ($rawNewPlace !== null) {
                    $resolvedPlace = $this->resolveProposedNewPlace($rawNewPlace, $targetRegions, $categories, $preferenceKeywords, $excludedTerms);
                    if ($resolvedPlace === null) {
                        continue;
                    }

                    if ($resolvedPlace['existing_destination'] instanceof Destination) {
                        $localDestination = $resolvedPlace['existing_destination'];
                        $dedupeKey = (string) $localDestination->id;
                        $candidateNameLower = Str::lower($localDestination->name);
                    } else {
                        $osmPlace = $resolvedPlace['osm_place'];
                        $dedupeKey = 'new:'.Str::slug($osmPlace['name']);
                        $candidateNameLower = Str::lower($osmPlace['name']);
                    }
                } else {
                    continue;
                }

                if (in_array($dedupeKey, $usedKeys, true) || in_array($candidateNameLower, $usedNames, true)) {
                    continue;
                }

                $usedKeys[] = $dedupeKey;
                $usedNames[] = $candidateNameLower;
                $countPerDay[$dayNumber]++;

                $itemCategory = is_string($itemEntry['budget_category'] ?? null)
                    ? strtolower(trim($itemEntry['budget_category']))
                    : ($categories[0] ?? 'tiket');
                if (! in_array($itemCategory, $validBudgetCategories, true)) {
                    $itemCategory = in_array('kuliner', $categories, true) ? 'kuliner' : 'tiket';
                }

                $customBudget = isset($itemEntry['custom_budget']) && is_numeric($itemEntry['custom_budget'])
                    ? max(0, (int) $itemEntry['custom_budget'])
                    : (int) ($localDestination?->price_estimate ?? ($osmPlace['price_estimate'] ?? 0));

                $notes = $this->deepSeek->sanitizeForPrompt(
                    is_string($itemEntry['notes'] ?? null) ? $itemEntry['notes'] : null,
                    500
                );

                $normalizedItems[] = [
                    'destination_id' => $localDestination?->id,
                    'osm_place' => $osmPlace,
                    'day_number' => $dayNumber,
                    'order_in_day' => $countPerDay[$dayNumber],
                    'custom_budget' => $customBudget,
                    'budget_category' => $itemCategory,
                    'notes' => $notes !== '' ? $notes : null,
                ];
            }
        }

        if ($normalizedItems === []) {
            throw new RuntimeException('Trippin Assistant belum menemukan lokasi terverifikasi yang sesuai preferensi Anda. Coba sebutkan nama kota atau preferensi yang lebih umum.');
        }

        $normalizedExpenses = [];
        $rawExpenses = is_array($result['expenses'] ?? null) ? $result['expenses'] : [];
        foreach (array_slice($rawExpenses, 0, 12) as $expEntry) {
            if (! is_array($expEntry)) {
                continue;
            }

            $expTitle = $this->deepSeek->sanitizeForPrompt(
                is_string($expEntry['title'] ?? null) ? $expEntry['title'] : null,
                150
            );
            $expAmount = isset($expEntry['amount']) && is_numeric($expEntry['amount'])
                ? max(0, (int) $expEntry['amount'])
                : 0;

            if ($expTitle === '' || $expAmount <= 0) {
                continue;
            }

            $expCategory = is_string($expEntry['category'] ?? null)
                ? strtolower(trim($expEntry['category']))
                : 'lainnya';
            if (! in_array($expCategory, $validBudgetCategories, true)) {
                $expCategory = 'lainnya';
            }

            $normalizedExpenses[] = [
                'day_number' => max(1, min($days, (int) ($expEntry['day_number'] ?? 1))),
                'category' => $expCategory,
                'title' => $expTitle,
                'amount' => $expAmount,
            ];
        }

        $itinerary = DB::transaction(function () use ($user, $title, $startDate, $endDate, $normalizedItems, $normalizedExpenses): Itinerary {
            $itinerary = Itinerary::create([
                'user_id' => $user->id,
                'title' => $title,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]);

            foreach ($normalizedItems as $itemData) {
                $destinationId = $itemData['destination_id'];
                $osmPlace = $itemData['osm_place'] ?? null;

                if ($destinationId === null && is_array($osmPlace)) {
                    $imported = $this->mapsService->findOrCreateFromMap([
                        'name' => $osmPlace['name'],
                        'location_name' => $osmPlace['location_name'],
                        'latitude' => $osmPlace['latitude'],
                        'longitude' => $osmPlace['longitude'],
                        'category' => $osmPlace['category'],
                        'price_estimate' => $osmPlace['price_estimate'] ?? ($itemData['custom_budget'] > 0 ? $itemData['custom_budget'] : 25000),
                        'opening_hours' => $osmPlace['opening_hours'] ?? '09.00 - 21.00 WITA',
                        'description' => $osmPlace['description'] ?? $osmPlace['display_name'],
                    ], $user->id);
                    $destinationId = $imported->id;
                }

                if ($destinationId === null) {
                    continue;
                }

                ItineraryItem::create([
                    'itinerary_id' => $itinerary->id,
                    'destination_id' => $destinationId,
                    'day_number' => $itemData['day_number'],
                    'order_in_day' => $itemData['order_in_day'],
                    'custom_budget' => $itemData['custom_budget'],
                    'budget_category' => $itemData['budget_category'],
                    'notes' => $itemData['notes'],
                ]);
            }

            foreach ($normalizedExpenses as $expenseData) {
                ItineraryExpense::create(array_merge($expenseData, [
                    'itinerary_id' => $itinerary->id,
                ]));
            }

            return $itinerary;
        });

        $this->optimizeAndCalculateTravelTimes($itinerary);

        return $itinerary->fresh(['items.destination', 'expenses']);
    }

    /**
     * Fitur 2: AI Trip Assistant (Analisis Jadwal, Cuaca, Budget & Smart Packing List).
     *
     * @return array{
     *     schedule_score: int,
     *     schedule_status: string,
     *     summary: string,
     *     schedule_tips: list<string>,
     *     weather_advice: list<string>,
     *     budget_tips: list<string>,
     *     packing_list: list<string>,
     *     analyzed_at: string,
     *     cached: bool
     * }
     *
     * @throws RuntimeException
     */
    public function analyzeItinerary(Itinerary $itinerary, bool $forceRefresh = false): array
    {
        $cacheKey = $this->itineraryAnalysisCacheKey($itinerary->id);

        if (! $forceRefresh) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                $cached['cached'] = true;

                return $cached;
            }
        }

        $itinerary->load(['items.destination', 'expenses']);

        if ($itinerary->items->isEmpty()) {
            throw new RuntimeException('Tambahkan minimal satu destinasi terlebih dahulu sebelum menjalankan analisis Trippin Assistant.');
        }

        $daysContext = [];
        $totalBudget = 0;

        foreach ($itinerary->items->groupBy('day_number') as $dayNumber => $items) {
            $dayDate = $itinerary->start_date
                ? $itinerary->start_date->copy()->addDays((int) $dayNumber - 1)->toDateString()
                : null;

            $stops = [];
            $dayDistanceKm = 0.0;
            $previousDest = null;

            foreach ($items->sortBy('order_in_day') as $item) {
                $dest = $item->destination;
                if (! $dest) {
                    continue;
                }

                $itemBudget = $item->effective_budget;
                $totalBudget += $itemBudget;

                if ($previousDest && $previousDest->latitude !== null && $dest->latitude !== null) {
                    $dayDistanceKm += $this->mapsService->calculateDistance(
                        (float) $previousDest->latitude,
                        (float) $previousDest->longitude,
                        (float) $dest->latitude,
                        (float) $dest->longitude
                    );
                }

                $stops[] = [
                    'name' => $dest->name,
                    'location' => $dest->location_name,
                    'category' => $dest->category,
                    'budget_rp' => $itemBudget,
                    'notes' => $item->notes,
                ];

                $previousDest = $dest;
            }

            $weatherSummary = null;
            $firstDest = $items->first()?->destination;
            if ($firstDest && $firstDest->latitude !== null && $firstDest->longitude !== null) {
                $weather = $this->weatherService->getWeatherForDate(
                    (float) $firstDest->latitude,
                    (float) $firstDest->longitude,
                    $dayDate
                );
                if (($weather['available'] ?? false) === true) {
                    $weatherSummary = [
                        'condition' => $weather['condition'] ?? $weather['description'] ?? 'Tidak diketahui',
                        'temperature' => $weather['temperature'] ?? $weather['temperature_max'] ?? null,
                        'rain_probability' => $weather['precipitation_probability'] ?? null,
                    ];
                }
            }

            $daysContext[] = [
                'day_number' => (int) $dayNumber,
                'date' => $dayDate,
                'total_stops' => count($stops),
                'estimated_distance_km' => round($dayDistanceKm, 1),
                'weather' => $weatherSummary,
                'stops' => $stops,
            ];
        }

        $expensesContext = $itinerary->expenses->map(function (ItineraryExpense $expense) use (&$totalBudget): array {
            $totalBudget += (int) $expense->amount;

            return [
                'day_number' => $expense->day_number,
                'category' => $expense->category,
                'title' => $expense->title,
                'amount_rp' => (int) $expense->amount,
            ];
        })->values()->all();

        $systemPrompt = <<<'PROMPT'
Anda adalah asisten perjalanan profesional untuk aplikasi Tripin.
Evaluasi rencana perjalanan pengguna berdasarkan kepadatan jadwal, jarak harian, kondisi cuaca, dan rincian anggaran.
Jawab HANYA dalam format JSON object yang valid menggunakan Bahasa Indonesia yang praktis, spesifik, dan ringkas.

Skema JSON wajib:
{
  "schedule_score": 85,
  "schedule_status": "Ideal",
  "summary": "Ringkasan evaluasi 2 kalimat tentang rencana perjalanan ini.",
  "schedule_tips": ["Saran jadwal 1", "Saran jadwal 2"],
  "weather_advice": ["Saran cuaca 1", "Saran cuaca 2"],
  "budget_tips": ["Tips hemat budget 1", "Tips hemat budget 2"],
  "packing_list": ["Sunblock SPF 50", "Jaket tipis tahan angin", "Payung lipat"]
}

Nilai schedule_status wajib salah satu dari: "Ideal", "Santai", "Cukup Padat", "Terlalu Padat".
PROMPT;

        $userPrompt = json_encode([
            'judul_itinerary' => $itinerary->title,
            'tanggal_mulai' => $itinerary->start_date?->toDateString(),
            'tanggal_selesai' => $itinerary->end_date?->toDateString(),
            'total_estimasi_budget_rp' => $totalBudget,
            'jadwal_harian' => $daysContext,
            'pengeluaran_tambahan' => $expensesContext,
        ], JSON_UNESCAPED_UNICODE);

        $raw = $this->deepSeek->chatJson($systemPrompt, (string) $userPrompt, [
            'max_tokens' => 1600,
            'temperature' => 0.4,
        ]);

        $validStatuses = ['Ideal', 'Santai', 'Cukup Padat', 'Terlalu Padat'];
        $status = is_string($raw['schedule_status'] ?? null) ? trim($raw['schedule_status']) : 'Ideal';
        if (! in_array($status, $validStatuses, true)) {
            $status = 'Ideal';
        }

        $analysis = [
            'schedule_score' => max(1, min(100, (int) ($raw['schedule_score'] ?? 80))),
            'schedule_status' => $status,
            'summary' => $this->deepSeek->sanitizeForPrompt(
                is_string($raw['summary'] ?? null) ? $raw['summary'] : 'Rencana perjalanan Anda siap dijalankan dengan beberapa penyesuaian ringan.',
                600
            ),
            'schedule_tips' => $this->normalizeStringList($raw['schedule_tips'] ?? [], 5),
            'weather_advice' => $this->normalizeStringList($raw['weather_advice'] ?? [], 5),
            'budget_tips' => $this->normalizeStringList($raw['budget_tips'] ?? [], 5),
            'packing_list' => $this->normalizeStringList($raw['packing_list'] ?? [], 10),
            'analyzed_at' => now()->format('d M Y, H:i'),
            'cached' => false,
        ];

        Cache::put($cacheKey, $analysis, now()->addHours(12));

        return $analysis;
    }

    /**
     * Fitur 3: Smart Search Bahasa Natural pada Katalog Destinasi.
     *
     * @return array{
     *     query: string,
     *     summary: string,
     *     filters: array{category: ?string, location: ?string, max_price: ?int, keywords: list<string>},
     *     destinations: list<array<string, mixed>>
     * }
     *
     * @throws RuntimeException
     */
    public function smartSearch(string $naturalQuery): array
    {
        $cleanQuery = $this->deepSeek->sanitizeForPrompt($naturalQuery, 250);
        if ($cleanQuery === '') {
            throw new RuntimeException('Masukkan deskripsi pencarian wisata terlebih dahulu.');
        }

        $targetRegions = $this->extractTargetRegions($cleanQuery, '');
        $preferenceKeywords = $this->extractPreferenceKeywords($cleanQuery);
        $excludedTerms = $this->extractExcludedTerms($cleanQuery);
        $asksForMall = $this->containsAnyTerm($cleanQuery, ['mall', 'plaza', 'belanja', 'shopping']);

        $catalog = Destination::query()
            ->with(['reviews'])
            ->latest()
            ->take(100)
            ->get()
            ->reject(fn (Destination $dest): bool => $this->isNoisyPoiName($dest->name)
                || ($excludedTerms !== [] && $this->containsAnyTerm($dest->name.' '.$dest->description, $excludedTerms))
                || (! $asksForMall && $this->isMallOrRetailVenue($dest->name)))
            ->values();

        $catalogSnapshot = $catalog->map(fn (Destination $dest): array => [
            'id' => $dest->id,
            'name' => $dest->name,
            'category' => $dest->category,
            'location' => $dest->location_name,
            'price' => $dest->price_estimate,
            'rating' => $dest->average_rating,
            'info' => Str::limit($this->deepSeek->sanitizeForPrompt($dest->description, 150), 140),
        ])->values()->all();

        $systemPrompt = <<<'PROMPT'
Anda adalah mesin pencari wisata semantik Indonesia untuk Trippin Assistant yang terintegrasi dengan katalog lokal dan OpenStreetMap.
Tugas Anda:
1. Pahami maksud pencarian bahasa natural pengguna termasuk jenis tempat/topik spesifik (mis. "hotel", "penginapan", "resort", "seafood", "kafe", "pantai", "gunung", "kuliner halal"), suasana, perkiraan harga, dan alias wilayah Indonesia (Jogja = Yogyakarta/Sleman/Bantul, Bali Selatan = Badung/Kuta/Uluwatu, Jatim = Jawa Timur/Malang/Bromo, dll.).
2. Pilih dan urutkan HINGGA 9 destinasi paling relevan HANYA dari daftar katalog lokal yang diberikan pada field "matches".
3. ATURAN KETAT AKURASI: JANGAN PERNAH memasukkan pantai, gunung, candi, mall, warung rujak, atau babi guling yang tidak sesuai topik pengguna (mis. saat mencari hotel/seafood/kafe). Biarkan "matches": [] bila katalog lokal tidak punya padanan yang benar-benar cocok.
4. Jika katalog lokal memiliki kurang dari 4 hasil yang benar-benar cocok, usulkan 3-6 tempat NYATA & TERKENAL di Indonesia pada field "suggested_places" (tempat yang eksis di OpenStreetMap agar koordinatnya terverifikasi).
5. Isi juga "osm_query" dengan kueri OpenStreetMap yang bersih dan ringkas (contoh: "seafood Jimbaran Bali", "hotel Denpasar Bali").
6. Kategori valid HANYA: "pantai", "gunung", "budaya", "kuliner", "lainnya", atau null.
7. Selalu jawab dalam format JSON object yang valid dalam Bahasa Indonesia.

Skema JSON wajib:
{
  "category": "kuliner",
  "location": "Denpasar & Badung, Bali",
  "max_price": 150000,
  "strict_topic": "seafood",
  "osm_query": "seafood Jimbaran Bali",
  "keywords": ["seafood", "ikan bakar"],
  "summary": "Menampilkan rekomendasi restoran seafood terbaik di Denpasar dan Badung.",
  "matches": [
    {
      "destination_id": 12,
      "reason": "Restoran seafood populer di Badung dengan harga terjangkau."
    }
  ],
  "suggested_places": [
    {
      "name": "Warung Mak Beng Sanur",
      "search_query": "Warung Mak Beng Sanur Denpasar",
      "location_name": "Denpasar, Bali",
      "category": "kuliner",
      "description": "Warung legendaris di Sanur yang terkenal dengan sup kepala ikan dan ikan goreng sambal khas Bali.",
      "price_estimate": 55000,
      "reason": "Kuliner ikan legendaris di Denpasar."
    }
  ]
}
PROMPT;

        $userPrompt = json_encode([
            'pencarian_pengguna' => $cleanQuery,
            'wilayah_terdeteksi' => $targetRegions,
            'topik_spesifik' => $preferenceKeywords,
            'larangan_otomatis' => $excludedTerms,
            'katalog_destinasi' => $catalogSnapshot,
        ], JSON_UNESCAPED_UNICODE);

        $parsed = $this->deepSeek->chatJson($systemPrompt, (string) $userPrompt, [
            'max_tokens' => 1600,
            'temperature' => 0.15,
        ]);

        $category = is_string($parsed['category'] ?? null) ? strtolower(trim($parsed['category'])) : null;
        if ($category !== null && ! in_array($category, self::VALID_CATEGORIES, true)) {
            $category = null;
        }

        $location = is_string($parsed['location'] ?? null)
            ? $this->deepSeek->sanitizeForPrompt($parsed['location'], 80)
            : null;
        if ($location === '') {
            $location = null;
        }

        $maxPrice = isset($parsed['max_price']) && is_numeric($parsed['max_price']) && (int) $parsed['max_price'] > 0
            ? (int) $parsed['max_price']
            : null;

        $strictTopic = is_string($parsed['strict_topic'] ?? null)
            ? Str::lower($this->deepSeek->sanitizeForPrompt($parsed['strict_topic'], 60))
            : null;
        if ($strictTopic === '') {
            $strictTopic = null;
        }

        $osmQuery = is_string($parsed['osm_query'] ?? null)
            ? $this->deepSeek->sanitizeForPrompt($parsed['osm_query'], 120)
            : '';
        if ($osmQuery === '') {
            $cleanRegionForOsm = $targetRegions[0] ?? ($location ?? '');
            $osmQuery = trim(($strictTopic ?? ($preferenceKeywords[0] ?? $cleanQuery)).' '.$cleanRegionForOsm);
        }

        $keywords = $this->normalizeStringList($parsed['keywords'] ?? [], 4);
        $summary = $this->deepSeek->sanitizeForPrompt(
            is_string($parsed['summary'] ?? null) ? $parsed['summary'] : "Hasil pencarian cerdas untuk: {$cleanQuery}",
            300
        );

        $isLodgingQuery = $this->isLodgingIntent($cleanQuery.' '.($strictTopic ?? ''));

        $catalogById = $catalog->keyBy('id');
        $selectedEntries = [];
        $seenIds = [];
        $seenNames = [];

        foreach (is_array($parsed['matches'] ?? null) ? $parsed['matches'] : [] as $match) {
            if (! is_array($match)) {
                continue;
            }

            $destId = (int) ($match['destination_id'] ?? 0);
            if (! $catalogById->has($destId) || in_array($destId, $seenIds, true)) {
                continue;
            }

            /** @var Destination $dest */
            $dest = $catalogById->get($destId);
            if ($this->violatesSearchIntent($dest, $isLodgingQuery, $strictTopic, $excludedTerms)) {
                continue;
            }

            $seenIds[] = $destId;
            $seenNames[] = Str::lower($dest->name);
            $selectedEntries[] = [
                'source' => 'local',
                'destination' => $dest,
                'reason' => $this->deepSeek->sanitizeForPrompt(
                    is_string($match['reason'] ?? null) ? $match['reason'] : null,
                    160
                ),
            ];

            if (count($selectedEntries) >= 9) {
                break;
            }
        }

        // Lengkapi dari filter terstruktur HANYA jika tetap menjaga topik spesifik pengguna (tidak mengembalikan pantai untuk pencarian hotel).
        if (count($selectedEntries) < 6) {
            $topicFilterKeywords = $strictTopic !== null && ! in_array($strictTopic, self::VALID_CATEGORIES, true)
                ? [$strictTopic]
                : $keywords;

            $fallbackMatches = $this->queryDestinationsWithFilters($category, $location, $maxPrice, $topicFilterKeywords);

            if ($fallbackMatches->isEmpty() && ! $isLodgingQuery && $strictTopic === null && $keywords !== []) {
                $fallbackMatches = $this->queryDestinationsWithFilters($category, $location, $maxPrice, []);
            }
            if ($fallbackMatches->isEmpty() && ! $isLodgingQuery && $strictTopic === null && $maxPrice !== null) {
                $fallbackMatches = $this->queryDestinationsWithFilters($category, $location, null, []);
            }
            if ($fallbackMatches->isEmpty() && ! $isLodgingQuery && $category !== null && $strictTopic === null && $selectedEntries === []) {
                $fallbackMatches = $this->queryDestinationsWithFilters($category, null, null, []);
            }

            foreach ($fallbackMatches as $dest) {
                if (in_array($dest->id, $seenIds, true)) {
                    continue;
                }
                if ($this->violatesSearchIntent($dest, $isLodgingQuery, $strictTopic, $excludedTerms)) {
                    continue;
                }
                if (! $asksForMall && $this->isMallOrRetailVenue($dest->name)) {
                    continue;
                }

                $seenIds[] = $dest->id;
                $seenNames[] = Str::lower($dest->name);
                $selectedEntries[] = [
                    'source' => 'local',
                    'destination' => $dest,
                    'reason' => null,
                ];

                if (count($selectedEntries) >= 9) {
                    break;
                }
            }
        }

        // Verifikasi & geocode usulan tempat nyata (suggested_places) ke OpenStreetMap agar akurat & tampil di Leaflet.js
        $osmAdded = 0;
        $requestedCategoriesForSearch = $category !== null && ! $isLodgingQuery ? [$category] : [];
        $effectiveTopics = array_values(array_unique(array_filter(array_merge(
            $preferenceKeywords,
            $strictTopic !== null && ! in_array($strictTopic, self::VALID_CATEGORIES, true) ? [$strictTopic] : []
        ))));

        foreach (is_array($parsed['suggested_places'] ?? null) ? array_slice($parsed['suggested_places'], 0, 6) : [] as $suggested) {
            if (count($selectedEntries) >= 9 || ! is_array($suggested)) {
                break;
            }

            $resolved = $this->resolveProposedNewPlace(
                rawNewPlace: $suggested,
                targetRegions: $targetRegions,
                requestedCategories: $requestedCategoriesForSearch,
                preferenceKeywords: $effectiveTopics,
                excludedTerms: $excludedTerms,
            );

            if ($resolved === null) {
                continue;
            }

            $reason = $this->deepSeek->sanitizeForPrompt(
                is_string($suggested['reason'] ?? null) ? $suggested['reason'] : null,
                160
            );

            if ($resolved['existing_destination'] instanceof Destination) {
                $existingDest = $resolved['existing_destination'];
                if (in_array($existingDest->id, $seenIds, true) || in_array(Str::lower($existingDest->name), $seenNames, true)) {
                    continue;
                }

                $seenIds[] = $existingDest->id;
                $seenNames[] = Str::lower($existingDest->name);
                $selectedEntries[] = [
                    'source' => 'local',
                    'destination' => $existingDest,
                    'reason' => $reason !== '' ? $reason : null,
                ];
            } elseif (is_array($resolved['osm_place'])) {
                $place = $resolved['osm_place'];
                $lowerName = Str::lower($place['name']);
                if (in_array($lowerName, $seenNames, true)) {
                    continue;
                }

                $seenNames[] = $lowerName;
                $osmAdded++;
                $selectedEntries[] = [
                    'source' => 'map',
                    'place' => $place,
                    'reason' => $reason !== '' ? $reason : 'Lokasi terverifikasi OpenStreetMap sesuai pencarian Anda.',
                ];
            }
        }

        // Integrasi live OpenStreetMap tambahan jika hasil masih sedikit atau kosong
        if (count($selectedEntries) < 6 && mb_strlen($osmQuery) >= 2) {
            $osmPlaces = $this->mapsService->searchPlaces($osmQuery, 8);
            foreach ($osmPlaces as $place) {
                if (count($selectedEntries) >= 9) {
                    break;
                }

                if (
                    $this->isNoisyPoiName($place['name'])
                    || (! $asksForMall && $this->isMallOrRetailVenue($place['name']))
                    || $this->containsAnyTerm($place['name'].' '.$place['display_name'], $excludedTerms)
                ) {
                    continue;
                }

                $lowerName = Str::lower($place['name']);
                if (in_array($lowerName, $seenNames, true)) {
                    continue;
                }

                // Hindari duplikasi dengan destinasi lokal yang sudah masuk
                $isDuplicate = false;
                foreach ($selectedEntries as $entry) {
                    if ($entry['source'] === 'local') {
                        /** @var Destination $local */
                        $local = $entry['destination'];
                        if (abs((float) $local->latitude - $place['latitude']) < 0.002
                            && abs((float) $local->longitude - $place['longitude']) < 0.002
                        ) {
                            $isDuplicate = true;
                            break;
                        }
                    }
                }

                if ($isDuplicate) {
                    continue;
                }

                $seenNames[] = $lowerName;
                $osmAdded++;
                $selectedEntries[] = [
                    'source' => 'map',
                    'place' => $place,
                    'reason' => 'Lokasi langsung dari peta OpenStreetMap sesuai pencarian Anda.',
                ];
            }
        }

        if ($osmAdded > 0 && count($selectedEntries) === $osmAdded) {
            $summary = "Menampilkan {$osmAdded} hasil langsung dari peta OpenStreetMap untuk \"{$cleanQuery}\". Klik kartu atau pin peta untuk menyimpan dan membuka detail.";
        }

        $formatted = array_map(function (array $entry): array {
            if ($entry['source'] === 'map') {
                $place = $entry['place'];

                return [
                    'id' => null,
                    'slug' => null,
                    'source' => 'map',
                    'source_label' => 'OpenStreetMap',
                    'name' => $place['name'],
                    'category' => $place['category'],
                    'location_name' => $place['location_name'],
                    'latitude' => (float) $place['latitude'],
                    'longitude' => (float) $place['longitude'],
                    'price_estimate' => $place['price_estimate'] ?? null,
                    'average_rating' => 0,
                    'description' => Str::limit((string) ($place['description'] ?? $place['display_name']), 120),
                    'match_reason' => $entry['reason'],
                    'cover_image_url' => null,
                    'url' => null,
                    'raw_map_data' => $place,
                ];
            }

            /** @var Destination $dest */
            $dest = $entry['destination'];

            return [
                'id' => $dest->id,
                'slug' => $dest->slug,
                'source' => 'local',
                'source_label' => 'Katalog Tripin',
                'name' => $dest->name,
                'category' => $dest->category,
                'location_name' => $dest->location_name,
                'latitude' => (float) $dest->latitude,
                'longitude' => (float) $dest->longitude,
                'price_estimate' => $dest->price_estimate,
                'average_rating' => $dest->average_rating,
                'description' => Str::limit($dest->description, 120),
                'match_reason' => $entry['reason'] !== '' ? $entry['reason'] : null,
                'cover_image_url' => $dest->cover_image ? asset('storage/'.$dest->cover_image) : null,
                'url' => route('destinations.show', $dest),
                'raw_map_data' => null,
            ];
        }, $selectedEntries);

        return [
            'query' => $cleanQuery,
            'summary' => $summary,
            'filters' => [
                'category' => $category,
                'location' => $location,
                'max_price' => $maxPrice,
                'keywords' => $keywords,
            ],
            'destinations' => $formatted,
        ];
    }

    /**
     * Fitur 4: AI Review Summary pada halaman detail destinasi (di-cache 6 jam).
     *
     * @return array{
     *     available: bool,
     *     review_count: int,
     *     headline: string,
     *     pros: list<string>,
     *     cons: list<string>,
     *     tips: list<string>,
     *     cached: bool
     * }
     *
     * @throws RuntimeException
     */
    public function summarizeDestinationReviews(Destination $destination): array
    {
        $reviews = $destination->reviews()
            ->whereNotNull('comment')
            ->where('comment', '!=', '')
            ->latest()
            ->take(25)
            ->get(['rating', 'comment']);

        if ($reviews->count() < 2) {
            return [
                'available' => false,
                'review_count' => $reviews->count(),
                'headline' => 'Belum cukup ulasan berkomen untuk diringkas Trippin Assistant (minimal 2 ulasan).',
                'pros' => [],
                'cons' => [],
                'tips' => [],
                'cached' => false,
            ];
        }

        $cacheKey = $this->reviewSummaryCacheKey($destination->id);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            $cached['cached'] = true;

            return $cached;
        }

        $systemPrompt = <<<'PROMPT'
Anda adalah analis ulasan wisata untuk aplikasi Tripin.
Ringkas kumpulan ulasan pengunjung secara objektif dalam Bahasa Indonesia ke format JSON object yang valid.

Skema JSON wajib:
{
  "headline": "Ringkasan singkat sentimen pengunjung dalam 1 kalimat.",
  "pros": ["Poin kelebihan 1", "Poin kelebihan 2"],
  "cons": ["Hal yang perlu diperhatikan 1"],
  "tips": ["Tips berkunjung praktis 1", "Tips berkunjung praktis 2"]
}
PROMPT;

        $reviewsPayload = $reviews->map(fn (Review $r): array => [
            'rating' => $r->rating,
            'comment' => $this->deepSeek->sanitizeForPrompt($r->comment, 350),
        ])->values()->all();

        $userPrompt = json_encode([
            'destinasi' => $destination->name,
            'lokasi' => $destination->location_name,
            'ulasan' => $reviewsPayload,
        ], JSON_UNESCAPED_UNICODE);

        $raw = $this->deepSeek->chatJson($systemPrompt, (string) $userPrompt, [
            'max_tokens' => 700,
            'temperature' => 0.3,
        ]);

        $summary = [
            'available' => true,
            'review_count' => $reviews->count(),
            'headline' => $this->deepSeek->sanitizeForPrompt(
                is_string($raw['headline'] ?? null) ? $raw['headline'] : 'Ringkasan ulasan pengunjung tersedia.',
                250
            ),
            'pros' => $this->normalizeStringList($raw['pros'] ?? [], 4),
            'cons' => $this->normalizeStringList($raw['cons'] ?? [], 3),
            'tips' => $this->normalizeStringList($raw['tips'] ?? [], 3),
            'cached' => false,
        ];

        Cache::put($cacheKey, $summary, now()->addHours(6));

        return $summary;
    }

    /**
     * Fitur 5: Rekomendasi Destinasi Personal berdasarkan favorit & itinerary user (di-cache 30 menit).
     *
     * @return array{
     *     basis: string,
     *     recommendations: list<array<string, mixed>>,
     *     cached: bool
     * }
     *
     * @throws RuntimeException
     */
    public function recommendDestinationsForUser(User $user): array
    {
        $cacheKey = $this->recommendationsCacheKey($user->id);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            $cached['cached'] = true;

            return $cached;
        }

        $favoriteDestinations = Destination::whereHas('favorites', fn ($q) => $q->where('user_id', $user->id))
            ->get(['id', 'name', 'category', 'location_name']);

        $plannedDestinationIds = ItineraryItem::whereHas('itinerary', fn ($q) => $q->where('user_id', $user->id))
            ->pluck('destination_id')
            ->unique()
            ->all();

        $plannedDestinations = Destination::whereIn('id', $plannedDestinationIds)
            ->get(['id', 'name', 'category', 'location_name']);

        $excludeIds = $favoriteDestinations->pluck('id')
            ->merge($plannedDestinationIds)
            ->unique()
            ->values()
            ->all();

        $candidates = Destination::with(['reviews'])
            ->when($excludeIds !== [], fn ($q) => $q->whereNotIn('id', $excludeIds))
            ->latest()
            ->take(30)
            ->get();

        if ($candidates->isEmpty()) {
            $candidates = Destination::with(['reviews'])->latest()->take(15)->get();
        }

        if ($candidates->isEmpty()) {
            return [
                'basis' => 'Belum ada destinasi di katalog.',
                'recommendations' => [],
                'cached' => false,
            ];
        }

        $hasHistory = $favoriteDestinations->isNotEmpty() || $plannedDestinations->isNotEmpty();

        $systemPrompt = <<<'PROMPT'
Anda adalah kurator wisata personal untuk aplikasi Tripin.
Pilih tepat 3 destinasi terbaik (atau sebanyak yang tersedia jika kurang dari 3) HANYA dari daftar kandidat yang diberikan.
Jawab dalam format JSON object yang valid dalam Bahasa Indonesia.

Skema JSON wajib:
{
  "basis": "Berdasarkan minat Anda pada wisata pantai dan budaya.",
  "picks": [
    {
      "destination_id": 5,
      "reason": "Alasan singkat 1 kalimat mengapa destinasi ini cocok untuk pengguna."
    }
  ]
}
PROMPT;

        $userPrompt = json_encode([
            'riwayat_favorit' => $favoriteDestinations->map->only(['name', 'category', 'location_name'])->values()->all(),
            'riwayat_itinerary' => $plannedDestinations->map->only(['name', 'category', 'location_name'])->values()->all(),
            'kandidat_destinasi' => $candidates->map(fn (Destination $d): array => [
                'id' => $d->id,
                'name' => $d->name,
                'category' => $d->category,
                'location_name' => $d->location_name,
                'price_estimate' => $d->price_estimate,
                'rating' => $d->average_rating,
            ])->values()->all(),
        ], JSON_UNESCAPED_UNICODE);

        $raw = $this->deepSeek->chatJson($systemPrompt, (string) $userPrompt, [
            'max_tokens' => 700,
            'temperature' => 0.5,
        ]);

        $candidatesById = $candidates->keyBy('id');
        $picks = [];
        $seen = [];

        foreach (is_array($raw['picks'] ?? null) ? $raw['picks'] : [] as $pick) {
            if (! is_array($pick)) {
                continue;
            }

            $destId = (int) ($pick['destination_id'] ?? 0);
            if (! $candidatesById->has($destId) || in_array($destId, $seen, true)) {
                continue;
            }

            $seen[] = $destId;
            /** @var Destination $dest */
            $dest = $candidatesById->get($destId);
            $picks[] = [
                'id' => $dest->id,
                'slug' => $dest->slug,
                'name' => $dest->name,
                'category' => $dest->category,
                'location_name' => $dest->location_name,
                'price_estimate' => $dest->price_estimate,
                'average_rating' => $dest->average_rating,
                'cover_image_url' => $dest->cover_image ? asset('storage/'.$dest->cover_image) : null,
                'url' => route('destinations.show', $dest),
                'reason' => $this->deepSeek->sanitizeForPrompt(
                    is_string($pick['reason'] ?? null) ? $pick['reason'] : 'Cocok dengan preferensi perjalanan Anda.',
                    200
                ),
            ];

            if (count($picks) >= 3) {
                break;
            }
        }

        $result = [
            'basis' => $this->deepSeek->sanitizeForPrompt(
                is_string($raw['basis'] ?? null)
                    ? $raw['basis']
                    : ($hasHistory ? 'Dipersonalisasi dari favorit & itinerary Anda.' : 'Pilihan kurasi Trippin Assistant untuk memulai petualangan Anda.'),
                220
            ),
            'recommendations' => $picks,
            'cached' => false,
        ];

        Cache::forever($cacheKey, $result);

        return $result;
    }

    /**
     * Fitur 6: Admin AI Auto-Fill konten destinasi wisata.
     *
     * @return array{
     *     category: string,
     *     description: string,
     *     opening_hours: string,
     *     price_estimate: int
     * }
     *
     * @throws RuntimeException
     */
    public function autofillDestination(
        string $name,
        string $locationName = '',
        ?float $latitude = null,
        ?float $longitude = null
    ): array {
        $cleanName = $this->deepSeek->sanitizeForPrompt($name, 160);
        $cleanLocation = $this->deepSeek->sanitizeForPrompt($locationName, 160);

        if ($cleanName === '') {
            throw new RuntimeException('Masukkan nama destinasi terlebih dahulu sebelum menggunakan Trippin Assistant.');
        }

        $systemPrompt = <<<'PROMPT'
Anda adalah editor katalog pariwisata Indonesia untuk admin aplikasi Tripin.
Lengkapi informasi destinasi wisata berdasarkan nama dan lokasinya dalam Bahasa Indonesia yang akurat, menarik, dan ringkas.
Jawab HANYA dalam format JSON object yang valid.
Field category WAJIB salah satu dari: "pantai", "gunung", "budaya", "kuliner", "lainnya".
Field price_estimate adalah angka integer estimasi tiket masuk dalam Rupiah (0 jika gratis).

Skema JSON wajib:
{
  "category": "pantai",
  "description": "Deskripsi informatif 2-3 kalimat tentang daya tarik utama dan pengalaman berkunjung di destinasi ini.",
  "opening_hours": "07.00 - 18.00 WITA",
  "price_estimate": 25000
}
PROMPT;

        $userPrompt = json_encode([
            'nama_destinasi' => $cleanName,
            'lokasi' => $cleanLocation !== '' ? $cleanLocation : 'Indonesia',
            'latitude' => $latitude,
            'longitude' => $longitude,
        ], JSON_UNESCAPED_UNICODE);

        $raw = $this->deepSeek->chatJson($systemPrompt, (string) $userPrompt, [
            'max_tokens' => 600,
            'temperature' => 0.4,
        ]);

        $category = is_string($raw['category'] ?? null) ? strtolower(trim($raw['category'])) : 'lainnya';
        if (! in_array($category, self::VALID_CATEGORIES, true)) {
            $category = 'lainnya';
        }

        $description = $this->deepSeek->sanitizeForPrompt(
            is_string($raw['description'] ?? null) ? $raw['description'] : '',
            1000
        );
        if ($description === '') {
            $description = "{$cleanName} merupakan destinasi wisata menarik di ".($cleanLocation !== '' ? $cleanLocation : 'Indonesia').'.';
        }

        $openingHours = $this->deepSeek->sanitizeForPrompt(
            is_string($raw['opening_hours'] ?? null) ? $raw['opening_hours'] : '08.00 - 17.00',
            100
        );

        $priceEstimate = isset($raw['price_estimate']) && is_numeric($raw['price_estimate'])
            ? max(0, (int) $raw['price_estimate'])
            : 0;

        return [
            'category' => $category,
            'description' => $description,
            'opening_hours' => $openingHours,
            'price_estimate' => $priceEstimate,
        ];
    }

    /**
     * Fitur 7: Admin AI Moderasi Ulasan untuk mendeteksi spam, kata kasar, atau komentar tidak relevan.
     *
     * @param  EloquentCollection<int, Review>  $reviews
     * @return array<int, array{review_id: int, status: string, label: string, reason: string}>
     *
     * @throws RuntimeException
     */
    public function moderateReviews(EloquentCollection $reviews): array
    {
        if ($reviews->isEmpty()) {
            return [];
        }

        $batch = $reviews->take(15);

        $systemPrompt = <<<'PROMPT'
Anda adalah moderator konten ulasan wisata untuk admin aplikasi Tripin.
Evaluasi setiap ulasan untuk mendeteksi: spam/promosi judi/tautan mencurigakan, kata kasar/ujaran kebencian, atau komentar tidak relevan.
Jawab HANYA dalam format JSON object yang valid.
Status WAJIB salah satu dari: "safe" (aman), "review" (perlu ditinjau manual), "flagged" (spam/kasar/melanggar).

Skema JSON wajib:
{
  "results": [
    {
      "review_id": 10,
      "status": "safe",
      "reason": "Ulasan wajar dan relevan mengenai pengalaman wisata."
    }
  ]
}
PROMPT;

        $payload = $batch->map(fn (Review $r): array => [
            'review_id' => $r->id,
            'destination' => $r->destination?->name ?? 'Tidak diketahui',
            'rating' => $r->rating,
            'comment' => $this->deepSeek->sanitizeForPrompt($r->comment, 400),
        ])->values()->all();

        $raw = $this->deepSeek->chatJson($systemPrompt, (string) json_encode(['ulasan' => $payload], JSON_UNESCAPED_UNICODE), [
            'max_tokens' => 1400,
            'temperature' => 0.1,
        ]);

        $allowedIds = $batch->pluck('id')->all();
        $labelMap = [
            'safe' => 'Aman',
            'review' => 'Perlu Tinjau',
            'flagged' => 'Spam / Kasar',
        ];

        $indexed = [];
        foreach (is_array($raw['results'] ?? null) ? $raw['results'] : [] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $reviewId = (int) ($item['review_id'] ?? 0);
            if (! in_array($reviewId, $allowedIds, true)) {
                continue;
            }

            $status = is_string($item['status'] ?? null) ? strtolower(trim($item['status'])) : 'review';
            if (! array_key_exists($status, $labelMap)) {
                $status = 'review';
            }

            $indexed[$reviewId] = [
                'review_id' => $reviewId,
                'status' => $status,
                'label' => $labelMap[$status],
                'reason' => $this->deepSeek->sanitizeForPrompt(
                    is_string($item['reason'] ?? null) ? $item['reason'] : 'Hasil pemeriksaan Trippin Assistant.',
                    220
                ),
            ];
        }

        return array_values($indexed);
    }

    /**
     * Memilih kandidat destinasi untuk Trippin Assistant Itinerary Generator dengan filter ketat kategori,
     * topik spesifik, noise POI (gofood/rujak/mall tidak relevan), dan larangan kuliner/diet.
     *
     * @param  list<string>  $targetRegions
     * @param  list<string>  $categories
     * @param  list<int>  $favoriteIds
     * @param  list<string>  $excludedTerms
     * @param  list<string>  $preferenceKeywords
     * @return EloquentCollection<int, Destination>
     */
    private function selectCandidateDestinations(
        string $location,
        array $targetRegions,
        array $categories,
        array $favoriteIds,
        int $limit = 40,
        array $excludedTerms = [],
        array $preferenceKeywords = []
    ): EloquentCollection {
        $query = Destination::query();

        $regionTerms = [];
        foreach ($targetRegions as $region) {
            $regionTerms = array_merge($regionTerms, $this->expandLocationAliases($region));
        }
        $regionTerms = array_values(array_unique(array_filter($regionTerms)));

        if ($regionTerms !== []) {
            $query->where(function ($q) use ($regionTerms): void {
                foreach ($regionTerms as $locTerm) {
                    $term = '%'.$locTerm.'%';
                    $q->orWhere('location_name', 'like', $term)
                        ->orWhere('name', 'like', $term)
                        ->orWhere('description', 'like', $term);
                }
            });
        } elseif ($location !== '') {
            $fallbackTerms = $this->expandLocationAliases($location);
            $query->where(function ($q) use ($fallbackTerms): void {
                foreach ($fallbackTerms as $locTerm) {
                    $term = '%'.$locTerm.'%';
                    $q->orWhere('location_name', 'like', $term)
                        ->orWhere('name', 'like', $term);
                }
            });
        }

        // JANGAN pernah menghapus filter kategori yang dipilih pengguna (agar mall/pantai tidak bocor saat user pilih Kuliner).
        if ($categories !== []) {
            $query->whereIn('category', $categories);
        }

        $candidates = $query->latest()->take($limit)->get();

        if ($candidates->isEmpty() && $location === '' && $categories === [] && $preferenceKeywords === []) {
            $candidates = Destination::latest()->take($limit)->get();
        }

        if ($favoriteIds !== []) {
            $favoritesQuery = Destination::whereIn('id', $favoriteIds);
            if ($categories !== []) {
                $favoritesQuery->whereIn('category', $categories);
            }
            $favorites = $favoritesQuery->take(15)->get();
            $candidates = $favorites->merge($candidates)->unique('id')->take($limit)->values();
        }

        $candidates = $candidates
            ->filter(fn (Destination $d): bool => $this->isValidItineraryCandidate(
                name: $d->name,
                fullText: $d->name.' '.$d->description,
                category: $d->category,
                requestedCategories: $categories,
                preferenceKeywords: $preferenceKeywords,
                excludedTerms: $excludedTerms,
            ))
            ->values();

        return new EloquentCollection($candidates->all());
    }

    /**
     * Mengambil kandidat tambahan langsung dari OpenStreetMap memakai kueri bersih (topik + sub-wilayah).
     *
     * @param  list<string>  $targetRegions
     * @param  list<string>  $categories
     * @param  list<string>  $preferenceKeywords
     * @param  list<string>  $excludedTerms
     * @param  EloquentCollection<int, Destination>  $existingCandidates
     * @return array<string, array{name: string, display_name: string, latitude: float, longitude: float, location_name: string, category: string, osm_id: string|int|null}>
     */
    private function fetchOsmItineraryCandidates(
        array $targetRegions,
        array $categories,
        array $preferenceKeywords,
        array $excludedTerms,
        EloquentCollection $existingCandidates,
        int $targetCount
    ): array {
        if ($existingCandidates->count() >= $targetCount && $preferenceKeywords === []) {
            return [];
        }

        $regions = $targetRegions !== [] ? array_slice($targetRegions, 0, 2) : ['Indonesia'];
        $queries = [];

        if ($preferenceKeywords !== []) {
            $primaryKeyword = $preferenceKeywords[0];
            foreach ($regions as $region) {
                $queries[] = trim($primaryKeyword.' '.$region);
            }
        } elseif ($existingCandidates->count() < $targetCount && $targetRegions !== []) {
            $primaryCategory = $categories[0] ?? 'wisata';
            foreach ($regions as $region) {
                $queries[] = trim($primaryCategory.' '.$region);
            }
        }

        $osmResults = [];
        $index = 0;

        foreach (array_unique(array_filter($queries)) as $q) {
            foreach ($this->mapsService->searchPlaces($q, 8) as $place) {
                $placeText = $place['name'].' '.$place['display_name'];

                if (! $this->isValidItineraryCandidate($place['name'], $placeText, $place['category'], $categories, $preferenceKeywords, $excludedTerms)) {
                    continue;
                }

                $alreadyExists = $existingCandidates->contains(function (Destination $local) use ($place): bool {
                    return Str::lower($local->name) === Str::lower($place['name'])
                        || (abs((float) $local->latitude - $place['latitude']) < 0.002 && abs((float) $local->longitude - $place['longitude']) < 0.002);
                });

                if ($alreadyExists) {
                    continue;
                }

                $osmResults['osm:'.$index++] = $place;
                if ($index >= 12) {
                    break 2;
                }
            }
        }

        return $osmResults;
    }

    /**
     * Memverifikasi usulan tempat nyata (new_place) dari Trippin Assistant menggunakan OpenStreetMap Nominatim
     * agar koordinat, lokasi, dan kesesuaian kategori/topik terjamin akurat.
     *
     * @param  array<string, mixed>  $rawNewPlace
     * @param  list<string>  $targetRegions
     * @param  list<string>  $requestedCategories
     * @param  list<string>  $preferenceKeywords
     * @param  list<string>  $excludedTerms
     * @return array{existing_destination: ?Destination, osm_place: ?array<string, mixed>}|null
     */
    private function resolveProposedNewPlace(
        array $rawNewPlace,
        array $targetRegions,
        array $requestedCategories,
        array $preferenceKeywords,
        array $excludedTerms
    ): ?array {
        $name = $this->deepSeek->sanitizeForPrompt(
            is_string($rawNewPlace['name'] ?? null) ? $rawNewPlace['name'] : null,
            160
        );
        if ($name === '' || mb_strlen($name) < 3) {
            return null;
        }

        $locationName = $this->deepSeek->sanitizeForPrompt(
            is_string($rawNewPlace['location_name'] ?? null) ? $rawNewPlace['location_name'] : null,
            160
        );
        if ($locationName === '') {
            $locationName = $targetRegions[0] ?? 'Indonesia';
        }

        $description = $this->deepSeek->sanitizeForPrompt(
            is_string($rawNewPlace['description'] ?? null) ? $rawNewPlace['description'] : null,
            600
        );

        $category = is_string($rawNewPlace['category'] ?? null) ? strtolower(trim($rawNewPlace['category'])) : '';
        if (! in_array($category, self::VALID_CATEGORIES, true)) {
            $category = $requestedCategories[0] ?? $this->mapsService->detectCategory('', '', $name.' '.$description);
        }

        if (! $this->isValidItineraryCandidate($name, $name.' '.$description, $category, $requestedCategories, $preferenceKeywords, $excludedTerms)) {
            return null;
        }

        // Cek apakah sudah tersimpan di database lokal
        $existing = Destination::whereRaw('LOWER(name) = ?', [Str::lower($name)])->first();
        if ($existing) {
            return [
                'existing_destination' => $existing,
                'osm_place' => null,
            ];
        }

        // Geocode ke OpenStreetMap untuk mendapatkan koordinat asli di Indonesia
        $searchQuery = $this->deepSeek->sanitizeForPrompt(
            is_string($rawNewPlace['search_query'] ?? null) ? $rawNewPlace['search_query'] : null,
            180
        );

        $geocodeAttempts = array_values(array_unique(array_filter([
            $searchQuery,
            trim($name.' '.$locationName),
            $targetRegions !== [] ? trim($name.' '.$targetRegions[0]) : null,
            $name,
        ])));

        $matchedOsm = null;
        foreach ($geocodeAttempts as $attempt) {
            $found = $this->mapsService->searchPlaces($attempt, 3);
            foreach ($found as $candidate) {
                if (
                    $candidate['latitude'] >= -11.5 && $candidate['latitude'] <= 6.5
                    && $candidate['longitude'] >= 94.5 && $candidate['longitude'] <= 141.5
                ) {
                    $matchedOsm = $candidate;
                    break 2;
                }
            }
        }

        if ($matchedOsm === null) {
            return null;
        }

        $openingHours = $this->deepSeek->sanitizeForPrompt(
            is_string($rawNewPlace['opening_hours'] ?? null) ? $rawNewPlace['opening_hours'] : '09.00 - 21.00 WITA',
            100
        );

        $priceEstimate = isset($rawNewPlace['price_estimate']) && is_numeric($rawNewPlace['price_estimate'])
            ? max(0, (int) $rawNewPlace['price_estimate'])
            : 35000;

        return [
            'existing_destination' => null,
            'osm_place' => [
                'name' => $name,
                'location_name' => $locationName !== '' ? $locationName : $matchedOsm['location_name'],
                'latitude' => (float) $matchedOsm['latitude'],
                'longitude' => (float) $matchedOsm['longitude'],
                'category' => $category,
                'description' => $description !== '' ? $description : $matchedOsm['display_name'],
                'display_name' => $matchedOsm['display_name'],
                'opening_hours' => $openingHours,
                'price_estimate' => $priceEstimate,
            ],
        ];
    }

    /**
     * Mengekstrak daftar wilayah/kota bersih dari input tujuan dan catatan preferensi pengguna.
     * Contoh: "Wisata Seafood Bali" + "Seafood di denpasar dan badung" -> ["denpasar", "badung", "bali"].
     *
     * @return list<string>
     */
    private function extractTargetRegions(string $location, string $preferences): array
    {
        $combined = Str::lower(trim($location.' '.$preferences));
        if ($combined === '') {
            return [];
        }

        $knownRegions = [
            'denpasar', 'badung', 'jimbaran', 'sanur', 'kuta', 'seminyak', 'canggu', 'uluwatu', 'ubud', 'gianyar', 'tabanan', 'buleleng', 'karangasem', 'nusa penida', 'kintamani', 'bali',
            'yogyakarta', 'jogja', 'sleman', 'bantul', 'gunungkidul',
            'bandung', 'lembang', 'ciwidey', 'bogor', 'puncak', 'garut', 'pangandaran', 'sukabumi', 'jawa barat',
            'malang', 'batu', 'surabaya', 'probolinggo', 'bromo', 'banyuwangi', 'jawa timur',
            'semarang', 'magelang', 'solo', 'surakarta', 'dieng', 'karimunjawa', 'jawa tengah',
            'lombok', 'gili', 'mandalika', 'mataram', 'ntb',
            'labuan bajo', 'komodo', 'flores', 'sumba', 'ntt',
            'jakarta', 'kepulauan seribu',
            'medan', 'danau toba', 'samosir', 'padang', 'bukittinggi', 'palembang', 'batam', 'bintan', 'belitung',
            'makassar', 'toraja', 'manado', 'bunaken', 'raja ampat', 'balikpapan', 'banjarmasin', 'pontianak',
        ];

        $found = [];
        foreach ($knownRegions as $region) {
            if (preg_match('/\b'.preg_quote($region, '/').'\b/u', $combined)) {
                $found[] = $region;
            }
        }

        if ($found !== []) {
            return array_values(array_unique($found));
        }

        // Jika nama kota tidak ada di daftar terkenal, bersihkan kata filler dari field location.
        $cleaned = preg_replace(
            '/\b(wisata|liburan|trip|jalan|kuliner|seafood|pantai|gunung|budaya|hotel|penginapan|kafe|kopi|murah|hemat|halal|keluarga|santai|di|ke|dan|untuk)\b/u',
            ' ',
            Str::lower($location)
        ) ?? '';
        $cleaned = trim((string) preg_replace('/\s+/u', ' ', $cleaned));

        return mb_strlen($cleaned) >= 3 ? [$cleaned] : [];
    }

    /**
     * Memvalidasi apakah suatu destinasi/POI layak dan relevan untuk itinerary pengguna.
     *
     * @param  list<string>  $requestedCategories
     * @param  list<string>  $preferenceKeywords
     * @param  list<string>  $excludedTerms
     */
    private function isValidItineraryCandidate(
        string $name,
        string $fullText,
        string $category,
        array $requestedCategories,
        array $preferenceKeywords,
        array $excludedTerms
    ): bool {
        if ($this->isNoisyPoiName($name)) {
            return false;
        }

        if ($excludedTerms !== [] && $this->containsAnyTerm($fullText, $excludedTerms)) {
            return false;
        }

        // Tolak mall/pusat perbelanjaan bila user tidak meminta belanja/mall
        $asksForMall = $this->containsAnyTerm(implode(' ', $preferenceKeywords), ['mall', 'plaza', 'belanja', 'shopping']);
        if (! $asksForMall && $this->isMallOrRetailVenue($name)) {
            return false;
        }

        // Hormati kategori yang dipilih pengguna secara ketat
        if ($requestedCategories !== [] && ! in_array($category, $requestedCategories, true)) {
            return false;
        }

        // Jika user meminta topik kuliner/tempat spesifik (mis. seafood, kopi/kafe, hotel, museum),
        // pastikan nama/deskripsi kandidat memang berkaitan dengan topik tersebut (cegah rujak muncul saat minta seafood).
        if ($preferenceKeywords !== []) {
            $topicSynonyms = $this->expandTopicSynonyms($preferenceKeywords);
            if ($topicSynonyms !== [] && ! $this->containsAnyTerm($fullText, $topicSynonyms)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Mendeteksi nama POI yang tidak layak tampil sebagai destinasi wisata (mis. label gofood/gofod, minimarket, kos).
     */
    private function isNoisyPoiName(string $name): bool
    {
        $lower = Str::lower($name);

        return (bool) preg_match(
            '/(gofod|gofood|grabfood|shopeefood|indomaret|alfamart|alfamidi|spbu|pertamina|\batm\b|apotek|bengkel|laundry|\bkos\b|\bkost\b|kantor pos|puskesmas|kelurahan|kecamatan)/u',
            $lower
        );
    }

    private function isMallOrRetailVenue(string $name): bool
    {
        $lower = Str::lower($name);

        return (bool) preg_match(
            '/(living world|transmart|hypermart|carrefour|supermarket|\bmall\b|\bmal\b|plaza|square|galleria|icon bali|beachwalk|level 21|discovery shopping)/u',
            $lower
        );
    }

    /**
     * Memperluas sinonim topik spesifik agar pencocokan kuliner/tempat akurat namun tidak terlalu kaku.
     *
     * @param  list<string>  $keywords
     * @return list<string>
     */
    private function expandTopicSynonyms(array $keywords): array
    {
        $map = [
            'seafood' => ['seafood', 'ikan', 'ikan bakar', 'udang', 'cumi', 'kepiting', 'lobster', 'kerang', 'hasil laut', 'makanan laut', 'jimbaran', 'kedonganan', 'be pasih', 'mak beng', 'menega', 'lia cafe', 'bawang merah', 'nelayan', 'bahari'],
            'ikan bakar' => ['ikan bakar', 'ikan', 'seafood', 'jimbaran', 'kedonganan', 'be pasih', 'mak beng'],
            'kopi' => ['kopi', 'coffee', 'kafe', 'cafe', 'roastery', 'espresso', 'kedai kopi'],
            'kafe' => ['kafe', 'cafe', 'coffee', 'kopi', 'bistro', 'roastery'],
            'cafe' => ['cafe', 'kafe', 'coffee', 'kopi', 'bistro', 'roastery'],
            'hotel' => ['hotel', 'resort', 'villa', 'vila', 'penginapan', 'homestay', 'inn', 'lodge', 'suites'],
            'resort' => ['resort', 'hotel', 'villa', 'penginapan'],
            'villa' => ['villa', 'vila', 'resort', 'hotel', 'penginapan'],
            'penginapan' => ['penginapan', 'hotel', 'resort', 'villa', 'homestay', 'hostel', 'guest house'],
            'museum' => ['museum', 'galeri', 'gallery', 'monumen', 'sejarah'],
            'candi' => ['candi', 'pura', 'temple', 'situs', 'prasasti'],
            'air terjun' => ['air terjun', 'curug', 'coban', 'waterfall', 'terjun'],
            'vegetarian' => ['vegetarian', 'vegan', 'plant based', 'sayur', 'salad', 'organik'],
            'vegan' => ['vegan', 'vegetarian', 'plant based', 'organik'],
        ];

        $expanded = [];
        foreach ($keywords as $keyword) {
            $lower = Str::lower($keyword);
            if (isset($map[$lower])) {
                $expanded = array_merge($expanded, $map[$lower]);
            }
        }

        return array_values(array_unique($expanded));
    }

    /**
     * Mendeteksi istilah yang harus diblokir sesuai batasan kuliner/diet pengguna.
     *
     * @return list<string>
     */
    private function extractExcludedTerms(string $text): array
    {
        $lower = Str::lower($text);
        if ($lower === '') {
            return [];
        }

        $avoidPorkTriggers = ['seafood', 'ikan', 'udang', 'cumi', 'kepiting', 'halal', 'muslim', 'vegetarian', 'vegan', 'tanpa babi', 'non babi', 'no pork'];
        foreach ($avoidPorkTriggers as $trigger) {
            if (str_contains($lower, $trigger)) {
                return ['babi', 'pork', 'babi guling', 'be guling', 'samcan', 'samsam', 'celeng', 'bacon', 'ham'];
            }
        }

        return [];
    }

    /**
     * Mengekstrak kata kunci topik/preferensi spesifik dari catatan pengguna.
     *
     * @return list<string>
     */
    private function extractPreferenceKeywords(string $text): array
    {
        $lower = Str::lower($text);
        if ($lower === '') {
            return [];
        }

        $knownTopics = [
            'seafood', 'ikan bakar', 'halal', 'vegetarian', 'kopi', 'kafe', 'cafe',
            'hotel', 'resort', 'villa', 'penginapan', 'museum', 'candi', 'air terjun',
            'snorkeling', 'diving', 'surfing', 'rafting', 'mall', 'pasar seni', 'oleh-oleh',
        ];

        $found = [];
        foreach ($knownTopics as $topic) {
            if (str_contains($lower, $topic)) {
                $found[] = $topic;
            }
        }

        return $found;
    }

    private function isLodgingIntent(string $text): bool
    {
        $lower = Str::lower($text);

        return (bool) preg_match('/\b(hotel|penginapan|resort|villa|vila|homestay|hostel|losmen|guest\s*house|staycation|glamping)\b/u', $lower);
    }

    /**
     * Memastikan destinasi lokal tidak melanggar maksud pencarian (mis. tidak mengembalikan pantai saat mencari hotel).
     *
     * @param  list<string>  $excludedTerms
     */
    private function violatesSearchIntent(Destination $dest, bool $isLodgingQuery, ?string $strictTopic, array $excludedTerms): bool
    {
        if ($this->isNoisyPoiName($dest->name)) {
            return true;
        }

        $haystack = Str::lower($dest->name.' '.$dest->description.' '.$dest->category);

        if ($excludedTerms !== [] && $this->containsAnyTerm($haystack, $excludedTerms)) {
            return true;
        }

        if ($isLodgingQuery) {
            return ! preg_match('/\b(hotel|penginapan|resort|villa|vila|homestay|hostel|losmen|guest\s*house|glamping|inn|lodge|cottage)\b/u', $haystack);
        }

        if ($strictTopic !== null && ! in_array($strictTopic, self::VALID_CATEGORIES, true)) {
            $synonyms = $this->expandTopicSynonyms([$strictTopic]);
            if ($synonyms !== []) {
                return ! $this->containsAnyTerm($haystack, $synonyms);
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $terms
     */
    private function containsAnyTerm(string $haystack, array $terms): bool
    {
        if ($terms === []) {
            return false;
        }

        $lower = Str::lower($haystack);
        foreach ($terms as $term) {
            if ($term !== '' && str_contains($lower, Str::lower($term))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Optimasi urutan harian dan isi estimasi menit perjalanan antar destinasi pada itinerary hasil AI.
     */
    private function optimizeAndCalculateTravelTimes(Itinerary $itinerary): void
    {
        $itinerary->load(['items.destination']);

        foreach ($itinerary->items->groupBy('day_number') as $items) {
            $ordered = $items->sortBy('order_in_day')->values();

            $optimized = $this->mapsService->optimizeDailyRoute($ordered);
            if ($optimized !== null) {
                $ordered = collect($optimized['items']);
            }

            $previous = null;
            foreach ($ordered as $index => $item) {
                $minutes = null;
                if ($previous && $previous->destination && $item->destination) {
                    $dist = $this->mapsService->calculateDistance(
                        (float) $previous->destination->latitude,
                        (float) $previous->destination->longitude,
                        (float) $item->destination->latitude,
                        (float) $item->destination->longitude
                    );
                    $minutes = $this->mapsService->estimateTravelMinutes($dist);
                }

                $item->update([
                    'order_in_day' => $index + 1,
                    'estimated_travel_minutes' => $minutes,
                ]);

                $previous = $item;
            }
        }
    }

    /**
     * @param  list<string>  $keywords
     * @return EloquentCollection<int, Destination>
     */
    private function queryDestinationsWithFilters(
        ?string $category,
        ?string $location,
        ?int $maxPrice,
        array $keywords
    ): EloquentCollection {
        $query = Destination::query()->with(['reviews']);

        if ($category !== null) {
            $query->where('category', $category);
        }

        if ($location !== null) {
            $locationTerms = $this->expandLocationAliases($location);
            $query->where(function ($q) use ($locationTerms): void {
                foreach ($locationTerms as $locTerm) {
                    $term = '%'.$locTerm.'%';
                    $q->orWhere('location_name', 'like', $term)
                        ->orWhere('name', 'like', $term)
                        ->orWhere('description', 'like', $term);
                }
            });
        }

        if ($maxPrice !== null) {
            $query->where(function ($q) use ($maxPrice): void {
                $q->whereNull('price_estimate')
                    ->orWhere('price_estimate', '<=', $maxPrice);
            });
        }

        if ($keywords !== []) {
            $query->where(function ($outer) use ($keywords): void {
                foreach ($keywords as $keyword) {
                    $term = '%'.$keyword.'%';
                    $outer->orWhere('name', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhere('location_name', 'like', $term);
                }
            });
        }

        return $query->latest()->take(12)->get();
    }

    /**
     * Memperluas alias wilayah Indonesia populer agar pencarian lokasi tidak mudah meleset.
     *
     * @return list<string>
     */
    private function expandLocationAliases(string $location): array
    {
        $normalized = Str::lower(trim($location));
        $terms = [$normalized];

        $aliasGroups = [
            ['jogja', 'yogya', 'yogyakarta', 'diy', 'sleman', 'bantul', 'gunungkidul', 'kulon progo'],
            ['bali', 'bali selatan', 'bali utara', 'badung', 'denpasar', 'ubud', 'gianyar', 'kuta', 'uluwatu', 'canggu', 'nusa penida', 'kintamani'],
            ['jatim', 'jawa timur', 'malang', 'batu', 'surabaya', 'probolinggo', 'bromo', 'banyuwangi'],
            ['jateng', 'jawa tengah', 'semarang', 'magelang', 'solo', 'surakarta', 'dieng', 'karimunjawa'],
            ['jabar', 'jawa barat', 'bandung', 'lembang', 'bogor', 'garut', 'pangandaran', 'sukabumi'],
            ['lombok', 'ntb', 'nusa tenggara barat', 'gili', 'mataram', 'mandalika'],
            ['ntt', 'nusa tenggara timur', 'labuan bajo', 'manggarai', 'komodo', 'flores', 'sumba'],
            ['sumut', 'sumatera utara', 'medan', 'danau toba', 'samosir'],
            ['sumbar', 'sumatera barat', 'padang', 'bukittinggi'],
            ['jakarta', 'dki', 'dki jakarta', 'kepulauan seribu'],
        ];

        foreach ($aliasGroups as $group) {
            foreach ($group as $alias) {
                if (str_contains($normalized, $alias) || str_contains($alias, $normalized)) {
                    $terms = array_merge($terms, $group);
                    break;
                }
            }
        }

        return array_values(array_unique(array_filter($terms)));
    }

    /**
     * @return list<string>
     */
    private function normalizeStringList(mixed $items, int $limit): array
    {
        if (! is_array($items)) {
            return [];
        }

        $result = [];
        foreach ($items as $item) {
            if (! is_string($item)) {
                continue;
            }

            $clean = $this->deepSeek->sanitizeForPrompt($item, 220);
            if ($clean !== '') {
                $result[] = $clean;
            }

            if (count($result) >= $limit) {
                break;
            }
        }

        return $result;
    }

    private function reviewSummaryCacheKey(int $destinationId): string
    {
        return "ai:review-summary:{$destinationId}";
    }

    private function recommendationsCacheKey(int $userId): string
    {
        return "ai:recommendations:user:{$userId}";
    }

    private function itineraryAnalysisCacheKey(int $itineraryId): string
    {
        return "ai:itinerary-analysis:{$itineraryId}";
    }
}
