<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Review;
use App\Models\ReviewPhoto;
use App\Models\ReviewVote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
        $response = $this->actingAs($this->user)->post(
            "/destinations/{$this->destination->slug}/reviews",
            [
                'rating' => 5,
                'comment' => 'Pura di atas danau sangat magis saat berkabut!',
            ]
        );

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

        $this->actingAs($this->user)->post(
            "/destinations/{$this->destination->slug}/reviews",
            [
                'rating' => 5,
                'comment' => 'Setelah berkunjung lagi ternyata jauh lebih memukau!',
            ]
        );

        $this->assertEquals(
            1,
            Review::where('user_id', $this->user->id)
                ->where('destination_id', $this->destination->id)
                ->count()
        );

        $this->assertEquals(
            5,
            Review::where('user_id', $this->user->id)
                ->where('destination_id', $this->destination->id)
                ->first()->rating
        );
    }

    public function test_guest_cannot_submit_review(): void
    {
        $response = $this->post(
            "/destinations/{$this->destination->slug}/reviews",
            [
                'rating' => 4,
            ]
        );

        $response->assertRedirect('/login');

        $this->assertEquals(0, Review::count());
    }

    public function test_user_can_upload_up_to_three_review_photos_and_remove_them_on_update(): void
    {
        Storage::fake('public');

        $photos = [
            UploadedFile::fake()->image('pantai1.jpg'),
            UploadedFile::fake()->image('pantai2.png'),
            UploadedFile::fake()->image('pantai3.webp'),
        ];

        $this->actingAs($this->user)->post(
            "/destinations/{$this->destination->slug}/reviews",
            [
                'rating' => 5,
                'comment' => 'Pemandangan pagi hari luar biasa!',
                'photos' => $photos,
            ]
        )->assertSessionHas('success');

        $review = Review::with('photos')->firstOrFail();

        $this->assertCount(3, $review->photos);

        foreach ($review->photos as $photo) {
            Storage::disk('public')->assertExists($photo->path);
        }

        $photoToRemove = $review->photos->first();

        $replacement = UploadedFile::fake()->image('pengganti.jpg');

        $this->actingAs($this->user)->post(
            "/destinations/{$this->destination->slug}/reviews",
            [
                'rating' => 5,
                'comment' => 'Update foto dokumentasi.',
                'remove_photos' => [$photoToRemove->id],
                'photos' => [$replacement],
            ]
        )->assertSessionHas('success');

        $review->refresh()->load('photos');

        $this->assertCount(3, $review->photos);

        $this->assertDatabaseMissing('review_photos', [
            'id' => $photoToRemove->id,
        ]);

        Storage::disk('public')->assertMissing($photoToRemove->path);
    }

    public function test_review_rejects_more_than_three_photos_combined_with_existing(): void
    {
        Storage::fake('public');

        $review = Review::create([
            'user_id' => $this->user->id,
            'destination_id' => $this->destination->id,
            'rating' => 4,
            'comment' => 'Bagus',
        ]);

        ReviewPhoto::create([
            'review_id' => $review->id,
            'path' => 'review-photos/a.jpg',
            'sort_order' => 0,
        ]);

        ReviewPhoto::create([
            'review_id' => $review->id,
            'path' => 'review-photos/b.jpg',
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($this->user)->post(
            "/destinations/{$this->destination->slug}/reviews",
            [
                'rating' => 4,
                'comment' => 'Tambah 2 foto lagi',
                'photos' => [
                    UploadedFile::fake()->image('c.jpg'),
                    UploadedFile::fake()->image('d.jpg'),
                ],
            ]
        );

        $response->assertSessionHasErrors('photos');

        $this->assertCount(2, $review->fresh()->photos);
    }

    public function test_other_user_can_toggle_helpful_vote_via_ajax_and_author_cannot_self_vote(): void
    {
        $review = Review::create([
            'user_id' => $this->user->id,
            'destination_id' => $this->destination->id,
            'rating' => 5,
            'comment' => 'Tips lengkap dan sangat membantu!',
        ]);

        $otherUser = User::factory()->create();

        // Author tidak boleh memberikan vote pada ulasannya sendiri.
        $this->actingAs($this->user)
            ->postJson(route('reviews.helpful', $review))
            ->assertStatus(422)
            ->assertJson([
                'status' => 'error',
            ]);

        // Bersihkan sesi autentikasi user sebelumnya.
        // Diperlukan karena aplikasi menggunakan authenticateSessions().
        $this->flushSession();

        // User lain memberikan vote.
        $this->actingAs($otherUser)
            ->postJson(route('reviews.helpful', $review))
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'voted' => true,
                'helpful_count' => 1,
            ]);

        $this->assertDatabaseHas('review_votes', [
            'review_id' => $review->id,
            'user_id' => $otherUser->id,
        ]);

        // User yang sama membatalkan vote.
        $this->actingAs($otherUser)
            ->postJson(route('reviews.helpful', $review))
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'voted' => false,
                'helpful_count' => 0,
            ]);

        $this->assertDatabaseMissing('review_votes', [
            'review_id' => $review->id,
            'user_id' => $otherUser->id,
        ]);
    }

    public function test_destination_page_filters_reviews_by_star_and_sorts_by_helpful(): void
    {
        $userTwo = User::factory()->create();
        $userThree = User::factory()->create();

        $olderMostHelpful = Review::create([
            'user_id' => $this->user->id,
            'destination_id' => $this->destination->id,
            'rating' => 5,
            'comment' => 'Ulasan Paling Membantu',
            'created_at' => now()->subDays(5),
        ]);

        $newerLessHelpful = Review::create([
            'user_id' => $userTwo->id,
            'destination_id' => $this->destination->id,
            'rating' => 5,
            'comment' => 'Ulasan Terbaru',
            'created_at' => now()->subHour(),
        ]);

        Review::create([
            'user_id' => $userThree->id,
            'destination_id' => $this->destination->id,
            'rating' => 3,
            'comment' => 'Ulasan Tiga Bintang',
        ]);

        ReviewVote::create([
            'review_id' => $olderMostHelpful->id,
            'user_id' => $userTwo->id,
        ]);

        ReviewVote::create([
            'review_id' => $olderMostHelpful->id,
            'user_id' => $userThree->id,
        ]);

        $this->get(
            route('destinations.show', [
                'destination' => $this->destination,
                'rating' => 5,
            ])
        )
            ->assertOk()
            ->assertSee('Ulasan Paling Membantu')
            ->assertSee('Ulasan Terbaru')
            ->assertDontSee('Ulasan Tiga Bintang');

        $this->get(
            route('destinations.show', [
                'destination' => $this->destination,
                'sort' => 'helpful',
            ])
        )
            ->assertOk()
            ->assertSeeInOrder([
                'Ulasan Paling Membantu',
                'Ulasan Terbaru',
            ]);

        $this->get(
            route('destinations.show', [
                'destination' => $this->destination,
                'sort' => 'latest',
            ])
        )
            ->assertOk()
            ->assertSeeInOrder([
                'Ulasan Terbaru',
                'Ulasan Paling Membantu',
            ]);
    }

    public function test_destination_page_handles_malformed_review_query_params_and_admin_handles_empty_comment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Review::create([
            'user_id' => $this->user->id,
            'destination_id' => $this->destination->id,
            'rating' => 4,
            'comment' => null,
        ]);

        $this->get("/destinations/{$this->destination->slug}?sort[]=helpful&rating[]=5")
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('Tanpa komentar tertulis.')
            ->assertDontSee('leading-relaxed">""</p>', false);
    }
}
