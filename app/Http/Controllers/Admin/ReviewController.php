<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Review;
use App\Services\TravelAiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $query = Review::with(['user', 'destination', 'photos'])->withCount('votes');

        if ($request->filled('q')) {
            $term = '%'.$request->q.'%';
            $query->where(function ($q) use ($term) {
                $q->where('comment', 'like', $term)
                    ->orWhereHas('user', function ($uq) use ($term) {
                        $uq->where('name', 'like', $term);
                    })
                    ->orWhereHas('destination', function ($dq) use ($term) {
                        $dq->where('name', 'like', $term);
                    });
            });
        }

        if ($request->filled('rating') && is_numeric($request->rating)) {
            $query->where('rating', (int) $request->rating);
        }

        $reviews = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'total_reviews' => Review::count(),
            'average_rating' => round(Review::avg('rating') ?? 0, 1),
        ];

        return view('admin.reviews.index', compact('reviews', 'stats'));
    }

    public function destroy(Request $request, Review $review, TravelAiService $travelAiService): RedirectResponse
    {
        $snapshot = [
            'review_id' => $review->id,
            'destination_id' => $review->destination_id,
            'reviewer_user_id' => $review->user_id,
            'rating' => $review->rating,
        ];

        $photoPaths = $review->photos()->pluck('path')->all();
        $review->delete();

        foreach ($photoPaths as $path) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        $travelAiService->forgetReviewSummaryCache((int) $snapshot['destination_id']);

        AuditLog::record(
            event: 'admin_review_deleted',
            description: "Admin menghapus ulasan #{$snapshot['review_id']} (rating {$snapshot['rating']}).",
            user: Auth::user(),
            category: 'admin',
            status: 'warning',
            auditable: null,
            metadata: $snapshot,
            request: $request,
        );

        return redirect()->route('admin.reviews.index')
            ->with('success', 'Ulasan berhasil dihapus.');
    }
}
