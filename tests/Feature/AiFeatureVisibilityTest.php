<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Itinerary;
use App\Models\ItineraryItem;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiFeatureVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    private Destination $destination;

    private Itinerary $itinerary;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([], 500),
            '*' => Http::response([], 200),
        ]);

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->user = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);

        $this->destination = Destination::create([
            'name' => 'Pantai Kuta',
            'slug' => 'pantai-kuta',
            'category' => 'pantai',
            'description' => 'Pantai ikonik dengan sunset indah di Bali.',
            'location_name' => 'Badung, Bali',
            'latitude' => -8.7185,
            'longitude' => 115.1686,
            'price_estimate' => 15000,
            'opening_hours' => '24 Jam',
            'created_by' => $this->admin->id,
        ]);

        Review::create([
            'user_id' => $this->user->id,
            'destination_id' => $this->destination->id,
            'rating' => 5,
            'comment' => 'Sunset sangat menawan dan akses mudah.',
        ]);
        Review::create([
            'user_id' => $otherUser->id,
            'destination_id' => $this->destination->id,
            'rating' => 4,
            'comment' => 'Ramai di sore hari tapi sangat seru untuk jalan santai.',
        ]);

        $this->itinerary = Itinerary::create([
            'user_id' => $this->user->id,
            'title' => 'Liburan Bali 2 Hari',
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
        ]);

        ItineraryItem::create([
            'itinerary_id' => $this->itinerary->id,
            'destination_id' => $this->destination->id,
            'day_number' => 1,
            'order_in_day' => 1,
        ]);
    }

    public function test_all_ai_ui_and_endpoints_are_hidden_when_deepseek_api_key_is_empty(): void
    {
        config(['services.deepseek.api_key' => '']);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('trippin-assistant-spotlight')
            ->assertDontSee('Trippin Assistant');

        $this->actingAs($this->user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Buka Rencana Saya')
            ->assertDontSee('Coba Trippin Assistant');

        $this->get(route('destinations.index'))
            ->assertOk()
            ->assertDontSee('aiSmartSearchForm')
            ->assertDontSee('Tanya Trippin Assistant');

        $this->get(route('destinations.show', $this->destination))
            ->assertOk()
            ->assertDontSee('aiReviewSummaryCard')
            ->assertDontSee('Ringkasan Ulasan — Trippin Assistant');

        $this->actingAs($this->user)
            ->get(route('itineraries.index'))
            ->assertOk()
            ->assertDontSee('aiItineraryModal')
            ->assertDontSee('Susun dengan Trippin Assistant');

        $this->actingAs($this->user)
            ->get(route('itineraries.show', $this->itinerary))
            ->assertOk()
            ->assertDontSee('aiTripAssistantSection')
            ->assertDontSee('Trippin Assistant');

        $this->actingAs($this->admin)
            ->get(route('admin.destinations.create'))
            ->assertOk()
            ->assertDontSee('adminAiAutofillBtn');

        $this->actingAs($this->admin)
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertDontSee('adminAiModeratePageBtn');

        // Endpoints must return 404 when API key is empty
        $this->postJson(route('ai.smart-search'), ['query' => 'pantai bali'])
            ->assertNotFound();

        $this->getJson(route('ai.destinations.review-summary', $this->destination))
            ->assertNotFound();

        $this->actingAs($this->user)
            ->getJson(route('ai.recommendations'))
            ->assertNotFound();

        $this->actingAs($this->user)
            ->postJson(route('ai.itineraries.generate'), ['days' => 2])
            ->assertNotFound();

        $this->actingAs($this->user)
            ->postJson(route('ai.itineraries.analyze', $this->itinerary))
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->postJson(route('admin.ai.destinations.autofill'), ['name' => 'Pantai Pandawa'])
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->postJson(route('admin.ai.reviews.moderate'), ['review_ids' => [Review::first()->id]])
            ->assertNotFound();
    }

    public function test_all_ai_ui_elements_appear_when_deepseek_api_key_is_configured(): void
    {
        config(['services.deepseek.api_key' => 'sk-test-configured-key']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('trippin-assistant-spotlight')
            ->assertSee('Trippin Assistant')
            ->assertSee('Asisten Perjalanan Cerdas dengan Bantuan AI')
            ->assertSee('Integrasi Login Google')
            ->assertDontSee('DeepSeek Flash');

        $this->actingAs($this->user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Coba Trippin Assistant')
            ->assertDontSee('DeepSeek Flash');

        $this->get(route('destinations.index'))
            ->assertOk()
            ->assertSee('aiSmartSearchForm')
            ->assertSee('Tanya Trippin Assistant')
            ->assertDontSee('DeepSeek Flash');

        $this->get(route('destinations.show', $this->destination))
            ->assertOk()
            ->assertSee('aiReviewSummaryCard')
            ->assertSee('Ringkasan Ulasan — Trippin Assistant')
            ->assertDontSee('DeepSeek Flash');

        $this->actingAs($this->user)
            ->get(route('itineraries.index'))
            ->assertOk()
            ->assertSee('aiItineraryModal')
            ->assertSee('Susun dengan Trippin Assistant')
            ->assertSee('ai_destinations_per_day')
            ->assertDontSee('DeepSeek Flash');

        $this->actingAs($this->user)
            ->get(route('itineraries.show', $this->itinerary))
            ->assertOk()
            ->assertSee('aiTripAssistantSection')
            ->assertSee('Trippin Assistant')
            ->assertDontSee('DeepSeek Flash');

        $this->actingAs($this->admin)
            ->get(route('admin.destinations.create'))
            ->assertOk()
            ->assertSee('adminAiAutofillBtn')
            ->assertSee('Trippin Assistant')
            ->assertDontSee('DeepSeek Flash');

        $this->actingAs($this->admin)
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('adminAiModeratePageBtn')
            ->assertSee('Trippin Assistant')
            ->assertDontSee('DeepSeek Flash');
    }
}
