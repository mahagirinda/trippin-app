<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateAiItineraryRequest;
use App\Models\Destination;
use App\Models\Itinerary;
use App\Services\TravelAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class AiController extends Controller
{
    public function __construct(
        protected TravelAiService $travelAiService,
    ) {}

    /**
     * Smart Search Bahasa Natural untuk katalog destinasi dan landing page.
     */
    public function smartSearch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:3', 'max:250'],
        ]);

        try {
            $result = $this->travelAiService->smartSearch($validated['query']);

            return response()->json([
                'status' => 'success',
                'data' => $result,
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 503);
        }
    }

    /**
     * Ringkasan ulasan otomatis pada halaman detail destinasi.
     */
    public function reviewSummary(Destination $destination): JsonResponse
    {
        try {
            $summary = $this->travelAiService->summarizeDestinationReviews($destination);

            return response()->json([
                'status' => 'success',
                'data' => $summary,
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 503);
        }
    }

    /**
     * Rekomendasi destinasi personal untuk pengguna yang sedang login.
     */
    public function recommendations(): JsonResponse
    {
        try {
            $result = $this->travelAiService->recommendDestinationsForUser(Auth::user());

            return response()->json([
                'status' => 'success',
                'data' => $result,
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 503);
        }
    }

    /**
     * AI Itinerary Generator: membuat rencana perjalanan baru dari preferensi pengguna.
     */
    public function generateItinerary(GenerateAiItineraryRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();

        try {
            $itinerary = $this->travelAiService->generateItinerary($request->user(), $validated);
        } catch (RuntimeException $exception) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $exception->getMessage(),
                ], 422);
            }

            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Itinerary berhasil disusun oleh Trippin Assistant!',
                'redirect_url' => route('itineraries.show', $itinerary),
                'itinerary_id' => $itinerary->id,
            ]);
        }

        return redirect()->route('itineraries.show', $itinerary)
            ->with('success', 'Itinerary berhasil disusun otomatis oleh Trippin Assistant dan dioptimasi rutenya!');
    }

    /**
     * AI Trip Assistant: evaluasi kepadatan jadwal, adaptasi cuaca, budget, & smart packing list.
     */
    public function analyzeItinerary(Request $request, Itinerary $itinerary): JsonResponse
    {
        if ($itinerary->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke itinerary ini.');
        }

        $forceRefresh = $request->boolean('refresh');

        try {
            $analysis = $this->travelAiService->analyzeItinerary($itinerary, $forceRefresh);

            return response()->json([
                'status' => 'success',
                'data' => $analysis,
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }
}
