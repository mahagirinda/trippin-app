<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Review;
use App\Models\User;
use App\Services\MapsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DestinationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->user = User::create([
            'name' => 'User Test',
            'email' => 'user@test.com',
            'password' => bcrypt('password'),
            'role' => 'user',
        ]);

        Http::fake([
            '*open-meteo.com*' => Http::response([
                'current' => [
                    'temperature_2m' => 30.0,
                    'relative_humidity_2m' => 70,
                    'wind_speed_10m' => 10.0,
                    'weather_code' => 0,
                ],
            ], 200),
        ]);
    }

    public function test_public_can_view_destinations_catalog_with_filters(): void
    {
        Destination::create([
            'name' => 'Pantai Pandawa',
            'slug' => 'pantai-pandawa',
            'category' => 'pantai',
            'description' => 'Pantai indah berpasir putih',
            'location_name' => 'Badung, Bali',
            'latitude' => -8.8451,
            'longitude' => 115.1872,
            'created_by' => $this->admin->id,
        ]);

        Destination::create([
            'name' => 'Gunung Rinjani',
            'slug' => 'gunung-rinjani',
            'category' => 'gunung',
            'description' => 'Gunung megah di Lombok',
            'location_name' => 'Lombok, NTB',
            'latitude' => -8.4113,
            'longitude' => 116.4573,
            'created_by' => $this->admin->id,
        ]);

        $response = $this->get('/destinations');
        $response->assertStatus(200);
        $response->assertSee('Pantai Pandawa');
        $response->assertSee('Gunung Rinjani');

        // Filter kategori pantai
        $responseFiltered = $this->get('/destinations?category=pantai');
        $responseFiltered->assertStatus(200);
        $responseFiltered->assertSee('Pantai Pandawa');
        $responseFiltered->assertDontSee('Gunung Rinjani');

        // Pencarian keyword
        $responseSearch = $this->get('/destinations?q=Lombok');
        $responseSearch->assertStatus(200);
        $responseSearch->assertSee('Gunung Rinjani');
        $responseSearch->assertDontSee('Pantai Pandawa');
    }

    public function test_public_can_view_destination_detail(): void
    {
        $dest = Destination::create([
            'name' => 'Candi Prambanan',
            'slug' => 'candi-prambanan',
            'category' => 'budaya',
            'description' => 'Kompleks candi Hindu termegah',
            'location_name' => 'Sleman, DIY',
            'latitude' => -7.7520,
            'longitude' => 110.4915,
            'created_by' => $this->admin->id,
        ]);

        $response = $this->get('/destinations/'.$dest->slug);
        $response->assertStatus(200);
        $response->assertSee('Candi Prambanan');
        $response->assertSee('Sleman, DIY');
        $response->assertSee('30°C');
    }

    public function test_admin_can_crud_destination(): void
    {
        Storage::fake('public');

        $image = UploadedFile::fake()->image('raja_ampat.jpg');

        // 1. Create
        $response = $this->actingAs($this->admin)->post('/admin/destinations', [
            'name' => 'Kepulauan Raja Ampat',
            'category' => 'pantai',
            'description' => 'Surga bawah laut terindah di dunia.',
            'location_name' => 'Papua Barat Daya',
            'latitude' => -0.2341,
            'longitude' => 130.5186,
            'price_estimate' => 500000,
            'opening_hours' => '24 Jam',
            'cover_image' => $image,
        ]);

        $response->assertRedirect('/admin/destinations');
        $this->assertDatabaseHas('destinations', [
            'name' => 'Kepulauan Raja Ampat',
            'slug' => 'kepulauan-raja-ampat',
        ]);

        $dest = Destination::where('slug', 'kepulauan-raja-ampat')->first();
        $this->assertNotNull($dest->cover_image);
        Storage::disk('public')->assertExists($dest->cover_image);

        // 2. Edit / Update
        $responseUpdate = $this->actingAs($this->admin)->put('/admin/destinations/'.$dest->slug, [
            'name' => 'Kepulauan Raja Ampat Eksotis',
            'category' => 'pantai',
            'description' => 'Deskripsi terupdate surga bahari.',
            'location_name' => 'Papua Barat Daya',
            'latitude' => -0.2341,
            'longitude' => 130.5186,
            'price_estimate' => 600000,
            'opening_hours' => '24 Jam',
        ]);

        $responseUpdate->assertRedirect('/admin/destinations');
        $this->assertDatabaseHas('destinations', [
            'name' => 'Kepulauan Raja Ampat Eksotis',
            'price_estimate' => 600000,
        ]);

        // 3. Soft Delete (moves to trash and keeps cover image for restore)
        $destUpdated = Destination::find($dest->id);
        $responseDelete = $this->actingAs($this->admin)->delete('/admin/destinations/'.$destUpdated->slug);
        $responseDelete->assertRedirect('/admin/destinations');
        $this->assertSoftDeleted('destinations', ['id' => $dest->id]);
        Storage::disk('public')->assertExists($destUpdated->cover_image);
    }

    public function test_normal_user_cannot_access_admin_destinations(): void
    {
        $response = $this->actingAs($this->user)->get('/admin/destinations');
        $response->assertStatus(403);
    }

    public function test_guest_is_redirected_to_login_from_admin(): void
    {
        $response = $this->get('/admin/destinations');
        $response->assertRedirect('/login');
    }

    public function test_destination_detail_shows_nearby_destinations_within_radius_sorted_and_limited(): void
    {
        // Origin: Pantai Kuta (-8.7185, 115.1686)
        $origin = Destination::create([
            'name' => 'Pantai Kuta',
            'slug' => 'pantai-kuta',
            'category' => 'pantai',
            'description' => 'Pantai ikonik di Bali selatan.',
            'location_name' => 'Badung, Bali',
            'latitude' => -8.7185,
            'longitude' => 115.1686,
            'created_by' => $this->admin->id,
        ]);

        // 6 destinations within 15 km (closest to farthest)
        $close = [
            ['name' => 'Pantai Legian', 'slug' => 'pantai-legian', 'lat' => -8.7042, 'lon' => 115.1671], // ~1.6 km
            ['name' => 'Pantai Seminyak', 'slug' => 'pantai-seminyak', 'lat' => -8.6913, 'lon' => 115.1683], // ~3.0 km
            ['name' => 'Pantai Jerman', 'slug' => 'pantai-jerman', 'lat' => -8.7429, 'lon' => 115.1640], // ~2.8 km
            ['name' => 'Pantai Jimbaran', 'slug' => 'pantai-jimbaran', 'lat' => -8.7897, 'lon' => 115.1649], // ~7.9 km
            ['name' => 'Pantai Sanur', 'slug' => 'pantai-sanur', 'lat' => -8.6882, 'lon' => 115.2638], // ~11.0 km
            ['name' => 'GWK Cultural Park', 'slug' => 'gwk-cultural-park', 'lat' => -8.8104, 'lon' => 115.1676], // ~10.2 km
        ];

        foreach ($close as $item) {
            Destination::create([
                'name' => $item['name'],
                'slug' => $item['slug'],
                'category' => 'pantai',
                'description' => 'Destinasi dekat Kuta.',
                'location_name' => 'Bali',
                'latitude' => $item['lat'],
                'longitude' => $item['lon'],
                'created_by' => $this->admin->id,
            ]);
        }

        // Far destination (> 15 km)
        Destination::create([
            'name' => 'Danau Batur',
            'slug' => 'danau-batur',
            'category' => 'gunung',
            'description' => 'Danau pegunungan Kintamani.',
            'location_name' => 'Bangli, Bali',
            'latitude' => -8.2571,
            'longitude' => 115.3970,
            'created_by' => $this->admin->id,
        ]);

        $mapsService = app(MapsService::class);
        $nearby = $mapsService->getNearbyDestinations($origin, 15.0, 5);

        $this->assertCount(5, $nearby);
        $this->assertSame([
            'Pantai Legian',
            'Pantai Jerman',
            'Pantai Seminyak',
            'Pantai Jimbaran',
            'GWK Cultural Park',
        ], $nearby->pluck('destination.name')->all());

        // Verify invalid parameters return empty collection
        $this->assertTrue($mapsService->getNearbyDestinations($origin, 0)->isEmpty());
        $this->assertTrue($mapsService->getNearbyDestinations($origin, 15.0, 0)->isEmpty());

        // Verify rendered page includes top 5 closest and excludes far/6th destination
        $response = $this->get('/destinations/'.$origin->slug);
        $response->assertStatus(200);
        $response->assertSee('Wisata Terdekat');
        $response->assertSee('Pantai Legian');
        $response->assertSee('Pantai Jerman');
        $response->assertSee('Pantai Seminyak');
        $response->assertSee('Pantai Jimbaran');
        $response->assertSee('GWK Cultural Park');
        $response->assertDontSee('Pantai Sanur');
        $response->assertDontSee('Danau Batur');
    }

    public function test_destination_detail_shows_empty_state_when_no_nearby_destinations(): void
    {
        $origin = Destination::create([
            'name' => 'Pulau Komodo',
            'slug' => 'pulau-komodo',
            'category' => 'pantai',
            'description' => 'Habitat asli komodo.',
            'location_name' => 'NTT',
            'latitude' => -8.5892,
            'longitude' => 119.4836,
            'created_by' => $this->admin->id,
        ]);

        Destination::create([
            'name' => 'Gunung Bromo',
            'slug' => 'gunung-bromo',
            'category' => 'gunung',
            'description' => 'Gunung berapi ikonik di Jawa Timur.',
            'location_name' => 'Probolinggo, Jawa Timur',
            'latitude' => -7.9425,
            'longitude' => 112.9530,
            'created_by' => $this->admin->id,
        ]);

        $response = $this->get('/destinations/'.$origin->slug);
        $response->assertStatus(200);
        $response->assertSee('Belum ada wisata lain dalam radius 15 km');
        $response->assertDontSee('Gunung Bromo');
    }

    public function test_destination_detail_displays_multi_day_weather_forecast(): void
    {
        Http::swap(new HttpFactory);
        Http::fake([
            '*open-meteo.com*' => Http::response([
                'current' => [
                    'temperature_2m' => 29.0,
                    'relative_humidity_2m' => 74,
                    'wind_speed_10m' => 11.0,
                    'weather_code' => 0,
                ],
                'daily' => [
                    'time' => [
                        now()->format('Y-m-d'),
                        now()->addDays(1)->format('Y-m-d'),
                        now()->addDays(2)->format('Y-m-d'),
                    ],
                    'weather_code' => [0, 51, 61],
                    'temperature_2m_max' => [31.0, 29.0, 27.0],
                    'temperature_2m_min' => [25.0, 24.0, 23.0],
                    'precipitation_probability_max' => [10, 40, 75],
                    'wind_speed_10m_max' => [10.0, 14.0, 18.0],
                ],
            ], 200),
        ]);

        $dest = Destination::create([
            'name' => 'Tanah Lot',
            'slug' => 'tanah-lot',
            'category' => 'budaya',
            'description' => 'Pura ikonik di atas batu karang.',
            'location_name' => 'Tabanan, Bali',
            'latitude' => -8.6212,
            'longitude' => 115.0868,
            'created_by' => $this->admin->id,
        ]);

        $response = $this->get('/destinations/'.$dest->slug);
        $response->assertStatus(200);
        $response->assertSee('Prakiraan 3 Hari');
        $response->assertSee('Hari ini');
        $response->assertSee('25° / 31°');
        $response->assertSee('75%');
    }

    public function test_destination_detail_includes_basemap_switcher_providers(): void
    {
        $dest = Destination::create([
            'name' => 'Uluwatu',
            'slug' => 'uluwatu',
            'category' => 'budaya',
            'description' => 'Pura di tepi tebing selatan Bali.',
            'location_name' => 'Badung, Bali',
            'latitude' => -8.8291,
            'longitude' => 115.0849,
            'created_by' => $this->admin->id,
        ]);

        $response = $this->get('/destinations/'.$dest->slug);
        $response->assertStatus(200);
        $response->assertSee('OpenStreetMap', false);
        $response->assertSee('OpenTopoMap', false);
        $response->assertSee('CartoDB Light', false);
        $response->assertSee('CartoDB Dark', false);
        $response->assertSee('map-tile-warning', false);
        $response->assertSee('https://www.google.com/maps/dir/?api=1&destination=-8.8291,115.0849', false);
    }

    public function test_catalog_dynamic_sorting_orders_destinations_correctly(): void
    {
        $freeNoReview = Destination::create([
            'name' => 'Pantai Gratis',
            'slug' => 'pantai-gratis',
            'category' => 'pantai',
            'description' => 'Pantai tanpa tiket masuk.',
            'location_name' => 'Bali',
            'latitude' => -8.7000,
            'longitude' => 115.1700,
            'price_estimate' => null,
            'created_by' => $this->admin->id,
        ]);

        $midHighRating = Destination::create([
            'name' => 'Gunung Bintang Lima',
            'slug' => 'gunung-bintang-lima',
            'category' => 'gunung',
            'description' => 'Gunung dengan rating sempurna.',
            'location_name' => 'Jawa Timur',
            'latitude' => -7.9425,
            'longitude' => 112.9530,
            'price_estimate' => 30000,
            'created_by' => $this->admin->id,
        ]);

        $expensiveMostReviewed = Destination::create([
            'name' => 'Candi Populer',
            'slug' => 'candi-populer',
            'category' => 'budaya',
            'description' => 'Destinasi paling banyak diulas.',
            'location_name' => 'Magelang',
            'latitude' => -7.6079,
            'longitude' => 110.2038,
            'price_estimate' => 120000,
            'created_by' => $this->admin->id,
        ]);

        Review::create([
            'user_id' => $this->user->id,
            'destination_id' => $midHighRating->id,
            'rating' => 5,
            'comment' => 'Luar biasa!',
        ]);

        Review::create([
            'user_id' => $this->user->id,
            'destination_id' => $expensiveMostReviewed->id,
            'rating' => 4,
            'comment' => 'Bagus sekali.',
        ]);

        Review::create([
            'user_id' => $this->admin->id,
            'destination_id' => $expensiveMostReviewed->id,
            'rating' => 4,
            'comment' => 'Sangat terawat.',
        ]);

        $this->get('/destinations?sort=harga_termurah')
            ->assertOk()
            ->assertSeeInOrder(['Pantai Gratis', 'Gunung Bintang Lima', 'Candi Populer']);

        $this->get('/destinations?sort=harga_termahal')
            ->assertOk()
            ->assertSeeInOrder(['Candi Populer', 'Gunung Bintang Lima', 'Pantai Gratis']);

        $this->get('/destinations?sort=rating_tertinggi')
            ->assertOk()
            ->assertSeeInOrder(['Gunung Bintang Lima', 'Candi Populer', 'Pantai Gratis']);

        $this->get('/destinations?sort=paling_diulas')
            ->assertOk()
            ->assertSeeInOrder(['Candi Populer', 'Gunung Bintang Lima', 'Pantai Gratis']);
    }

    public function test_catalog_multi_filter_and_malformed_query_params_are_handled_safely(): void
    {
        $beach = Destination::create([
            'name' => 'Pantai Biru',
            'slug' => 'pantai-biru',
            'category' => 'pantai',
            'description' => 'Pantai tenang.',
            'location_name' => 'Bali',
            'latitude' => -8.7100,
            'longitude' => 115.1600,
            'price_estimate' => 15000,
            'created_by' => $this->admin->id,
        ]);

        $mountain = Destination::create([
            'name' => 'Gunung Hijau',
            'slug' => 'gunung-hijau',
            'category' => 'gunung',
            'description' => 'Gunung sejuk.',
            'location_name' => 'Jawa Barat',
            'latitude' => -6.9000,
            'longitude' => 107.6000,
            'price_estimate' => 60000,
            'created_by' => $this->admin->id,
        ]);

        Destination::create([
            'name' => 'Kuliner Malam',
            'slug' => 'kuliner-malam',
            'category' => 'kuliner',
            'description' => 'Aneka makanan lezat.',
            'location_name' => 'Yogyakarta',
            'latitude' => -7.7900,
            'longitude' => 110.3600,
            'price_estimate' => 150000,
            'created_by' => $this->admin->id,
        ]);

        Review::create([
            'user_id' => $this->user->id,
            'destination_id' => $beach->id,
            'rating' => 5,
            'comment' => 'Mantap!',
        ]);

        Review::create([
            'user_id' => $this->user->id,
            'destination_id' => $mountain->id,
            'rating' => 3,
            'comment' => 'Cukup baik.',
        ]);

        // Multi-kategori
        $this->get('/destinations?category[]=pantai&category[]=gunung')
            ->assertOk()
            ->assertSee('Pantai Biru')
            ->assertSee('Gunung Hijau')
            ->assertDontSee('Kuliner Malam');

        // Swapped min_price > max_price dinormalisasi untuk query dan slider view
        $swapped = $this->get('/destinations?min_price=100000&max_price=20000');
        $swapped->assertOk()
            ->assertSee('Gunung Hijau')
            ->assertDontSee('Pantai Biru')
            ->assertDontSee('Kuliner Malam')
            ->assertViewHas('minPriceValue', 20000)
            ->assertViewHas('maxPriceValue', 100000);

        // Filter rating minimal
        $this->get('/destinations?min_rating=4')
            ->assertOk()
            ->assertSee('Pantai Biru')
            ->assertDontSee('Gunung Hijau')
            ->assertDontSee('Kuliner Malam');

        // Empty query params & legacy category=semua tidak membuat maxPriceValue jadi 0 atau hasActiveFilter true
        $emptyParams = $this->get('/destinations?category=semua&min_price=&max_price=&min_rating=');
        $emptyParams->assertOk()
            ->assertViewHas('hasActiveFilter', false)
            ->assertViewHas('maxPriceValue', 150000);

        // Query param tidak valid tidak menyebabkan redirect loop dan tetap merender 200
        $this->get('/destinations?sort=tidak_valid&category=asing&min_price=abc&min_rating=99')
            ->assertOk()
            ->assertSee('Pantai Biru')
            ->assertViewHas('currentSort', 'terbaru');
    }

    public function test_public_can_compare_active_destinations_and_rejects_invalid_or_soft_deleted(): void
    {
        $destA = Destination::create([
            'name' => 'Pantai A',
            'slug' => 'pantai-a',
            'category' => 'pantai',
            'description' => 'Pantai A.',
            'location_name' => 'Bali',
            'latitude' => -8.7185,
            'longitude' => 115.1686,
            'price_estimate' => 10000,
            'created_by' => $this->admin->id,
        ]);

        $destB = Destination::create([
            'name' => 'Gunung B',
            'slug' => 'gunung-b',
            'category' => 'gunung',
            'description' => 'Gunung B.',
            'location_name' => 'Malang',
            'latitude' => -7.9425,
            'longitude' => 112.9530,
            'price_estimate' => 35000,
            'created_by' => $this->admin->id,
        ]);

        $trashed = Destination::create([
            'name' => 'Destinasi Terhapus',
            'slug' => 'destinasi-terhapus',
            'category' => 'budaya',
            'description' => 'Sudah dihapus.',
            'location_name' => 'Solo',
            'latitude' => -7.5600,
            'longitude' => 110.8200,
            'price_estimate' => 20000,
            'created_by' => $this->admin->id,
        ]);
        $trashed->delete();

        // Bandingkan 2 destinasi aktif
        $this->get('/destinations/compare?ids[]=gunung-b&ids[]=pantai-a')
            ->assertOk()
            ->assertSeeInOrder(['Gunung B', 'Pantai A'])
            ->assertSee('Termurah')
            ->assertSee('30°C');

        // Destinasi yang di-soft-delete harus ditolak dan redirect ke katalog
        $this->get('/destinations/compare?ids[]=pantai-a&ids[]=destinasi-terhapus')
            ->assertRedirect(route('destinations.index'))
            ->assertSessionHasErrors('ids.1');

        // Kurang dari 2 destinasi harus redirect ke katalog
        $this->get('/destinations/compare?ids[]=pantai-a')
            ->assertRedirect(route('destinations.index'))
            ->assertSessionHasErrors('ids');

        // Duplikat slug harus ditolak
        $this->get('/destinations/compare?ids[]=pantai-a&ids[]=pantai-a')
            ->assertRedirect(route('destinations.index'))
            ->assertSessionHasErrors('ids.0');
    }

    public function test_destination_detail_gallery_preserves_cover_escapes_src_and_cleans_local_files_on_force_delete(): void
    {
        Storage::fake('public');

        $coverPath = UploadedFile::fake()->image('cover.jpg')->store('destinations', 'public');
        $galleryLocalPath = UploadedFile::fake()->image('galeri.jpg')->store('destinations', 'public');

        $dest = Destination::create([
            'name' => 'Pantai Galeri',
            'slug' => 'pantai-galeri',
            'category' => 'pantai',
            'description' => 'Pantai dengan banyak foto.',
            'location_name' => 'Lombok',
            'latitude' => -8.8900,
            'longitude' => 116.2800,
            'cover_image' => $coverPath,
            'created_by' => $this->admin->id,
        ]);

        $dest->images()->create([
            'path' => $galleryLocalPath,
            'sort_order' => 1,
        ]);

        $dest->images()->create([
            'path' => "https://example.com/photo's-test.jpg",
            'sort_order' => 2,
        ]);

        $response = $this->get('/destinations/'.$dest->slug);
        $response->assertOk()
            ->assertSee(asset('storage/'.$coverPath), false)
            ->assertSee(asset('storage/'.$galleryLocalPath), false)
            ->assertSee('data-src="https://example.com/photo&#039;s-test.jpg"', false)
            ->assertSee('onclick="setGalleryImage(this)"', false);

        // Soft delete lalu force delete harus menghapus cover_image dan file galeri lokal
        $dest->delete();

        $this->actingAs($this->admin)
            ->delete(route('admin.destinations.force-delete', $dest->id))
            ->assertRedirect(route('admin.destinations.trash'));

        Storage::disk('public')->assertMissing($coverPath);
        Storage::disk('public')->assertMissing($galleryLocalPath);
        $this->assertDatabaseMissing('destination_images', ['destination_id' => $dest->id]);
    }
}
