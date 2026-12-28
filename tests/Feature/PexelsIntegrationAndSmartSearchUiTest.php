<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Itinerary;
use App\Models\ItineraryItem;
use App\Models\User;
use App\Support\CurrencyInput;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PexelsIntegrationAndSmartSearchUiTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_pexels_resolve_endpoint_returns_unconfigured_without_outbound_http_when_key_missing(): void
    {
        config(['services.pexels.api_key' => '']);
        Http::preventStrayRequests();

        $response = $this->postJson(route('pexels.resolve'), [
            'items' => [
                ['key' => 'card-1', 'query' => 'Raja Ampat', 'category' => 'pantai'],
            ],
        ]);

        $response->assertOk()
            ->assertExactJson([
                'status' => 'success',
                'configured' => false,
                'photos' => [],
            ]);

        Http::assertNothingSent();
    }

    public function test_pexels_resolve_endpoint_validates_request_payload(): void
    {
        config(['services.pexels.api_key' => 'test-pexels-key']);

        $this->postJson(route('pexels.resolve'), ['items' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);

        $this->postJson(route('pexels.resolve'), [
            'items' => [
                ['key' => 'bad-1', 'query' => 'a', 'orientation' => 'diagonal'],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.query', 'items.0.orientation']);
    }

    public function test_pexels_resolve_endpoint_returns_batch_photos_when_configured(): void
    {
        Cache::flush();
        config([
            'services.pexels.api_key' => 'test-pexels-key',
            'services.pexels.base_url' => 'https://api.pexels.com/v1',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://api.pexels.com/v1/search*' => Http::response([
                'photos' => [
                    [
                        'id' => 9001,
                        'photographer' => 'Dewi Lestari',
                        'photographer_url' => 'https://www.pexels.com/@dewi',
                        'url' => 'https://www.pexels.com/photo/9001/',
                        'avg_color' => '#0e7490',
                        'alt' => 'Pantai Kuta Bali',
                        'src' => [
                            'large' => 'https://images.pexels.com/photos/9001/large.jpg',
                            'large2x' => 'https://images.pexels.com/photos/9001/large2x.jpg',
                            'medium' => 'https://images.pexels.com/photos/9001/medium.jpg',
                            'landscape' => 'https://images.pexels.com/photos/9001/landscape.jpg',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->postJson(route('pexels.resolve'), [
            'items' => [
                [
                    'key' => 'dest-kuta',
                    'query' => 'Pantai Kuta Bali',
                    'category' => 'pantai',
                    'location' => 'Badung, Bali',
                    'orientation' => 'landscape',
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('configured', true)
            ->assertJsonPath('photos.dest-kuta.id', 9001)
            ->assertJsonPath('photos.dest-kuta.photographer', 'Dewi Lestari');
    }

    public function test_pexels_destination_gallery_endpoint_returns_photos_and_404_for_missing_slug(): void
    {
        Cache::flush();
        config([
            'services.pexels.api_key' => 'test-pexels-key',
            'services.pexels.base_url' => 'https://api.pexels.com/v1',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $destination = Destination::create([
            'name' => 'Gunung Bromo',
            'slug' => 'gunung-bromo',
            'category' => 'gunung',
            'description' => 'Gunung berapi ikonik di Jawa Timur.',
            'location_name' => 'Probolinggo, Jawa Timur',
            'latitude' => -7.9425,
            'longitude' => 112.9530,
            'created_by' => $admin->id,
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://api.pexels.com/v1/search*' => Http::response([
                'photos' => [
                    ['id' => 801, 'photographer' => 'Fajar', 'src' => ['large' => 'https://images.pexels.com/801.jpg']],
                    ['id' => 802, 'photographer' => 'Siti', 'src' => ['large' => 'https://images.pexels.com/802.jpg']],
                    ['id' => 803, 'photographer' => 'Raka', 'src' => ['large' => 'https://images.pexels.com/803.jpg']],
                ],
            ], 200),
        ]);

        $this->getJson(route('pexels.destination-gallery', ['destination' => $destination, 'limit' => 3]))
            ->assertOk()
            ->assertJsonPath('configured', true)
            ->assertJsonCount(3, 'photos');

        $this->getJson('/pexels/destinations/tidak-ada-slug/gallery')
            ->assertNotFound();
    }

    public function test_landing_page_displays_indonesian_tourism_gallery_and_lazy_pexels_slots_when_configured(): void
    {
        config(['services.pexels.api_key' => 'test-pexels-key']);

        $admin = User::factory()->create(['role' => 'admin']);
        Destination::create([
            'name' => 'Pantai Tanjung Tinggi',
            'slug' => 'pantai-tanjung-tinggi',
            'category' => 'pantai',
            'description' => 'Pantai granit ikonik di Belitung.',
            'location_name' => 'Belitung, Bangka Belitung',
            'latitude' => -2.5768,
            'longitude' => 107.7126,
            'created_by' => $admin->id,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Pesona Daerah Pariwisata Indonesia')
            ->assertSee('Bali — Ubud &amp; Nusa Penida', false)
            ->assertSee('Kepulauan Raja Ampat')
            ->assertSee('Labuan Bajo &amp; Pulau Padar', false)
            ->assertSee('data-pexels-slot', false)
            ->assertSee('pexels-loading-layer', false)
            ->assertSee('Memuat foto...');
    }

    public function test_landing_page_omits_pexels_loading_slots_when_api_key_not_configured(): void
    {
        config(['services.pexels.api_key' => '']);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Pesona Daerah Pariwisata Indonesia')
            ->assertDontSee('data-pexels-slot', false);
    }

    public function test_catalog_uses_pexels_slots_for_destinations_without_cover_and_preserves_uploaded_cover(): void
    {
        config(['services.pexels.api_key' => 'test-pexels-key']);

        $admin = User::factory()->create(['role' => 'admin']);

        Destination::create([
            'name' => 'Danau Toba',
            'slug' => 'danau-toba',
            'category' => 'budaya',
            'description' => 'Danau vulkanik terbesar di Asia Tenggara.',
            'location_name' => 'Sumatera Utara',
            'latitude' => 2.6845,
            'longitude' => 98.8756,
            'cover_image' => null,
            'created_by' => $admin->id,
        ]);

        Destination::create([
            'name' => 'Pantai Kuta Bali',
            'slug' => 'pantai-kuta-bali',
            'category' => 'pantai',
            'description' => 'Pantai sunset populer di Bali.',
            'location_name' => 'Badung, Bali',
            'latitude' => -8.7185,
            'longitude' => 115.1686,
            'cover_image' => 'destinations/custom-kuta.jpg',
            'created_by' => $admin->id,
        ]);

        $response = $this->get(route('destinations.index'));

        $response->assertOk()
            ->assertSee('data-pexels-key="catalog-dest-danau-toba"', false)
            ->assertSee(asset('storage/destinations/custom-kuta.jpg'), false)
            ->assertDontSee('data-pexels-key="catalog-dest-pantai-kuta-bali"', false);
    }

    public function test_destination_detail_enables_lazy_pexels_gallery_when_no_local_images_exist(): void
    {
        config(['services.pexels.api_key' => 'test-pexels-key']);
        Http::fake([
            '*open-meteo.com*' => Http::response(['current' => ['temperature_2m' => 28, 'weather_code' => 0]], 200),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $destination = Destination::create([
            'name' => 'Pulau Padar',
            'slug' => 'pulau-padar',
            'category' => 'pantai',
            'description' => 'Pulau savana eksotis di Taman Nasional Komodo.',
            'location_name' => 'Labuan Bajo, NTT',
            'latitude' => -8.6500,
            'longitude' => 119.5667,
            'created_by' => $admin->id,
        ]);

        $response = $this->get(route('destinations.show', $destination));

        $response->assertOk()
            ->assertSee('data-pexels-gallery', false)
            ->assertSee(route('pexels.destination-gallery', ['destination' => $destination, 'limit' => 4]), false)
            ->assertSee('Memuat galeri foto wisata...');
    }

    public function test_catalog_smart_search_keeps_warning_hidden_initially_until_submitted_empty(): void
    {
        config(['services.deepseek.api_key' => 'test-deepseek-key']);

        $emptyResponse = $this->get(route('destinations.index'));
        $emptyResponse->assertOk()
            ->assertSee('id="aiSmartSearchForm" novalidate', false)
            ->assertSee('id="aiSmartSearchInput"', false)
            ->assertDontSee('id="aiSmartSearchEmptyBadge"', false)
            ->assertSee('id="aiSmartSearchWarning" role="alert" aria-live="polite"', false)
            ->assertSee('class="hidden ai-warning-pill items-center gap-2', false)
            ->assertSee('Isi kolom dulu sebelum bertanya.')
            ->assertDontSee('Isi kolom pencarian terlebih dahulu (minimal 3 karakter) sebelum klik Tanya Trippin Assistant.');

        $prefilledResponse = $this->get(route('destinations.index', ['ai_q' => 'pantai tenang di bali']));
        $prefilledResponse->assertOk()
            ->assertSee('id="aiSmartSearchInput"', false)
            ->assertDontSee('id="aiSmartSearchEmptyBadge"', false)
            ->assertSee('id="aiSmartSearchWarning" role="alert" aria-live="polite"', false);
    }

    public function test_landing_page_uses_clean_background_editorial_badges_and_circular_navbar_logo(): void
    {
        config(['services.pexels.api_key' => 'test-pexels-key']);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertDontSee('data-pexels-key="landing-hero-backdrop"', false)
            ->assertDontSee('data-pexels-key="landing-cta-backdrop"', false)
            ->assertSee('Panduan &amp; Rute Wisata Nusantara', false)
            ->assertDontSee('Smart Travel Planner #1 Indonesia')
            ->assertSee('alt="Tripin Logo" class="size-11 rounded-full', false);

        $this->get(route('destinations.index'))
            ->assertOk()
            ->assertSee('Katalog Wisata Indonesia')
            ->assertDontSee('Eksplorasi Wisata Nusantara');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Tripin · Perjalanan Nusantara')
            ->assertSee('py-4 sm:py-8 lg:py-6', false)
            ->assertDontSee('🔑')
            ->assertDontSee('Travel Planner Terpadu Indonesia');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Tripin · Akun Wisatawan')
            ->assertSee('py-4 sm:py-8 lg:py-6', false)
            ->assertDontSee('✨');

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('itineraries.index'))
            ->assertOk()
            ->assertSee('Agenda &amp; Rute', false)
            ->assertDontSee('>Travel Planner<', false);
    }

    public function test_currency_input_formatting_displays_dots_and_backend_stores_raw_integers(): void
    {
        $this->assertSame('1000000', CurrencyInput::normalize('1.000.000'));
        $this->assertSame('1000000', CurrencyInput::normalize('1000000'));
        $this->assertSame('-500', CurrencyInput::normalize('-500'));
        $this->assertSame('12.5', CurrencyInput::normalize('12.5'));
        $this->assertSame('abc', CurrencyInput::normalize('abc'));
        $this->assertSame('1.000.000', CurrencyInput::formatForDisplay(1000000));
        $this->assertSame('1.000.000', CurrencyInput::formatForDisplay('1.000.000'));

        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        // Admin store destination with formatted price_estimate
        $this->actingAs($admin)
            ->post(route('admin.destinations.store'), [
                'name' => 'Paket Wisata Komodo',
                'category' => 'pantai',
                'description' => 'Wisata bahari eksklusif di Taman Nasional Komodo.',
                'location_name' => 'Labuan Bajo, NTT',
                'latitude' => -8.5447,
                'longitude' => 119.4930,
                'price_estimate' => '1.000.000',
            ])
            ->assertRedirect(route('admin.destinations.index'));

        $destination = Destination::where('name', 'Paket Wisata Komodo')->firstOrFail();
        $this->assertSame(1000000, $destination->price_estimate);

        // Admin edit page renders formatted display value & currency attribute
        $this->actingAs($admin)
            ->get(route('admin.destinations.edit', $destination))
            ->assertOk()
            ->assertSee('data-currency-input', false)
            ->assertSee('value="1.000.000"', false);

        // Invalid negative/non-numeric currency still fails validation
        $this->actingAs($admin)
            ->post(route('admin.destinations.store'), [
                'name' => 'Paket Tidak Valid',
                'category' => 'pantai',
                'description' => 'Deskripsi singkat.',
                'location_name' => 'Bali',
                'latitude' => -8.65,
                'longitude' => 115.22,
                'price_estimate' => '-500',
            ])
            ->assertSessionHasErrors(['price_estimate']);

        // Itinerary expense & item custom_budget accept formatted numbers and store raw integers
        $itinerary = Itinerary::create([
            'user_id' => $user->id,
            'title' => 'Liburan Labuan Bajo',
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
        ]);

        $this->actingAs($user)
            ->post(route('itineraries.expenses.add', $itinerary), [
                'title' => 'Sewa Kapal Phinisi',
                'category' => 'transport',
                'amount' => '1.000.000',
                'day_number' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('itinerary_expenses', [
            'itinerary_id' => $itinerary->id,
            'title' => 'Sewa Kapal Phinisi',
            'amount' => 1000000,
        ]);

        $this->actingAs($user)
            ->post(route('itineraries.items.add', $itinerary), [
                'destination_id' => $destination->id,
                'day_number' => 1,
                'custom_budget' => '1.250.000',
                'budget_category' => 'tiket',
            ])
            ->assertRedirect();

        $item = ItineraryItem::where('itinerary_id', $itinerary->id)->firstOrFail();
        $this->assertSame(1250000, $item->custom_budget);

        $this->actingAs($user)
            ->put(route('itineraries.items.update', [$itinerary, $item]), [
                'custom_budget' => '2.500.000',
                'budget_category' => 'tiket',
            ])
            ->assertRedirect();

        $this->assertSame(2500000, $item->fresh()->custom_budget);
    }

    public function test_unloaded_pexels_images_omit_empty_src_attribute_and_admin_index_renders_thumbnails(): void
    {
        config(['services.pexels.api_key' => 'test-pexels-key']);
        Http::fake([
            '*open-meteo.com*' => Http::response(['current' => ['temperature_2m' => 28, 'weather_code' => 0]], 200),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $destination = Destination::create([
            'name' => 'Pantai Pandawa',
            'slug' => 'pantai-pandawa',
            'category' => 'pantai',
            'description' => 'Pantai bertebing kapur di selatan Bali.',
            'location_name' => 'Badung, Bali',
            'latitude' => -8.8453,
            'longitude' => 115.1869,
            'created_by' => $admin->id,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-pexels-img', false)
            ->assertDontSee('src=""', false);

        $this->get(route('destinations.index'))
            ->assertOk()
            ->assertSee('data-pexels-img', false)
            ->assertDontSee('src=""', false);

        $this->get(route('destinations.show', $destination))
            ->assertOk()
            ->assertDontSee('id="galleryMain" src=""', false);

        $this->actingAs($admin)
            ->get(route('admin.destinations.index'))
            ->assertOk()
            ->assertSee('data-pexels-key="admin-dest-pantai-pandawa"', false);
    }

    public function test_authenticated_navbar_uses_compact_user_icon_dropdown_with_profile_dark_mode_and_sign_out(): void
    {
        $user = User::factory()->create([
            'name' => 'Rani Kusuma',
            'email' => 'rani@tripin.test',
        ]);

        // Guest sees Masuk / Daftar and standalone theme toggle
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="themeToggle"', false)
            ->assertSee('Masuk')
            ->assertDontSee('id="userMenuButton"', false);

        // Authenticated user sees compact user menu button and dropdown items
        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('id="userMenuButton"', false)
            ->assertSee('id="userMenuDropdown"', false)
            ->assertSee('Profil Saya')
            ->assertSee('Mode Gelap')
            ->assertSee('Sign Out')
            ->assertSee('Rani Kusuma')
            ->assertSee('rani@tripin.test');
    }
}
