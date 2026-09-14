<?php

namespace Tests\Unit;

use App\Http\Requests\StoreReviewRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ReviewValidationTest extends TestCase
{
    public function test_rating_between_one_and_five_is_valid(): void
    {
        $request = new StoreReviewRequest();
        $rules = $request->rules();

        for ($rating = 1; $rating <= 5; $rating++) {
            $validator = Validator::make(['rating' => $rating, 'comment' => 'Bagus sekali!'], $rules);
            $this->assertTrue($validator->passes(), "Rating $rating seharusnya valid.");
        }
    }

    public function test_rating_below_one_is_rejected(): void
    {
        $request = new StoreReviewRequest();
        $rules = $request->rules();

        $validator = Validator::make(['rating' => 0], $rules);
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('rating', $validator->errors()->toArray());

        $validatorNegative = Validator::make(['rating' => -2], $rules);
        $this->assertTrue($validatorNegative->fails());
    }

    public function test_rating_above_five_is_rejected(): void
    {
        $request = new StoreReviewRequest();
        $rules = $request->rules();

        $validator = Validator::make(['rating' => 6], $rules);
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('rating', $validator->errors()->toArray());
    }

    public function test_rating_must_be_integer(): void
    {
        $request = new StoreReviewRequest();
        $rules = $request->rules();

        $validator = Validator::make(['rating' => 'bintang lima'], $rules);
        $this->assertTrue($validator->fails());
    }
}
