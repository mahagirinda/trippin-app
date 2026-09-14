<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Destination $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Reviewer Test',
            'email' => 'reviewer@test.com',
            'password' => bcrypt('password'),
            'role' => 'user',
        ]);

        $this->destination = Destination::create([
            'name' => 'Danau Bedugul',
            'slug' => 'danau-bedugul',
            'category' => 'budaya',
            'description' => 'Danau Beratan di Bedugul Bali.',
            'location_name' => 'Tabanan, Bali',
            'latitude' => -8.2750,
            'longitude' => 115.1666,
            'created_by' => $this->user->id,
        ]);
    }

    public function test_user_can_submit_review_and_average_rating_updates(): void
    {
        $response = $this->actingAs($this->user)->post("/destinations/{$this->destination->slug}/reviews", [
            'rating' => 5,
            'comment' => 'Pura di atas danau sangat magis saat berkabut!',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('reviews', [
            'user_id' => $this->user->id,
            'destination_id' => $this->destination->id,
            'rating' => 5,
            'comment' => 'Pura di atas danau sangat magis saat berkabut!',
        ]);

        $this->assertEquals(5.0, $this->destination->fresh()->average_rating);
    }

    public function test_resubmitting_review_updates_existing_review(): void
    {
        Review::create([
            'user_id' => $this->user->id,
            'destination_id' => $this->destination->id,
            'rating' => 3,
            'comment' => 'Cukup bagus',
        ]);

        $this->actingAs($this->user)->post("/destinations/{$this->destination->slug}/reviews", [
            'rating' => 5,
            'comment' => 'Setelah berkunjung lagi ternyata jauh lebih memukau!',
        ]);

        $this->assertEquals(1, Review::where('user_id', $this->user->id)->where('destination_id', $this->destination->id)->count());
        $this->assertEquals(5, Review::where('user_id', $this->user->id)->where('destination_id', $this->destination->id)->first()->rating);
    }

    public function test_guest_cannot_submit_review(): void
    {
        $response = $this->post("/destinations/{$this->destination->slug}/reviews", [
            'rating' => 4,
        ]);

        $response->assertRedirect('/login');
        $this->assertEquals(0, Review::count());
    }
}
