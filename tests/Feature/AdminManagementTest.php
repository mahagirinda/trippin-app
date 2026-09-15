<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Itinerary;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_dashboard_or_management(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get('/admin')->assertStatus(403);
        $this->actingAs($user)->get('/admin/users')->assertStatus(403);
        $this->actingAs($user)->get('/admin/itineraries')->assertStatus(403);
        $this->actingAs($user)->get('/admin/reviews')->assertStatus(403);
        $this->actingAs($user)->get('/admin/destinations/import-maps')->assertStatus(403);
    }

    public function test_admin_can_access_dashboard_and_view_metrics(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertStatus(200);
        $response->assertSee('Tripin Admin');
        $response->assertSee('Selamat Datang');
    }

    public function test_admin_can_manage_users(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['name' => 'Budi Traveler', 'role' => 'user']);

        // View users list
        $response = $this->actingAs($admin)->get('/admin/users');
        $response->assertStatus(200);
        $response->assertSee('Budi Traveler');

        // Edit user role to admin
        $updateResponse = $this->actingAs($admin)->put("/admin/users/{$user->id}", [
            'name' => 'Budi Promoted',
            'email' => $user->email,
            'role' => 'admin',
        ]);
        $updateResponse->assertRedirect('/admin/users');
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Budi Promoted',
            'role' => 'admin',
        ]);

        // Delete user
        $deleteResponse = $this->actingAs($admin)->delete("/admin/users/{$user->id}");
        $deleteResponse->assertRedirect('/admin/users');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_cannot_delete_self(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->delete("/admin/users/{$admin->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_can_view_and_delete_any_itinerary(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $itinerary = Itinerary::create([
            'user_id' => $user->id,
            'title' => 'Rencana Liburan Rahasia',
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-03',
        ]);

        // List itineraries
        $listResponse = $this->actingAs($admin)->get('/admin/itineraries');
        $listResponse->assertStatus(200);
        $listResponse->assertSee('Rencana Liburan Rahasia');

        // Show itinerary detail
        $showResponse = $this->actingAs($admin)->get("/admin/itineraries/{$itinerary->id}");
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Rencana Liburan Rahasia');

        // Delete itinerary
        $deleteResponse = $this->actingAs($admin)->delete("/admin/itineraries/{$itinerary->id}");
        $deleteResponse->assertRedirect('/admin/itineraries');
        $this->assertDatabaseMissing('itineraries', ['id' => $itinerary->id]);
    }

    public function test_admin_can_view_and_moderate_reviews(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $destination = Destination::create([
            'name' => 'Pantai Pandawa',
            'slug' => 'pantai-pandawa',
            'category' => 'pantai',
            'description' => 'Pantai indah berpasir putih.',
            'location_name' => 'Badung, Bali',
            'latitude' => -8.8451,
            'longitude' => 115.1866,
            'created_by' => $admin->id,
        ]);

        $review = Review::create([
            'user_id' => $user->id,
            'destination_id' => $destination->id,
            'rating' => 1,
            'comment' => 'Spam komentar tidak pantas',
        ]);

        // List reviews
        $listResponse = $this->actingAs($admin)->get('/admin/reviews');
        $listResponse->assertStatus(200);
        $listResponse->assertSee('Spam komentar tidak pantas');

        // Delete review
        $deleteResponse = $this->actingAs($admin)->delete("/admin/reviews/{$review->id}");
        $deleteResponse->assertRedirect('/admin/reviews');
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }
}
