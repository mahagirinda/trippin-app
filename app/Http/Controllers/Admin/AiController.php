<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Review;
use App\Services\TravelAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class AiController extends Controller
{
    public function __construct(
        protected TravelAiService $travelAiService,
    ) {}

    /**
     * AI Auto-Fill untuk form tambah/edit/impor destinasi di panel admin.
     */
    public function autofillDestination(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'location_name' => ['nullable', 'string', 'max:160'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        try {
            $generated = $this->travelAiService->autofillDestination(
                name: $validated['name'],
                locationName: (string) ($validated['location_name'] ?? ''),
                latitude: isset($validated['latitude']) ? (float) $validated['latitude'] : null,
                longitude: isset($validated['longitude']) ? (float) $validated['longitude'] : null,
            );

            return response()->json([
                'status' => 'success',
                'data' => $generated,
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 503);
        }
    }

    /**
     * AI Moderasi Ulasan di panel admin (tunggal atau batch).
     */
    public function moderateReviews(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'review_ids' => ['required', 'array', 'min:1', 'max:15'],
            'review_ids.*' => ['integer', 'exists:reviews,id'],
        ]);

        $reviews = Review::with(['destination'])
            ->whereIn('id', $validated['review_ids'])
            ->get();

        try {
            $results = $this->travelAiService->moderateReviews($reviews);

            $flaggedCount = collect($results)->where('status', 'flagged')->count();

            AuditLog::record(
                event: 'admin_ai_reviews_moderated',
                description: 'Admin memindai '.count($results)." ulasan dengan Trippin Assistant ({$flaggedCount} terindikasi spam/kasar).",
                user: Auth::user(),
                category: 'admin',
                status: $flaggedCount > 0 ? 'warning' : 'success',
                auditable: null,
                metadata: [
                    'scanned_count' => count($results),
                    'flagged_count' => $flaggedCount,
                    'review_ids' => $validated['review_ids'],
                ],
                request: $request,
            );

            return response()->json([
                'status' => 'success',
                'data' => $results,
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 503);
        }
    }
}
