<?php

namespace Tests\Unit;

use App\Http\Requests\StoreReviewRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ReviewValidationTest extends TestCase
{
    public function test_rating_between_one_and_five_is_valid(): void
    {
        $request = new StoreReviewRequest;
        $rules = $request->rules();

        for ($rating = 1; $rating <= 5; $rating++) {
            $validator = Validator::make(['rating' => $rating, 'comment' => 'Bagus sekali!'], $rules);
            $this->assertTrue($validator->passes(), "Rating $rating seharusnya valid.");
        }
    }

    public function test_rating_below_one_is_rejected(): void
    {
        $request = new StoreReviewRequest;
        $rules = $request->rules();

        $validator = Validator::make(['rating' => 0], $rules);
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('rating', $validator->errors()->toArray());

        $validatorNegative = Validator::make(['rating' => -2], $rules);
        $this->assertTrue($validatorNegative->fails());
    }

    public function test_rating_above_five_is_rejected(): void
    {
        $request = new StoreReviewRequest;
        $rules = $request->rules();

        $validator = Validator::make(['rating' => 6], $rules);
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('rating', $validator->errors()->toArray());
    }

    public function test_rating_must_be_integer(): void
    {
        $request = new StoreReviewRequest;
        $rules = $request->rules();

        $validator = Validator::make(['rating' => 'bintang lima'], $rules);
        $this->assertTrue($validator->fails());
    }

    public function test_photos_validation_allows_up_to_three_valid_images(): void
    {
        $request = new StoreReviewRequest;
        $rules = $request->rules();

        $validValidator = Validator::make([
            'rating' => 5,
            'photos' => [
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.png'),
                UploadedFile::fake()->image('c.webp'),
            ],
        ], $rules);

        $this->assertTrue($validValidator->passes());
    }

    public function test_photos_validation_rejects_more_than_three_images_or_non_image_file(): void
    {
        $request = new StoreReviewRequest;
        $rules = $request->rules();

        $tooManyValidator = Validator::make([
            'rating' => 5,
            'photos' => [
                UploadedFile::fake()->image('1.jpg'),
                UploadedFile::fake()->image('2.jpg'),
                UploadedFile::fake()->image('3.jpg'),
                UploadedFile::fake()->image('4.jpg'),
            ],
        ], $rules);

        $this->assertTrue($tooManyValidator->fails());
        $this->assertArrayHasKey('photos', $tooManyValidator->errors()->toArray());

        $invalidTypeValidator = Validator::make([
            'rating' => 5,
            'photos' => [
                UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ],
        ], $rules);

        $this->assertTrue($invalidTypeValidator->fails());
        $this->assertArrayHasKey('photos.0', $invalidTypeValidator->errors()->toArray());
    }
}
