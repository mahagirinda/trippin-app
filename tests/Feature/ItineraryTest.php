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

    public function test_calendar_includes_scheduled_trips_on_other_pages_only_for_the_current_user(): void
    {
        $trip = $this->user1->itineraries()->create([
            'title' => 'Liburan akhir tahun',
            'start_date' => '2026-12-31',
            'end_date' => '2027-01-02',
        ]);
        for ($index = 1; $index <= 9; $index++) {
            $this->user1->itineraries()->create(['title' => "Draf perjalanan {$index}"]);
        }
        $this->user2->itineraries()->create(['title' => 'Perjalanan pribadi', 'start_date' => '2026-12-31']);

        $this->actingAs($this->user1)->get(route('itineraries.index'))
            ->assertOk()
            ->assertViewHas('calendarTrips', fn ($trips): bool => $trips->modelKeys() === [$trip->id])
            ->assertSee('Liburan akhir tahun')
            ->assertDontSee('Perjalanan pribadi');
    }

    public function test_itinerary_list_budget_includes_default_prices_custom_budgets_and_expenses(): void
    {
        $this->dest1->update(['price_estimate' => 25000]);
        $trip = $this->user1->itineraries()->create(['title' => 'Sehari di Bali']);
        $trip->items()->create(['destination_id' => $this->dest1->id]);
        $trip->items()->create(['destination_id' => $this->dest2->id, 'custom_budget' => 50000, 'order_in_day' => 2]);
        $trip->expenses()->create(['title' => 'Sewa mobil', 'category' => 'transport', 'amount' => 300000]);

        $this->actingAs($this->user1)->get(route('itineraries.index'))
            ->assertOk()
            ->assertSee('Rp 375.000');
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

    public function test_user_can_clone_itinerary_with_items_and_custom_budgets(): void
    {
        $itinerary = Itinerary::create([
            'user_id' => $this->user1->id,
            'title' => 'Liburan Bali',
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-03',
        ]);

        ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $this->dest1->id,
            'day_number' => 1,
            'order_in_day' => 1,
            'custom_budget' => 150000,
            'budget_category' => 'transport',
            'notes' => 'Sewa motor',
        ]);

        $response = $this->actingAs($this->user1)->post("/itineraries/{$itinerary->id}/clone");

        $cloned = Itinerary::where('title', 'Liburan Bali (Salinan)')->first();
        $this->assertNotNull($cloned);
        $this->assertNotEquals($itinerary->id, $cloned->id);
        $response->assertRedirect('/itineraries/'.$cloned->id);

        $this->assertDatabaseHas('itinerary_items', [
            'itinerary_id' => $cloned->id,
            'destination_id' => $this->dest1->id,
            'custom_budget' => 150000,
            'budget_category' => 'transport',
            'notes' => 'Sewa motor',
        ]);
    }

    public function test_user_can_set_custom_budget_and_view_budget_breakdown(): void
    {
        $this->dest1->update(['price_estimate' => 25000]);

        $itinerary = Itinerary::create([
            'user_id' => $this->user1->id,
            'title' => 'Trip Budget',
        ]);

        $item1 = ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $this->dest1->id,
            'day_number' => 1,
            'order_in_day' => 1,
            'budget_category' => 'tiket',
        ]);

        $this->actingAs($this->user1)->put("/itineraries/{$itinerary->id}/items/{$item1->id}", [
            'custom_budget' => 120000,
            'budget_category' => 'kuliner',
            'notes' => 'Makan siang seafood',
        ])->assertRedirect();

        $this->assertDatabaseHas('itinerary_items', [
            'id' => $item1->id,
            'custom_budget' => 120000,
            'budget_category' => 'kuliner',
        ]);

        $response = $this->actingAs($this->user1)->get("/itineraries/{$itinerary->id}");
        $response->assertStatus(200);
        $response->assertSee('Budget Breakdown');
        $response->assertSee('120.000');
    }

    public function test_user_can_export_itinerary_pdf(): void
    {
        $itinerary = Itinerary::create([
            'user_id' => $this->user1->id,
            'title' => 'Bali PDF Export',
        ]);

        ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $this->dest1->id,
            'day_number' => 1,
            'order_in_day' => 1,
            'custom_budget' => 50000,
            'budget_category' => 'tiket',
        ]);

        $response = $this->actingAs($this->user1)->get("/itineraries/{$itinerary->id}/export-pdf");
        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
    }

    public function test_other_user_cannot_clone_export_or_optimize_someone_elses_itinerary(): void
    {
        $itinerary = Itinerary::create([
            'user_id' => $this->user1->id,
            'title' => 'Private Itinerary',
        ]);

        $this->actingAs($this->user2)
            ->post("/itineraries/{$itinerary->id}/clone")
            ->assertStatus(403);

        $this->actingAs($this->user2)
            ->get("/itineraries/{$itinerary->id}/export-pdf")
            ->assertStatus(403);

        $this->actingAs($this->user2)
            ->post("/itineraries/{$itinerary->id}/optimize")
            ->assertStatus(403);
    }

    public function test_daily_optimization_shortens_the_entire_route_even_when_the_first_stop_must_change(): void
    {
        $dest3 = Destination::create([
            'name' => 'Pantai Kuta',
            'slug' => 'pantai-kuta',
            'category' => 'pantai',
            'description' => 'Pantai sunset.',
            'location_name' => 'Badung, Bali',
            'latitude' => -8.7180,
            'longitude' => 115.1686,
            'created_by' => $this->user1->id,
        ]);

        $itinerary = Itinerary::create([
            'user_id' => $this->user1->id,
            'title' => 'Optimasi Rute Bali',
        ]);

        $itemSanur = ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $this->dest1->id,
            'day_number' => 1,
            'order_in_day' => 1,
        ]);

        $itemUbud = ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $this->dest2->id,
            'day_number' => 1,
            'order_in_day' => 2,
        ]);

        $itemKuta = ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $dest3->id,
            'day_number' => 1,
            'order_in_day' => 3,
        ]);

        foreach ([$this->dest1, $this->dest2, $dest3] as $index => $destination) {
            $itinerary->items()->create([
                'destination_id' => $destination->id, 'day_number' => 2, 'order_in_day' => $index + 1,
            ]);
        }

        $this->actingAs($this->user1)
            ->post(route('itineraries.optimize', $itinerary), ['day_number' => 1])
            ->assertRedirect()
            ->assertSessionHas('success', 'Rute hari ke-1 diperbarui. Jarak berkurang 13,27 km.');

        $items = $itinerary->items()->where('day_number', 1)->get();
        $this->assertSame([$itemUbud->id, $itemSanur->id, $itemKuta->id], $items->modelKeys());
        $this->assertSame([null, 28, 16], $items->pluck('estimated_travel_minutes')->all());
        $this->assertSame(
            [$this->dest1->id, $this->dest2->id, $dest3->id],
            $itinerary->items()->where('day_number', 2)->pluck('destination_id')->all()
        );
    }

    public function test_optimization_preserves_equal_routes_and_reports_when_there_is_no_shorter_route(): void
    {
        $trip = $this->user1->itineraries()->create(['title' => 'Rute sudah singkat']);
        foreach ([$this->dest1, $this->dest1, $this->dest2] as $index => $destination) {
            $trip->items()->create(['destination_id' => $destination->id, 'order_in_day' => $index + 1]);
        }
        $original = $trip->items->modelKeys();

        $this->actingAs($this->user1)->post(route('itineraries.optimize', $trip))
            ->assertRedirect()
            ->assertSessionHas('info', 'Urutan tetap. Tidak ditemukan rute yang lebih pendek.')
            ->assertSessionMissing('success');

        $this->assertSame($original, $trip->items()->get()->modelKeys());
    }

    public function test_two_stops_do_not_produce_a_false_optimization_success(): void
    {
        $trip = $this->user1->itineraries()->create(['title' => 'Dua destinasi']);
        $trip->items()->create(['destination_id' => $this->dest1->id]);
        $trip->items()->create(['destination_id' => $this->dest2->id, 'order_in_day' => 2]);

        $this->actingAs($this->user1)->post(route('itineraries.optimize', $trip))
            ->assertRedirect()
            ->assertSessionHas('info')
            ->assertSessionMissing('success');
    }

    public function test_optimization_shortens_long_days_without_losing_stops(): void
    {
        $trip = $this->user1->itineraries()->create(['title' => 'Tur panjang']);
        $stations = [];
        foreach ([0, 1, 2, 7, 6, 5, 4, 3, 8, 9, 10, 11, 12] as $index => $position) {
            $destination = $this->dest1->replicate();
            $destination->fill(['slug' => "halte-{$position}", 'latitude' => 0, 'longitude' => 110 + $position / 100])->save();
            $trip->items()->create(['destination_id' => $destination->id, 'order_in_day' => $index + 1]);
            $stations[$position] = $destination->id;
        }
        ksort($stations);

        $this->actingAs($this->user1)->post(route('itineraries.optimize', $trip))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(array_values($stations), $trip->items()->pluck('destination_id')->all());
    }

    public function test_user_can_add_and_remove_multi_category_expenses(): void
    {
        $itinerary = Itinerary::create([
            'user_id' => $this->user1->id,
            'title' => 'Trip Multi Kategori',
        ]);

        $this->actingAs($this->user1)->post("/itineraries/{$itinerary->id}/expenses", [
            'title' => 'Hotel Ubud 2 Malam',
            'category' => 'akomodasi',
            'amount' => 800000,
            'day_number' => null,
        ])->assertRedirect();

        $this->actingAs($this->user1)->post("/itineraries/{$itinerary->id}/expenses", [
            'title' => 'Sewa Mobil Harian',
            'category' => 'transport',
            'amount' => 350000,
            'day_number' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('itinerary_expenses', [
            'itinerary_id' => $itinerary->id,
            'title' => 'Hotel Ubud 2 Malam',
            'category' => 'akomodasi',
            'amount' => 800000,
        ]);

        $response = $this->actingAs($this->user1)->get("/itineraries/{$itinerary->id}");
        $response->assertStatus(200);
        $response->assertSee('1.150.000');
        $response->assertSee('Hotel Ubud 2 Malam');
        $response->assertSee('Sewa Mobil Harian');

        $expense = $itinerary->expenses()->first();
        $this->actingAs($this->user1)
            ->delete("/itineraries/{$itinerary->id}/expenses/{$expense->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('itinerary_expenses', ['id' => $expense->id]);
    }

    public function test_user_can_view_print_friendly_itinerary(): void
    {
        $itinerary = Itinerary::create([
            'user_id' => $this->user1->id,
            'title' => 'Print Ready Trip',
        ]);

        ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $this->dest1->id,
            'day_number' => 1,
            'order_in_day' => 1,
        ]);

        $response = $this->actingAs($this->user1)->get("/itineraries/{$itinerary->id}/print");
        $response->assertStatus(200);
        $response->assertSee('Print Ready Trip');
        $response->assertSee('Pantai Sanur');
        $response->assertSee('-8.68820');
        $response->assertSee('115.26380');
    }
}
