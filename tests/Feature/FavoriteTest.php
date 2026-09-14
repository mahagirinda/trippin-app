<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Favorite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Destination $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'User Favorite',
            'email' => 'favorite@test.com',
            'password' => bcrypt('password'),
            'role' => 'user',
        ]);

        $this->destination = Destination::create([
            'name' => 'Bukit Teletubbies Bromo',
            'slug' => 'bukit-teletubbies-bromo',
            'category' => 'gunung',
            'description' => 'Bukit savana hijau nan asri di Bromo.',
            'location_name' => 'Probolinggo, Jatim',
            'latitude' => -7.9425,
            'longitude' => 112.9530,
            'created_by' => $this->user->id,
        ]);
    }

    public function test_user_can_toggle_favorite_via_ajax_and_view_favorites_page(): void
    {
        // 1. Toggle Add
        $responseAdd = $this->actingAs($this->user)->postJson("/destinations/{$this->destination->slug}/favorite");
        $responseAdd->assertStatus(200);
        $responseAdd->assertJson(['favorited' => true]);
        $this->assertDatabaseHas('favorites', [
            'user_id' => $this->user->id,
            'destination_id' => $this->destination->id,
        ]);

        // 2. View favorites page
        $responsePage = $this->actingAs($this->user)->get('/favorites');
        $responsePage->assertStatus(200);
        $responsePage->assertSee('Bukit Teletubbies Bromo');

        // 3. Toggle Remove
        $responseRemove = $this->actingAs($this->user)->postJson("/destinations/{$this->destination->slug}/favorite");
        $responseRemove->assertStatus(200);
        $responseRemove->assertJson(['favorited' => false]);
        $this->assertDatabaseMissing('favorites', [
            'user_id' => $this->user->id,
            'destination_id' => $this->destination->id,
        ]);
    }
}
