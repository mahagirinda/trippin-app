<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Destination;
use App\Models\Review;
use App\Services\TravelAiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, Destination $destination, TravelAiService $travelAiService): RedirectResponse
    {
        $validated = $request->validated();

        Review::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'destination_id' => $destination->id,
            ],
            [
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ]
        );

        $travelAiService->forgetReviewSummaryCache($destination->id);

        return back()->with('success', 'Ulasan Anda berhasil disimpan!');
    }
}
