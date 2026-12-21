<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Itinerary;
use App\Models\ItineraryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ItineraryTest extends TestCase
{
    use RefreshDatabase;

    protected User $user1;

    protected User $user2;

    protected Destination $dest1;

    protected Destination $dest2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user1 = User::create([
            'name' => 'Wisatawan Satu',
            'email' => 'user1@test.com',
            'password' => bcrypt('password'),
            'role' => 'user',
        ]);

        $this->user2 = User::create([
            'name' => 'Wisatawan Dua',
            'email' => 'user2@test.com',
            'password' => bcrypt('password'),
            'role' => 'user',
        ]);

        $this->dest1 = Destination::create([
            'name' => 'Pantai Sanur',
            'slug' => 'pantai-sanur',
            'category' => 'pantai',
            'description' => 'Pantai matahari terbit.',
            'location_name' => 'Denpasar, Bali',
            'latitude' => -8.6882,
            'longitude' => 115.2638,
            'created_by' => $this->user1->id,
        ]);

        $this->dest2 = Destination::create([
            'name' => 'Ubud Monkey Forest',
            'slug' => 'ubud-monkey-forest',
            'category' => 'budaya',
            'description' => 'Hutan sakral kera Ubud.',
            'location_name' => 'Gianyar, Bali',
            'latitude' => -8.5188,
            'longitude' => 115.2584,
            'created_by' => $this->user1->id,
        ]);
    }

    public function test_user_can_create_itinerary(): void
    {
        $response = $this->actingAs($this->user1)->post('/itineraries', [
            'title' => 'Eksplorasi Bali Selatan',
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-04',
        ]);

        $itinerary = Itinerary::where('title', 'Eksplorasi Bali Selatan')->first();
        $this->assertNotNull($itinerary);
        $this->assertEquals($this->user1->id, $itinerary->user_id);
        $response->assertRedirect('/itineraries/'.$itinerary->id);
    }

    public function test_user_can_add_item_to_itinerary(): void
    {
        $itinerary = Itinerary::create([
            'user_id' => $this->user1->id,
            'title' => 'Weekend Gateway',
        ]);

        $response = $this->actingAs($this->user1)->postJson("/itineraries/{$itinerary->id}/items", [
            'destination_id' => $this->dest1->id,
            'day_number' => 1,
            'notes' => 'Tiba pagi hari',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('itinerary_items', [
            'itinerary_id' => $itinerary->id,
            'destination_id' => $this->dest1->id,
            'day_number' => 1,
            'notes' => 'Tiba pagi hari',
        ]);
    }

    public function test_user_can_reorder_and_delete_item(): void
    {
        $itinerary = Itinerary::create([
            'user_id' => $this->user1->id,
            'title' => 'Bali Tour',
        ]);

        $item1 = ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $this->dest1->id,
            'day_number' => 1,
            'order_in_day' => 1,
        ]);

        $item2 = ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $this->dest2->id,
            'day_number' => 1,
            'order_in_day' => 2,
        ]);

        // Pindahkan item2 naik (up)
        $this->actingAs($this->user1)->put("/itineraries/{$itinerary->id}/items/{$item2->id}", [
            'direction' => 'up',
        ]);

        $this->assertEquals(1, $item2->fresh()->order_in_day);
        $this->assertEquals(2, $item1->fresh()->order_in_day);

        // Hapus item
        $this->actingAs($this->user1)->delete("/itineraries/{$itinerary->id}/items/{$item1->id}");
        $this->assertDatabaseMissing('itinerary_items', ['id' => $item1->id]);
    }

    public function test_other_user_cannot_access_or_modify_someone_elses_itinerary(): void
    {
        $itinerary = Itinerary::create([
            'user_id' => $this->user1->id,
            'title' => 'Private Plan',
        ]);

        // User2 mencoba melihat itinerary User1
        $response = $this->actingAs($this->user2)->get("/itineraries/{$itinerary->id}");
        $response->assertStatus(403);

        // User2 mencoba menambah item ke itinerary User1
        $responseAdd = $this->actingAs($this->user2)->post("/itineraries/{$itinerary->id}/items", [
            'destination_id' => $this->dest1->id,
            'day_number' => 1,
        ]);
        $responseAdd->assertStatus(403);
    }

    public function test_user_can_fetch_weather_for_itinerary(): void
    {
        Http::fake([
            '*open-meteo.com*' => Http::response([
                'daily' => [
                    'time' => [now()->addDays(1)->format('Y-m-d')],
                    'weather_code' => [0],
                    'temperature_2m_max' => [31.5],
                    'temperature_2m_min' => [25.0],
                    'precipitation_probability_max' => [10],
                    'wind_speed_10m_max' => [12.0],
                ],
            ], 200),
        ]);

        $itinerary = Itinerary::create([
            'user_id' => $this->user1->id,
            'title' => 'Trip Cuaca',
            'start_date' => now()->addDays(1)->format('Y-m-d'),
        ]);

        $item = ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $this->dest1->id,
            'day_number' => 1,
            'order_in_day' => 1,
        ]);

        $response = $this->actingAs($this->user1)->getJson("/itineraries/{$itinerary->id}/weather");

        $response->assertStatus(200);
        $response->assertJsonPath('status', 'success');
        $response->assertJsonPath('itinerary_id', $itinerary->id);
        $response->assertJsonPath("weather.{$item->id}.available", true);
        $response->assertJsonPath("weather.{$item->id}.temperature", 28.3);
        $response->assertJsonPath("weather.{$item->id}.description", 'Cerah Berawan');
    }

    public function test_other_user_cannot_fetch_weather_for_someone_elses_itinerary(): void
    {
        $itinerary = Itinerary::create([
            'user_id' => $this->user1->id,
            'title' => 'Private Weather Plan',
        ]);

        $response = $this->actingAs($this->user2)->getJson("/itineraries/{$itinerary->id}/weather");
        $response->assertStatus(403);
    }

    public function test_unauthenticated_user_cannot_fetch_itinerary_weather(): void
    {
        $itinerary = Itinerary::create([
            'user_id' => $this->user1->id,
            'title' => 'Guest Weather Plan',
        ]);

        $response = $this->getJson("/itineraries/{$itinerary->id}/weather");
        $response->assertStatus(401);
    }

    public function test_itinerary_weather_endpoint_includes_multi_day_forecast_for_date_range(): void
    {
        $startDate = now()->addDays(1)->format('Y-m-d');
        $endDate = now()->addDays(3)->format('Y-m-d');

        Http::fake([
            '*open-meteo.com*' => Http::response([
                'daily' => [
                    'time' => [
                        now()->addDays(1)->format('Y-m-d'),
                        now()->addDays(2)->format('Y-m-d'),
                        now()->addDays(3)->format('Y-m-d'),
                    ],
                    'weather_code' => [0, 2, 61],
                    'temperature_2m_max' => [31.0, 30.0, 28.0],
                    'temperature_2m_min' => [25.0, 24.0, 23.0],
                    'precipitation_probability_max' => [10, 30, 70],
                    'wind_speed_10m_max' => [12.0, 14.0, 18.0],
                ],
            ], 200),
        ]);

        $itinerary = Itinerary::create([
            'user_id' => $this->user1->id,
            'title' => 'Bali 3 Hari',
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        $item1 = ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $this->dest1->id,
            'day_number' => 1,
            'order_in_day' => 1,
        ]);

        $item2 = ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $this->dest1->id,
            'day_number' => 3,
            'order_in_day' => 1,
        ]);

        $response = $this->actingAs($this->user1)->getJson("/itineraries/{$itinerary->id}/weather");

        $response->assertStatus(200);
        $response->assertJsonPath('forecast.available', true);
        $response->assertJsonPath('forecast.days_count', 3);
        $response->assertJsonPath('forecast.location_label', 'Pantai Sanur');
        $response->assertJsonPath("weather.{$item1->id}.description", 'Cerah Berawan');
        $response->assertJsonPath("weather.{$item2->id}.description", 'Hujan');

        // Koordinat destinasi sama cukup 1 kali request HTTP ke Open-Meteo
        Http::assertSentCount(1);
    }

    public function test_itinerary_weather_endpoint_returns_fallback_when_api_fails(): void
    {
        Http::fake([
            '*open-meteo.com*' => Http::response('Service Unavailable', 503),
        ]);

        $itinerary = Itinerary::create([
            'user_id' => $this->user1->id,
            'title' => 'Trip Offline',
            'start_date' => now()->addDays(1)->format('Y-m-d'),
            'end_date' => now()->addDays(2)->format('Y-m-d'),
        ]);

        ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $this->dest1->id,
            'day_number' => 1,
            'order_in_day' => 1,
        ]);

        $response = $this->actingAs($this->user1)->getJson("/itineraries/{$itinerary->id}/weather");

        $response->assertStatus(200);
        $response->assertJsonPath('forecast.available', false);
        $response->assertJsonPath('forecast.fallback_reason', 'api_error');
    }

    public function test_itinerary_show_renders_route_polyline_map_and_basemap_providers(): void
    {
        $itinerary = Itinerary::create([
            'user_id' => $this->user1->id,
            'title' => 'Rute Bali Polyline',
        ]);

        ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $this->dest1->id,
            'day_number' => 1,
            'order_in_day' => 1,
        ]);

        ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $this->dest2->id,
            'day_number' => 1,
            'order_in_day' => 2,
        ]);

        $response = $this->actingAs($this->user1)->get("/itineraries/{$itinerary->id}");

        $response->assertStatus(200);
        $response->assertSee('Peta Rute Perjalanan');
        $response->assertSee('Semua Hari');
        $response->assertSee('Hari 1');
        $response->assertSee('OpenStreetMap', false);
        $response->assertSee('OpenTopoMap', false);
        $response->assertSee('CartoDB Light', false);
        $response->assertSee('CartoDB Dark', false);
        $response->assertSee('itinerary-map-tile-warning', false);
        $response->assertSee('Pantai Sanur', false);
        $response->assertSee('Ubud Monkey Forest', false);
        $response->assertSee('"order_in_day":1', false);
        $response->assertSee('"order_in_day":2', false);
        $response->assertSee('Rute di Google Maps');
        $response->assertSee('https://www.google.com/maps/dir/?api=1', false);
    }
}
