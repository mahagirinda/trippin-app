<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
                ]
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

        $response = $this->get('/destinations/' . $dest->slug);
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
        $responseUpdate = $this->actingAs($this->admin)->put('/admin/destinations/' . $dest->slug, [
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

        // 3. Delete
        $destUpdated = Destination::find($dest->id);
        $responseDelete = $this->actingAs($this->admin)->delete('/admin/destinations/' . $destUpdated->slug);
        $responseDelete->assertRedirect('/admin/destinations');
        $this->assertDatabaseMissing('destinations', ['id' => $dest->id]);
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
}
