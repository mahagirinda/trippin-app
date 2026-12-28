<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Services\PexelsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PexelsPhotoController extends Controller
{
    public function __construct(
        protected PexelsService $pexelsService,
    ) {}

    /**
     * Selesaikan banyak foto Pexels dalam satu batch request untuk lazy loading UI.
     */
    public function resolve(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:24'],
            'items.*.key' => ['required', 'string', 'max:140'],
            'items.*.query' => ['required', 'string', 'min:2', 'max:160'],
            'items.*.category' => ['nullable', 'string', 'max:40'],
            'items.*.location' => ['nullable', 'string', 'max:140'],
            'items.*.orientation' => ['nullable', 'string', 'in:landscape,portrait,square'],
        ]);

        if (! $this->pexelsService->isConfigured()) {
            return response()->json([
                'status' => 'success',
                'configured' => false,
                'photos' => [],
            ]);
        }

        $photos = $this->pexelsService->resolveBatch($validated['items']);

        return response()->json([
            'status' => 'success',
            'configured' => true,
            'photos' => $photos,
        ]);
    }

    /**
     * Ambil galeri foto Pexels untuk halaman detail destinasi.
     */
    public function destinationGallery(Request $request, Destination $destination): JsonResponse
    {
        $limit = max(1, min(6, (int) $request->query('limit', 4)));

        if (! $this->pexelsService->isConfigured()) {
            return response()->json([
                'status' => 'success',
                'configured' => false,
                'photos' => [],
            ]);
        }

        $photos = $this->pexelsService->forDestinationGallery($destination, $limit);

        return response()->json([
            'status' => 'success',
            'configured' => true,
            'photos' => $photos,
        ]);
    }
}
