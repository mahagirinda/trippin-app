<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Favorite;
use App\Models\Itinerary;
use App\Models\ItineraryItem;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    private User $otherUser;

    private Destination $baliBeach;

    private Destination $baliCulture;

    private Destination $jogjaFood;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.deepseek.api_key' => 'sk-test-feature-key',
            'services.deepseek.base_url' => 'https://api.deepseek.com',
            'services.deepseek.model' => 'deepseek-flash',
            'services.deepseek.thinking_enabled' => false,
        ]);

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->user = User::factory()->create(['role' => 'user']);
        $this->otherUser = User::factory()->create(['role' => 'user']);

        $this->baliBeach = Destination::create([
            'name' => 'Pantai Melasti',
            'slug' => 'pantai-melasti',
            'category' => 'pantai',
            'description' => 'Pantai bertebing kapur eksotis dan tenang di Bali selatan.',
            'location_name' => 'Badung, Bali',
            'latitude' => -8.8482,
            'longitude' => 115.1612,
            'price_estimate' => 15000,
            'opening_hours' => '06.00 - 18.00 WITA',
            'created_by' => $this->admin->id,
        ]);

        $this->baliCulture = Destination::create([
            'name' => 'Pura Luhur Uluwatu',
            'slug' => 'pura-luhur-uluwatu',
            'category' => 'budaya',
            'description' => 'Pura megah di atas tebing dengan pertunjukan tari Kecak saat senja.',
            'location_name' => 'Badung, Bali',
            'latitude' => -8.8291,
            'longitude' => 115.0849,
            'price_estimate' => 50000,
            'opening_hours' => '07.00 - 19.00 WITA',
            'created_by' => $this->admin->id,
        ]);

        $this->jogjaFood = Destination::create([
            'name' => 'Gudeg Yu Djum',
            'slug' => 'gudeg-yu-djum',
            'category' => 'kuliner',
            'description' => 'Kuliner gudeg legendaris khas Yogyakarta.',
            'location_name' => 'Yogyakarta',
            'latitude' => -7.7956,
            'longitude' => 110.3695,
            'price_estimate' => 35000,
            'opening_hours' => '06.00 - 21.00 WIB',
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_smart_search_uses_catalog_semantic_matches_and_alias_fallback(): void
    {
        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'category' => 'pantai',
                            'location' => 'Bali Selatan',
                            'max_price' => 30000,
                            'keywords' => ['tenang'],
                            'summary' => 'Menampilkan pantai tenang di Bali dengan tiket maksimal Rp30.000.',
                            'matches' => [
                                [
                                    'destination_id' => $this->baliBeach->id,
                                    'reason' => 'Pantai bertebing tenang di Badung, Bali dengan tiket Rp15.000.',
                                ],
                                [
                                    'destination_id' => 999999,
                                    'reason' => 'ID tidak valid yang harus disaring.',
                                ],
                            ],
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->postJson(route('ai.smart-search'), [
            'query' => 'pantai tenang di Bali Selatan tiket di bawah 30 ribu',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.filters.category', 'pantai')
            ->assertJsonPath('data.filters.location', 'Bali Selatan')
            ->assertJsonPath('data.filters.max_price', 30000)
            ->assertJsonCount(1, 'data.destinations')
            ->assertJsonPath('data.destinations.0.slug', 'pantai-melasti')
            ->assertJsonPath('data.destinations.0.match_reason', 'Pantai bertebing tenang di Badung, Bali dengan tiket Rp15.000.');
    }

    public function test_smart_search_expands_indonesian_region_aliases_in_fallback(): void
    {
        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'category' => 'kuliner',
                            'location' => 'Jogja',
                            'max_price' => 50000,
                            'keywords' => [],
                            'summary' => 'Kuliner khas di area Jogja.',
                            'matches' => [],
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->postJson(route('ai.smart-search'), [
            'query' => 'kuliner enak di Jogja',
        ]);

        $response->assertOk()
            ->assertJsonCount(1, 'data.destinations')
            ->assertJsonPath('data.destinations.0.slug', 'gudeg-yu-djum');
    }

    public function test_smart_search_for_hotel_never_returns_beaches_and_uses_openstreetmap_live_places(): void
    {
        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'category' => null,
                            'location' => 'Bali',
                            'max_price' => null,
                            'strict_topic' => 'hotel',
                            'osm_query' => 'hotel Bali',
                            'keywords' => ['hotel'],
                            'summary' => 'Mencari hotel di Bali.',
                            'matches' => [
                                [
                                    'destination_id' => $this->baliBeach->id, // Beach must be rejected for hotel query
                                    'reason' => 'Dekat pantai.',
                                ],
                            ],
                        ]),
                    ],
                ]],
            ], 200),
            'https://nominatim.openstreetmap.org/search*' => Http::response([
                [
                    'osm_id' => 777101,
                    'name' => 'Grand Kuta Hotel Bali',
                    'display_name' => 'Grand Kuta Hotel Bali, Badung, Bali, Indonesia',
                    'lat' => '-8.7205',
                    'lon' => '115.1720',
                    'type' => 'hotel',
                    'class' => 'tourism',
                    'address' => ['regency' => 'Badung, Bali'],
                ],
            ], 200),
        ]);

        $response = $this->postJson(route('ai.smart-search'), [
            'query' => 'hotel di Bali',
        ]);

        $response->assertOk()
            ->assertJsonCount(1, 'data.destinations')
            ->assertJsonPath('data.destinations.0.source', 'map')
            ->assertJsonPath('data.destinations.0.name', 'Grand Kuta Hotel Bali');

        $slugs = collect($response->json('data.destinations'))->pluck('slug')->filter()->all();
        $this->assertNotContains('pantai-melasti', $slugs);
    }

    public function test_smart_search_geocodes_suggested_real_seafood_places_and_rejects_noisy_rujak_or_mall(): void
    {
        Destination::create([
            'name' => 'Wr.men runtu(rujak/gofod)',
            'slug' => 'wr-men-runtu-smart',
            'category' => 'kuliner',
            'description' => 'Warung rujak di Denpasar Bali.',
            'location_name' => 'Denpasar, Bali',
            'latitude' => -8.6705,
            'longitude' => 115.2126,
            'price_estimate' => 15000,
            'opening_hours' => '10.00 - 17.00 WITA',
            'created_by' => $this->admin->id,
        ]);

        Destination::create([
            'name' => 'Living World Denpasar',
            'slug' => 'living-world-smart',
            'category' => 'lainnya',
            'description' => 'Mall besar di Denpasar Bali.',
            'location_name' => 'Denpasar, Bali',
            'latitude' => -8.6366,
            'longitude' => 115.2323,
            'price_estimate' => 0,
            'opening_hours' => '10.00 - 22.00 WITA',
            'created_by' => $this->admin->id,
        ]);

        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'category' => 'kuliner',
                            'location' => 'Denpasar & Badung, Bali',
                            'max_price' => null,
                            'strict_topic' => 'seafood',
                            'osm_query' => 'seafood Denpasar',
                            'keywords' => ['seafood'],
                            'summary' => 'Rekomendasi seafood terbaik di Denpasar dan Badung.',
                            'matches' => [],
                            'suggested_places' => [
                                [
                                    'name' => 'Warung Mak Beng Sanur',
                                    'search_query' => 'Warung Mak Beng Sanur Denpasar',
                                    'location_name' => 'Denpasar, Bali',
                                    'category' => 'kuliner',
                                    'description' => 'Sup kepala ikan dan ikan goreng legendaris di Sanur.',
                                    'price_estimate' => 55000,
                                    'reason' => 'Kuliner ikan legendaris di Denpasar.',
                                ],
                            ],
                        ]),
                    ],
                ]],
            ], 200),
            'https://nominatim.openstreetmap.org/search*' => function ($request) {
                $q = strtolower((string) ($request->data()['q'] ?? ''));
                if (str_contains($q, 'mak beng')) {
                    return Http::response([[
                        'osm_id' => 601001,
                        'name' => 'Warung Mak Beng',
                        'display_name' => 'Warung Mak Beng, Sanur, Denpasar, Bali, Indonesia',
                        'lat' => '-8.6756',
                        'lon' => '115.2633',
                        'type' => 'restaurant',
                        'class' => 'amenity',
                        'address' => ['city' => 'Denpasar'],
                    ]], 200);
                }

                return Http::response([], 200);
            },
        ]);

        $response = $this->postJson(route('ai.smart-search'), [
            'query' => 'seafood di Denpasar dan Badung',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.destinations.0.source', 'map')
            ->assertJsonPath('data.destinations.0.name', 'Warung Mak Beng Sanur')
            ->assertJsonPath('data.destinations.0.price_estimate', 55000);

        $names = collect($response->json('data.destinations'))->pluck('name')->all();
        $this->assertNotContains('Wr.men runtu(rujak/gofod)', $names);
        $this->assertNotContains('Living World Denpasar', $names);
    }

    public function test_itinerary_generator_excludes_pork_for_seafood_request_and_imports_osm_seafood(): void
    {
        $babiGuling = Destination::create([
            'name' => 'Warung Babi Guling Ibu Oka',
            'slug' => 'warung-babi-guling-ibu-oka',
            'category' => 'kuliner',
            'description' => 'Kuliner babi guling legendaris di Ubud Bali.',
            'location_name' => 'Gianyar, Bali',
            'latitude' => -8.5069,
            'longitude' => 115.2625,
            'price_estimate' => 65000,
            'opening_hours' => '11.00 - 18.00 WITA',
            'created_by' => $this->admin->id,
        ]);

        Http::fake([
            'https://nominatim.openstreetmap.org/search*' => Http::response([
                [
                    'osm_id' => 999202,
                    'name' => 'Menega Cafe Seafood Jimbaran',
                    'display_name' => 'Menega Cafe Seafood Jimbaran, Badung, Bali, Indonesia',
                    'lat' => '-8.7812',
                    'lon' => '115.1665',
                    'type' => 'restaurant',
                    'class' => 'amenity',
                    'address' => ['regency' => 'Badung, Bali'],
                ],
            ], 200),
            'https://api.deepseek.com/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'title' => 'Wisata Seafood Bali 1 Hari',
                            'days' => [[
                                'day_number' => 1,
                                'items' => [
                                    [
                                        'destination_id' => (string) $babiGuling->id, // Must be excluded!
                                        'notes' => 'Babi guling',
                                        'custom_budget' => 65000,
                                        'budget_category' => 'kuliner',
                                    ],
                                    [
                                        'destination_id' => 'osm:0',
                                        'notes' => 'Makan malam ikan bakar dan seafood segar tepi pantai.',
                                        'custom_budget' => 150000,
                                        'budget_category' => 'kuliner',
                                    ],
                                ],
                            ]],
                            'expenses' => [],
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('ai.itineraries.generate'), [
                'location' => 'Bali',
                'days' => 1,
                'destinations_per_day' => 2,
                'categories' => ['kuliner'],
                'preferences' => 'ingin makan seafood segar',
            ]);

        $itinerary = Itinerary::where('user_id', $this->user->id)->latest('id')->first();
        $this->assertNotNull($itinerary);
        $response->assertRedirect(route('itineraries.show', $itinerary));

        $names = $itinerary->items()->with('destination')->get()->pluck('destination.name')->all();
        $this->assertNotContains('Warung Babi Guling Ibu Oka', $names);
        $this->assertContains('Menega Cafe Seafood Jimbaran', $names);
    }

    public function test_itinerary_generator_rejects_noisy_rujak_and_living_world_and_geocodes_real_seafood_spots(): void
    {
        $rujakGofod = Destination::create([
            'name' => 'Wr.men runtu(rujak/gofod)',
            'slug' => 'wr-men-runtu-rujak-gofod',
            'category' => 'kuliner',
            'description' => 'Warung rujak pinggir jalan di Denpasar Bali.',
            'location_name' => 'Denpasar, Bali',
            'latitude' => -8.6705,
            'longitude' => 115.2126,
            'price_estimate' => 15000,
            'opening_hours' => '10.00 - 17.00 WITA',
            'created_by' => $this->admin->id,
        ]);

        $livingWorld = Destination::create([
            'name' => 'Living World Denpasar',
            'slug' => 'living-world-denpasar',
            'category' => 'lainnya',
            'description' => 'Pusat perbelanjaan mall besar di Denpasar Bali.',
            'location_name' => 'Denpasar, Bali',
            'latitude' => -8.6366,
            'longitude' => 115.2323,
            'price_estimate' => 0,
            'opening_hours' => '10.00 - 22.00 WITA',
            'created_by' => $this->admin->id,
        ]);

        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'title' => 'Wisata Seafood Denpasar & Badung 1 Hari',
                            'days' => [[
                                'day_number' => 1,
                                'items' => [
                                    [
                                        'destination_id' => (string) $rujakGofod->id, // Must be rejected
                                        'new_place' => null,
                                        'notes' => 'Rujak',
                                    ],
                                    [
                                        'destination_id' => (string) $livingWorld->id, // Must be rejected
                                        'new_place' => null,
                                        'notes' => 'Mall',
                                    ],
                                    [
                                        'destination_id' => null,
                                        'new_place' => [
                                            'name' => 'Warung Mak Beng Sanur',
                                            'search_query' => 'Warung Mak Beng Sanur Denpasar',
                                            'location_name' => 'Denpasar, Bali',
                                            'category' => 'kuliner',
                                            'description' => 'Warung legendaris di Sanur yang terkenal dengan sup kepala ikan dan ikan goreng segar.',
                                            'opening_hours' => '08.00 - 22.00 WITA',
                                            'price_estimate' => 55000,
                                        ],
                                        'notes' => 'Makan siang sup kepala ikan khas Sanur.',
                                        'custom_budget' => 110000,
                                        'budget_category' => 'kuliner',
                                    ],
                                    [
                                        'destination_id' => null,
                                        'new_place' => [
                                            'name' => 'Lia Cafe Seafood Jimbaran',
                                            'search_query' => 'Lia Cafe Jimbaran Badung',
                                            'location_name' => 'Jimbaran, Badung, Bali',
                                            'category' => 'kuliner',
                                            'description' => 'Restoran seafood tepi pantai Jimbaran dengan hidangan ikan bakar, udang, dan cumi.',
                                            'opening_hours' => '11.00 - 22.00 WITA',
                                            'price_estimate' => 150000,
                                        ],
                                        'notes' => 'Santap malam seafood bakar di pantai Jimbaran.',
                                        'custom_budget' => 200000,
                                        'budget_category' => 'kuliner',
                                    ],
                                ],
                            ]],
                            'expenses' => [],
                        ]),
                    ],
                ]],
            ], 200),
            'https://nominatim.openstreetmap.org/search*' => function ($request) {
                $q = strtolower((string) ($request->data()['q'] ?? ''));

                if (str_contains($q, 'mak beng')) {
                    return Http::response([[
                        'osm_id' => 501001,
                        'name' => 'Warung Mak Beng',
                        'display_name' => 'Warung Mak Beng, Jalan Hang Tuah, Sanur, Denpasar, Bali, Indonesia',
                        'lat' => '-8.6756',
                        'lon' => '115.2633',
                        'type' => 'restaurant',
                        'class' => 'amenity',
                        'address' => ['city' => 'Denpasar'],
                    ]], 200);
                }

                if (str_contains($q, 'lia cafe')) {
                    return Http::response([[
                        'osm_id' => 501002,
                        'name' => 'Lia Cafe',
                        'display_name' => 'Lia Cafe, Jimbaran, Badung, Bali, Indonesia',
                        'lat' => '-8.7779',
                        'lon' => '115.1669',
                        'type' => 'restaurant',
                        'class' => 'amenity',
                        'address' => ['regency' => 'Badung'],
                    ]], 200);
                }

                return Http::response([], 200);
            },
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('ai.itineraries.generate'), [
                'location' => 'Wisata Seafood Bali',
                'days' => 1,
                'destinations_per_day' => 4,
                'categories' => ['kuliner'],
                'budget' => 1000000,
                'start_date' => '2026-12-24',
                'preferences' => 'Seafood di denpasar dan badung',
            ]);

        $itinerary = Itinerary::where('user_id', $this->user->id)->latest('id')->first();
        $this->assertNotNull($itinerary);
        $response->assertRedirect(route('itineraries.show', $itinerary));

        $names = $itinerary->items()->with('destination')->get()->pluck('destination.name')->all();
        $this->assertNotContains('Wr.men runtu(rujak/gofod)', $names);
        $this->assertNotContains('Living World Denpasar', $names);
        $this->assertContains('Warung Mak Beng Sanur', $names);
        $this->assertContains('Lia Cafe Seafood Jimbaran', $names);
    }

    public function test_review_summary_caches_response_and_invalidates_when_new_review_is_added(): void
    {
        Review::create([
            'user_id' => $this->user->id,
            'destination_id' => $this->baliBeach->id,
            'rating' => 5,
            'comment' => 'Air laut jernih sekali dan tebingnya indah.',
        ]);
        Review::create([
            'user_id' => $this->otherUser->id,
            'destination_id' => $this->baliBeach->id,
            'rating' => 4,
            'comment' => 'Siang hari cukup terik, disarankan datang sore.',
        ]);

        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'headline' => 'Mayoritas pengunjung memuji air laut jernih dan panorama tebing.',
                            'pros' => ['Air laut jernih', 'Tebing kapur fotogenik'],
                            'cons' => ['Cuaca cukup terik saat siang hari'],
                            'tips' => ['Datang sore hari menjelang sunset'],
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $first = $this->getJson(route('ai.destinations.review-summary', $this->baliBeach));
        $first->assertOk()
            ->assertJsonPath('data.available', true)
            ->assertJsonPath('data.cached', false)
            ->assertJsonPath('data.pros.0', 'Air laut jernih');

        // Second call uses cache without calling DeepSeek again
        $second = $this->getJson(route('ai.destinations.review-summary', $this->baliBeach));
        $second->assertOk()->assertJsonPath('data.cached', true);
        Http::assertSentCount(1);

        // Submitting a new review clears the cache
        $this->actingAs($this->admin)
            ->post(route('reviews.store', $this->baliBeach), [
                'rating' => 5,
                'comment' => 'Parkir luas dan fasilitas bersih.',
            ])
            ->assertRedirect();

        $this->assertNull(Cache::get("ai:review-summary:{$this->baliBeach->id}"));
    }

    public function test_personal_recommendations_return_valid_unvisited_destinations(): void
    {
        Favorite::create([
            'user_id' => $this->user->id,
            'destination_id' => $this->baliBeach->id,
        ]);

        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'basis' => 'Berdasarkan minat Anda pada wisata Bali.',
                            'picks' => [
                                [
                                    'destination_id' => $this->baliCulture->id,
                                    'reason' => 'Lokasi dekat dengan Pantai Melasti dan punya panorama sunset menawan.',
                                ],
                                [
                                    'destination_id' => 999999,
                                    'reason' => 'ID palsu yang harus difilter backend.',
                                ],
                            ],
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($this->user)->getJson(route('ai.recommendations'));

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.cached', false)
            ->assertJsonCount(1, 'data.recommendations')
            ->assertJsonPath('data.recommendations.0.id', $this->baliCulture->id);

        // Permintaan berikutnya (bahkan setelah toggle favorit) tetap memakai cache agar hemat token
        $this->actingAs($this->user)->postJson(route('favorites.toggle', $this->jogjaFood))->assertOk();

        $second = $this->actingAs($this->user)->getJson(route('ai.recommendations'));
        $second->assertOk()->assertJsonPath('data.cached', true);
        Http::assertSentCount(1);
    }

    public function test_ai_itinerary_generator_creates_itinerary_items_expenses_and_filters_invalid_ids(): void
    {
        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'title' => 'Eksplorasi Bali Selatan 2 Hari',
                            'days' => [
                                [
                                    'day_number' => 1,
                                    'items' => [
                                        [
                                            'destination_id' => $this->baliBeach->id,
                                            'notes' => 'Nikmati suasana pagi di pantai.',
                                            'custom_budget' => 20000,
                                            'budget_category' => 'tiket',
                                        ],
                                        [
                                            'destination_id' => 888888, // Hallucinated ID must be ignored
                                            'notes' => 'Tidak valid.',
                                        ],
                                    ],
                                ],
                                [
                                    'day_number' => 2,
                                    'items' => [
                                        [
                                            'destination_id' => $this->baliCulture->id,
                                            'notes' => 'Saksikan tari Kecak saat senja.',
                                            'custom_budget' => 50000,
                                            'budget_category' => 'tiket',
                                        ],
                                    ],
                                ],
                            ],
                            'expenses' => [
                                [
                                    'day_number' => 1,
                                    'category' => 'transport',
                                    'title' => 'Sewa motor harian',
                                    'amount' => 100000,
                                ],
                            ],
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('ai.itineraries.generate'), [
                'location' => 'Bali',
                'days' => 2,
                'destinations_per_day' => 1,
                'categories' => ['pantai', 'budaya'],
                'budget' => 500000,
                'start_date' => '2026-12-25',
            ]);

        $itinerary = Itinerary::where('user_id', $this->user->id)->first();
        $this->assertNotNull($itinerary);
        $this->assertSame('Eksplorasi Bali Selatan 2 Hari', $itinerary->title);
        $this->assertCount(2, $itinerary->items);
        $this->assertSame(1, $itinerary->items->where('day_number', 1)->count());
        $this->assertSame(1, $itinerary->items->where('day_number', 2)->count());
        $this->assertCount(1, $itinerary->expenses);
        $response->assertRedirect(route('itineraries.show', $itinerary));
    }

    public function test_ai_trip_assistant_analyzes_itinerary_enforces_ownership_and_appears_in_print(): void
    {
        $itinerary = Itinerary::create([
            'user_id' => $this->user->id,
            'title' => 'Trip Bali Santai',
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
        ]);

        ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $this->baliBeach->id,
            'day_number' => 1,
            'order_in_day' => 1,
        ]);

        // Another user cannot analyze this itinerary
        $this->actingAs($this->otherUser)
            ->postJson(route('ai.itineraries.analyze', $itinerary))
            ->assertForbidden();

        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([
                'daily' => [
                    'time' => [now()->addDays(2)->toDateString()],
                    'weather_code' => [1],
                    'temperature_2m_max' => [31.5],
                    'temperature_2m_min' => [25.0],
                    'precipitation_probability_max' => [20],
                ],
            ], 200),
            'https://api.deepseek.com/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'schedule_score' => 90,
                            'schedule_status' => 'Ideal',
                            'summary' => 'Jadwal santai dengan jarak yang sangat nyaman.',
                            'schedule_tips' => ['Berangkat pukul 08.00 untuk menghindari panas siang.'],
                            'weather_advice' => ['Cuaca cerah berawan, cocok untuk aktivitas pantai.'],
                            'budget_tips' => ['Bawa botol minum isi ulang untuk hemat pengeluaran.'],
                            'packing_list' => ['Sunblock SPF 50', 'Topi pantai', 'Kacamata hitam'],
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($this->user)
            ->postJson(route('ai.itineraries.analyze', $itinerary));

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.schedule_score', 90)
            ->assertJsonPath('data.schedule_status', 'Ideal')
            ->assertJsonPath('data.packing_list.0', 'Sunblock SPF 50');

        // Cached packing list appears in print view
        $this->actingAs($this->user)
            ->get(route('itineraries.print', $itinerary))
            ->assertOk()
            ->assertSee('Packing List')
            ->assertSee('Trippin Assistant')
            ->assertSee('Sunblock SPF 50');
    }

    public function test_admin_ai_autofill_and_review_moderation_require_admin_role_and_work_correctly(): void
    {
        $review = Review::create([
            'user_id' => $this->user->id,
            'destination_id' => $this->jogjaFood->id,
            'rating' => 1,
            'comment' => 'Klik link judi slot gacor sekarang juga!!!',
        ]);

        // Regular user is forbidden
        $this->actingAs($this->user)
            ->postJson(route('admin.ai.destinations.autofill'), ['name' => 'Candi Prambanan'])
            ->assertForbidden();

        $this->actingAs($this->user)
            ->postJson(route('admin.ai.reviews.moderate'), ['review_ids' => [$review->id]])
            ->assertForbidden();

        Http::fake([
            'https://api.deepseek.com/chat/completions' => Http::sequence()
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'category' => 'budaya',
                                'description' => 'Kompleks candi Hindu terbesar di Indonesia yang megah dan bersejarah.',
                                'opening_hours' => '06.30 - 17.00 WIB',
                                'price_estimate' => 50000,
                            ]),
                        ],
                    ]],
                ], 200)
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'results' => [[
                                    'review_id' => $review->id,
                                    'status' => 'flagged',
                                    'reason' => 'Mengandung promosi spam dan tautan judi ilegal.',
                                ]],
                            ]),
                        ],
                    ]],
                ], 200),
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.ai.destinations.autofill'), [
                'name' => 'Candi Prambanan',
                'location_name' => 'Sleman, Yogyakarta',
            ])
            ->assertOk()
            ->assertJsonPath('data.category', 'budaya')
            ->assertJsonPath('data.price_estimate', 50000);

        $this->actingAs($this->admin)
            ->postJson(route('admin.ai.reviews.moderate'), [
                'review_ids' => [$review->id],
            ])
            ->assertOk()
            ->assertJsonPath('data.0.review_id', $review->id)
            ->assertJsonPath('data.0.status', 'flagged')
            ->assertJsonPath('data.0.label', 'Spam / Kasar');

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'admin_ai_reviews_moderated',
            'user_id' => $this->admin->id,
        ]);
    }
}
