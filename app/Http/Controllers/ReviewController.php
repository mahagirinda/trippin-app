<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Destination;
use App\Models\Review;
use App\Models\ReviewVote;
use App\Services\TravelAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, Destination $destination, TravelAiService $travelAiService): RedirectResponse
    {
        $validated = $request->validated();
        $removePhotoIds = collect($validated['remove_photos'] ?? [])
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        /** @var array<int, UploadedFile> $uploadedPhotos */
        $uploadedPhotos = $request->file('photos', []);
        if (! is_array($uploadedPhotos)) {
            $uploadedPhotos = [];
        }

        $pathsToDelete = [];
        $newlyStoredPaths = [];

        try {
            DB::transaction(function () use ($destination, $validated, $removePhotoIds, $uploadedPhotos, &$pathsToDelete, &$newlyStoredPaths): void {
                $review = Review::updateOrCreate(
                    [
                        'user_id' => Auth::id(),
                        'destination_id' => $destination->id,
                    ],
                    [
                        'rating' => $validated['rating'],
                        'comment' => $validated['comment'] ?? null,
                    ]
                );

                if ($removePhotoIds !== []) {
                    $photosToRemove = $review->photos()->whereIn('id', $removePhotoIds)->get();

                    foreach ($photosToRemove as $photo) {
                        $pathsToDelete[] = $photo->path;
                        $photo->delete();
                    }
                }

                $nextOrder = (int) ($review->photos()->max('sort_order') ?? -1) + 1;

                foreach ($uploadedPhotos as $file) {
                    if (! $file instanceof UploadedFile) {
                        continue;
                    }

                    $path = $file->store('review-photos', 'public');
                    $newlyStoredPaths[] = $path;

                    $review->photos()->create([
                        'path' => $path,
                        'sort_order' => $nextOrder++,
                    ]);
                }

                $remainingPhotos = $review->photos()->orderBy('sort_order')->orderBy('id')->get();
                foreach ($remainingPhotos as $index => $photo) {
                    if ($photo->sort_order !== $index) {
                        $photo->update(['sort_order' => $index]);
                    }
                }
            });
        } catch (Throwable $exception) {
            foreach ($newlyStoredPaths as $path) {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }

            throw $exception;
        }

        foreach ($pathsToDelete as $path) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        $travelAiService->forgetReviewSummaryCache($destination->id);

        return redirect()
            ->to(route('destinations.show', $destination).'#reviews')
            ->with('success', 'Ulasan Anda berhasil disimpan!');
    }

    public function toggleHelpful(Request $request, Review $review): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if ($review->user_id === $user->id) {
            $message = 'Anda tidak dapat menandai ulasan sendiri sebagai membantu.';

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $message,
                ], 422);
            }

            return back()->with('error', $message);
        }

        $existingVote = ReviewVote::query()
            ->where('review_id', $review->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existingVote) {
            $existingVote->delete();
            $voted = false;
            $message = 'Tanda "Membantu" dibatalkan.';
        } else {
            ReviewVote::firstOrCreate([
                'review_id' => $review->id,
                'user_id' => $user->id,
            ]);
            $voted = true;
            $message = 'Terima kasih! Anda menandai ulasan ini sebagai membantu.';
        }

        $helpfulCount = $review->votes()->count();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'voted' => $voted,
                'helpful_count' => $helpfulCount,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
