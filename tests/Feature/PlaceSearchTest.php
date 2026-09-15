<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Itinerary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlaceSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_search_places_for_tom_select(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Destination::create([
            'name' => 'Pantai Sanur Indah',
            'slug' => 'pantai-sanur-indah',
            'category' => 'pantai',
            'description' => 'Pantai sunrise di Denpasar.',
            'location_name' => 'Denpasar, Bali',
            'latitude' => -8.6705,
            'longitude' => 115.2625,
            'created_by' => $admin->id,
        ]);

        $response = $this->getJson('/places/search?q=Sanur');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'results' => [
                '*' => ['value', 'text', 'name', 'location_name', 'category', 'source'],
            ],
        ]);
        $response->assertSee('Pantai Sanur Indah');
    }

    public function test_can_import_or_create_destination_from_maps(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $payload = [
            'name' => 'Candi Sewu Klaten',
            'location_name' => 'Klaten, Jawa Tengah',
            'latitude' => -7.7439,
            'longitude' => 110.4932,
            'category' => 'budaya',
            'description' => 'Kompleks candi Buddha megah dekat Prambanan.',
        ];

        $response = $this->actingAs($user)->postJson('/places/import-or-create', $payload);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('destinations', [
            'name' => 'Candi Sewu Klaten',
            'category' => 'budaya',
        ]);
    }

    public function test_can_add_item_to_itinerary_using_map_payload(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $itinerary = Itinerary::create([
            'user_id' => $user->id,
            'title' => 'Wisata Jogja-Klaten',
            'start_date' => '2026-11-10',
            'end_date' => '2026-11-12',
        ]);

        $mapData = [
            'name' => 'Kawah Sikidang Dieng',
            'location_name' => 'Banjarnegara, Jawa Tengah',
            'latitude' => -7.2185,
            'longitude' => 109.9072,
            'category' => 'gunung',
            'description' => 'Kawah vulkanik aktif di dataran tinggi Dieng.',
        ];

        $encoded = 'map:'.base64_encode(json_encode($mapData));

        $response = $this->actingAs($user)->post("/itineraries/{$itinerary->id}/items", [
            'destination_id' => $encoded,
            'day_number' => 1,
            'notes' => 'Datang pagi hari sebelum berasap tebal',
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('destinations', [
            'name' => 'Kawah Sikidang Dieng',
        ]);

        $destination = Destination::where('name', 'Kawah Sikidang Dieng')->first();

        $this->assertDatabaseHas('itinerary_items', [
            'itinerary_id' => $itinerary->id,
            'destination_id' => $destination->id,
            'day_number' => 1,
            'notes' => 'Datang pagi hari sebelum berasap tebal',
        ]);
    }
}
