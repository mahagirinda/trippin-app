<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Favorite;
use App\Models\Itinerary;
use App\Models\ItineraryItem;
use App\Models\Review;
use App\Models\User;
use App\Services\MapsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAnalyticsBulkTrashTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->user = User::factory()->create(['role' => 'user']);
    }

    private function createDestination(array $overrides = []): Destination
    {
        static $counter = 1;
        $seq = $counter++;

        return Destination::create(array_merge([
            'name' => "Destinasi {$seq}",
            'slug' => "destinasi-{$seq}",
            'category' => 'pantai',
            'description' => 'Deskripsi destinasi wisata.',
            'location_name' => 'Bali',
            'latitude' => -8.6500,
            'longitude' => 115.2167,
            'price_estimate' => 25000,
            'opening_hours' => '08:00 - 17:00 WITA',
            'created_by' => $this->admin->id,
        ], $overrides));
    }

    public function test_non_admin_cannot_access_analytics_csv_bulk_or_trash_endpoints(): void
    {
        $destination = $this->createDestination();
        $destination->delete();

        $this->actingAs($this->user)->get('/admin/analytics')->assertForbidden();
        $this->actingAs($this->user)->get('/admin/destinations/export')->assertForbidden();
        $this->actingAs($this->user)->get('/admin/destinations/import/template')->assertForbidden();
        $this->actingAs($this->user)->post('/admin/destinations/import')->assertForbidden();
        $this->actingAs($this->user)->post('/admin/destinations/bulk-action')->assertForbidden();
        $this->actingAs($this->user)->get('/admin/destinations/trash')->assertForbidden();
        $this->actingAs($this->user)->post("/admin/destinations/trash/{$destination->id}/restore")->assertForbidden();
        $this->actingAs($this->user)->delete("/admin/destinations/trash/{$destination->id}/force-delete")->assertForbidden();
        $this->actingAs($this->user)->delete('/admin/destinations/trash/empty')->assertForbidden();
    }

    public function test_admin_analytics_returns_consistent_metrics_excluding_trashed_destinations(): void
    {
        $activeBeach = $this->createDestination(['name' => 'Pantai Kuta', 'slug' => 'pantai-kuta', 'category' => 'pantai']);
        $trashedMountain = $this->createDestination(['name' => 'Gunung Agung', 'slug' => 'gunung-agung', 'category' => 'gunung']);

        Review::create([
            'user_id' => $this->user->id,
            'destination_id' => $activeBeach->id,
            'rating' => 5,
            'comment' => 'Sangat indah.',
        ]);

        Review::create([
            'user_id' => $this->user->id,
            'destination_id' => $trashedMountain->id,
            'rating' => 1,
            'comment' => 'Ulasan untuk destinasi yang akan dihapus.',
        ]);

        $trashedMountain->delete();

        $response = $this->actingAs($this->admin)->getJson('/admin/analytics?months=3');

        $response->assertOk()
            ->assertJsonPath('category_distribution.total', 1)
            ->assertJsonPath('category_distribution.data', [1, 0, 0, 0, 0])
            ->assertJsonPath('satisfaction_rating.total_reviews', 1)
            ->assertJsonPath('satisfaction_rating.overall_average', 5)
            ->assertJsonPath('satisfaction_rating.star_distribution.counts', [0, 0, 0, 0, 1])
            ->assertJsonPath('satisfaction_rating.per_category.counts', [1, 0, 0, 0, 0])
            ->assertJsonPath('data_growth.months', 3);

        // Invalid months falls back to 6
        $this->actingAs($this->admin)
            ->getJson('/admin/analytics?months=99')
            ->assertOk()
            ->assertJsonPath('data_growth.months', 6);
    }

    public function test_admin_can_export_download_template_and_import_csv(): void
    {
        $this->createDestination([
            'name' => '=HYPERLINK("http://evil.test")',
            'slug' => 'formula-test',
            'category' => 'budaya',
        ]);

        $exportResponse = $this->actingAs($this->admin)->get('/admin/destinations/export');
        $exportResponse->assertOk();
        $exportContent = $exportResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $exportContent);
        $this->assertStringContainsString("'=HYPERLINK", $exportContent);

        $templateResponse = $this->actingAs($this->admin)->get('/admin/destinations/import/template');
        $templateResponse->assertOk();
        $this->assertStringContainsString('Pura Tanah Lot', $templateResponse->streamedContent());

        // Semicolon CSV with Indonesian header aliases, a duplicate row, decimal price, and an invalid row
        $csv = implode("\n", [
            'nama;kategori;lokasi;lintang;bujur;harga;jam_buka;deskripsi',
            'Pantai Sanur;pantai;Denpasar, Bali;-8,6882;115,2638;Rp 10.000;24 Jam;Pantai sunrise tenang.',
            'Pantai Sanur;pantai;Denpasar, Bali;-8,6882;115,2638;10000;24 Jam;Duplikat dalam file.',
            'Gunung Batur;gunung;Bangli, Bali;-8.2422;115.3752;25000.00;04:00 - 18:00;Trekking matahari terbit.',
            'Tempat Invalid;tidak_valid;Bali;999;115;gratis;;Kategori dan koordinat invalid.',
        ]);

        $file = UploadedFile::fake()->createWithContent('destinasi.csv', $csv);

        $importResponse = $this->actingAs($this->admin)->post('/admin/destinations/import', [
            'file' => $file,
            'skip_duplicates' => '1',
        ]);

        $importResponse->assertRedirect(route('admin.destinations.index'));
        $importResponse->assertSessionHas('import_summary', function (array $summary): bool {
            return $summary['imported'] === 2
                && $summary['skipped'] === 1
                && $summary['failed'] === 1;
        });

        $this->assertDatabaseHas('destinations', [
            'name' => 'Pantai Sanur',
            'category' => 'pantai',
            'price_estimate' => 10000,
        ]);
        $this->assertDatabaseHas('destinations', [
            'name' => 'Gunung Batur',
            'category' => 'gunung',
            'price_estimate' => 25000,
        ]);
    }

    public function test_admin_can_bulk_update_category_and_bulk_soft_delete_destinations(): void
    {
        $first = $this->createDestination(['name' => 'Spot Satu', 'slug' => 'spot-satu', 'category' => 'pantai']);
        $second = $this->createDestination(['name' => 'Spot Dua', 'slug' => 'spot-dua', 'category' => 'gunung']);

        $this->actingAs($this->admin)
            ->get('/admin/destinations')
            ->assertOk()
            ->assertSee('Manajemen Destinasi Wisata')
            ->assertSee('Spot Satu');

        $this->actingAs($this->admin)
            ->post('/admin/destinations/bulk-action', [
                'action' => 'update_category',
                'category' => 'kuliner',
                'ids' => [$first->id, $second->id],
            ])
            ->assertRedirect(route('admin.destinations.index'))
            ->assertSessionHas('success');

        $this->assertSame('kuliner', $first->fresh()->category);
        $this->assertSame('kuliner', $second->fresh()->category);

        $this->actingAs($this->admin)
            ->post('/admin/destinations/bulk-action', [
                'action' => 'delete',
                'ids' => [$first->id, $second->id],
            ])
            ->assertRedirect(route('admin.destinations.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('destinations', ['id' => $first->id]);
        $this->assertSoftDeleted('destinations', ['id' => $second->id]);

        // Bulk action rejects IDs that are already in trash
        $this->actingAs($this->admin)
            ->post('/admin/destinations/bulk-action', [
                'action' => 'delete',
                'ids' => [$first->id],
            ])
            ->assertSessionHasErrors('ids.0');
    }

    public function test_admin_can_manage_trash_restore_force_delete_and_empty_trash(): void
    {
        Storage::fake('public');

        $coverPathA = 'destinations/a.jpg';
        $coverPathB = 'destinations/b.jpg';
        Storage::disk('public')->put($coverPathA, 'fake-image-a');
        Storage::disk('public')->put($coverPathB, 'fake-image-b');

        $restorable = $this->createDestination(['name' => 'Pura Besakih', 'slug' => 'pura-besakih', 'cover_image' => $coverPathA]);
        $forceDeletable = $this->createDestination(['name' => 'Pantai Lovina', 'slug' => 'pantai-lovina', 'cover_image' => $coverPathB]);
        $emptyTarget = $this->createDestination(['name' => 'Air Terjun Sekumpul', 'slug' => 'air-terjun-sekumpul']);

        $restorable->delete();
        $forceDeletable->delete();
        $emptyTarget->delete();

        $this->actingAs($this->admin)
            ->get('/admin/destinations/trash')
            ->assertOk()
            ->assertSee('Pura Besakih')
            ->assertSee('Pantai Lovina');

        // MapsService does not collide with trashed destination slug
        $mapsService = app(MapsService::class);
        $imported = $mapsService->findOrCreateFromMap([
            'name' => 'Pura Besakih',
            'location_name' => 'Karangasem, Bali',
            'latitude' => -8.3743,
            'longitude' => 115.4509,
            'category' => 'budaya',
        ], $this->admin->id);
        $this->assertSame('pura-besakih-1', $imported->slug);

        // Restore
        $this->actingAs($this->admin)
            ->post("/admin/destinations/trash/{$restorable->id}/restore")
            ->assertRedirect(route('admin.destinations.trash'));
        $this->assertNotSoftDeleted('destinations', ['id' => $restorable->id]);
        Storage::disk('public')->assertExists($coverPathA);

        // Force delete cleans up cover image
        $this->actingAs($this->admin)
            ->delete("/admin/destinations/trash/{$forceDeletable->id}/force-delete")
            ->assertRedirect(route('admin.destinations.trash'));
        $this->assertDatabaseMissing('destinations', ['id' => $forceDeletable->id]);
        Storage::disk('public')->assertMissing($coverPathB);

        // Empty trash removes remaining trashed item
        $this->actingAs($this->admin)
            ->delete('/admin/destinations/trash/empty')
            ->assertRedirect(route('admin.destinations.trash'));
        $this->assertDatabaseMissing('destinations', ['id' => $emptyTarget->id]);
        $this->assertSame(0, Destination::onlyTrashed()->count());
    }

    public function test_soft_deleted_destination_does_not_break_reviews_itineraries_or_favorites_views(): void
    {
        $destination = $this->createDestination(['name' => 'Danau Beratan', 'slug' => 'danau-beratan']);

        Review::create([
            'user_id' => $this->user->id,
            'destination_id' => $destination->id,
            'rating' => 4,
            'comment' => 'Sejuk dan nyaman.',
        ]);

        Favorite::create([
            'user_id' => $this->user->id,
            'destination_id' => $destination->id,
        ]);

        $itinerary = Itinerary::create([
            'user_id' => $this->user->id,
            'title' => 'Liburan Bedugul',
            'start_date' => '2026-12-25',
            'end_date' => '2026-12-26',
        ]);

        ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $destination->id,
            'day_number' => 1,
            'order_in_day' => 1,
        ]);

        $destination->delete();

        $this->actingAs($this->admin)
            ->get('/admin/reviews')
            ->assertOk()
            ->assertSee('Destinasi Terhapus');

        $this->actingAs($this->admin)
            ->get("/admin/itineraries/{$itinerary->id}")
            ->assertOk()
            ->assertSee('Destinasi Terhapus');

        $this->actingAs($this->user)
            ->get('/itineraries')
            ->assertOk()
            ->assertSee('Destinasi tidak tersedia');

        $this->actingAs($this->user)
            ->get("/itineraries/{$itinerary->id}")
            ->assertOk()
            ->assertSee('Destinasi tidak tersedia');

        $this->actingAs($this->user)
            ->get('/favorites')
            ->assertOk()
            ->assertDontSee('Danau Beratan');
    }
}
