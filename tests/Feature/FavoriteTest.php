<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Favorite;
use App\Models\FavoriteFolder;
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

    public function test_favorites_search_matches_name_location_or_category_only_within_the_users_collection(): void
    {
        $this->user->favorites()->create(['destination_id' => $this->destination->id]);
        $otherDestination = $this->destination->replicate();
        $otherDestination->fill(['name' => 'Bromo lainnya', 'slug' => 'bromo-lainnya'])->save();
        User::factory()->create()->favorites()->create(['destination_id' => $otherDestination->id]);

        foreach (['Teletubbies', 'Probolinggo', 'gunung'] as $query) {
            $this->actingAs($this->user)->get(route('favorites.index', ['q' => $query]))
                ->assertOk()
                ->assertSee('Bukit Teletubbies Bromo')
                ->assertDontSee('Bromo lainnya');
        }

        $this->actingAs($this->user)->get(route('favorites.index', ['q' => '<b>Denpasar</b>']))
            ->assertOk()
            ->assertSee('<b>Denpasar</b>')
            ->assertDontSee('<b>Denpasar</b>', false)
            ->assertSee('Tidak ada favorit yang cocok')
            ->assertDontSee('Bukit Teletubbies Bromo');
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

    public function test_user_can_create_update_move_and_delete_wishlist_folders(): void
    {
        $favorite = Favorite::create([
            'user_id' => $this->user->id,
            'destination_id' => $this->destination->id,
        ]);

        $createResponse = $this->actingAs($this->user)->postJson(route('favorites.folders.store'), [
            'name' => 'Trip Akhir Tahun',
            'color' => 'sky',
            'description' => 'Rencana liburan bulan Desember.',
        ]);

        $createResponse->assertStatus(201)->assertJson([
            'status' => 'success',
            'folder' => [
                'name' => 'Trip Akhir Tahun',
                'color' => 'sky',
            ],
        ]);

        $folder = FavoriteFolder::where('user_id', $this->user->id)->firstOrFail();

        $this->actingAs($this->user)->patchJson(route('favorites.move', $favorite), [
            'favorite_folder_id' => $folder->id,
        ])->assertOk()->assertJson([
            'status' => 'success',
            'folder_id' => $folder->id,
        ]);

        $this->assertEquals($folder->id, $favorite->fresh()->favorite_folder_id);

        $this->actingAs($this->user)->get(route('favorites.index', ['folder' => $folder->id]))
            ->assertOk()
            ->assertSee('Trip Akhir Tahun')
            ->assertSee('Bukit Teletubbies Bromo');

        $this->actingAs($this->user)->putJson(route('favorites.folders.update', $folder), [
            'name' => 'Wisata Romantis',
            'color' => 'rose',
        ])->assertOk()->assertJson([
            'status' => 'success',
            'folder' => [
                'name' => 'Wisata Romantis',
                'color' => 'rose',
            ],
        ]);

        $this->actingAs($this->user)->deleteJson(route('favorites.folders.destroy', $folder))
            ->assertOk()
            ->assertJson(['status' => 'success']);

        $this->assertDatabaseMissing('favorite_folders', ['id' => $folder->id]);
        $this->assertDatabaseHas('favorites', [
            'id' => $favorite->id,
            'favorite_folder_id' => null,
        ]);
    }

    public function test_user_cannot_manage_or_use_another_users_wishlist_folder(): void
    {
        $otherUser = User::factory()->create();
        $otherFolder = FavoriteFolder::create([
            'user_id' => $otherUser->id,
            'name' => 'Solo Trip Rahasia',
            'color' => 'violet',
        ]);

        $ownFavorite = Favorite::create([
            'user_id' => $this->user->id,
            'destination_id' => $this->destination->id,
        ]);

        $this->actingAs($this->user)
            ->patchJson(route('favorites.move', $ownFavorite), [
                'favorite_folder_id' => $otherFolder->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('favorite_folder_id');

        $this->actingAs($this->user)
            ->putJson(route('favorites.folders.update', $otherFolder), [
                'name' => 'Diubah',
            ])
            ->assertForbidden();

        $this->actingAs($this->user)
            ->deleteJson(route('favorites.folders.destroy', $otherFolder))
            ->assertForbidden();
    }

    public function test_favorites_index_handles_malformed_query_params_and_renders_external_gallery_images(): void
    {
        $externalUrl = 'https://images.example.com/bromo-sunrise.jpg';
        $this->destination->update(['cover_image' => $externalUrl]);
        $this->user->favorites()->create(['destination_id' => $this->destination->id]);

        $this->actingAs($this->user)
            ->get('/favorites?q[]=invalid&folder[]=999')
            ->assertOk()
            ->assertSee($externalUrl, false)
            ->assertDontSee('storage/'.$externalUrl, false);
    }
}
