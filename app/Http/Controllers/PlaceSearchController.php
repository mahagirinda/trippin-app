<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Services\MapsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PlaceSearchController extends Controller
{
    public function __construct(
        protected MapsService $mapsService
    ) {}

    /**
     * Endpoint pencarian lokasi untuk Tom Select & fitur pencarian.
     * Mengembalikan gabungan destinasi di database lokal dan hasil live dari OpenStreetMap.
     */
    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->get('q', ''));

        if (mb_strlen($query) < 2) {
            // Jika kosong/kurang dari 2 huruf, tampilkan 10 destinasi populer dari database lokal
            $localDestinations = Destination::query()
                ->latest()
                ->limit(10)
                ->get()
                ->map(fn (Destination $d) => [
                    'value' => (string) $d->id,
                    'text' => $d->name,
                    'name' => $d->name,
                    'location_name' => $d->location_name,
                    'category' => $d->category,
                    'source' => 'local',
                    'source_label' => 'Katalog Tersimpan',
                    'slug' => $d->slug,
                    'latitude' => (float) $d->latitude,
                    'longitude' => (float) $d->longitude,
                ]);

            return response()->json([
                'results' => $localDestinations,
            ]);
        }

        // 1. Cari di Database Lokal
        $localDestinations = Destination::query()
            ->where(function ($q) use ($query) {
                $term = '%'.$query.'%';
                $q->where('name', 'like', $term)
                    ->orWhere('location_name', 'like', $term);
            })
            ->limit(8)
            ->get()
            ->map(fn (Destination $d) => [
                'value' => (string) $d->id,
                'text' => $d->name,
                'name' => $d->name,
                'location_name' => $d->location_name,
                'category' => $d->category,
                'source' => 'local',
                'source_label' => 'Katalog Tersimpan',
                'slug' => $d->slug,
                'latitude' => (float) $d->latitude,
                'longitude' => (float) $d->longitude,
            ]);

        // 2. Cari di OpenStreetMap (Live Maps)
        $mapPlaces = $this->mapsService->searchPlaces($query, 8);
        $mapResults = collect($mapPlaces)->map(function (array $place) {
            $encodedData = base64_encode(json_encode($place));

            return [
                'value' => 'map:'.$encodedData,
                'text' => $place['name'].' — '.$place['location_name'],
                'name' => $place['name'],
                'location_name' => $place['location_name'],
                'category' => $place['category'],
                'source' => 'map',
                'source_label' => 'Peta (Live Maps)',
                'latitude' => $place['latitude'],
                'longitude' => $place['longitude'],
                'raw_map_data' => $place,
            ];
        });

        $combined = $localDestinations->concat($mapResults)->values();

        return response()->json([
            'results' => $combined,
        ]);
    }

    /**
     * Endpoint untuk mengimpor atau menyimpan lokasi dari Maps ke katalog secara langsung.
     */
    public function importOrCreate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'category' => ['nullable', 'string', 'in:pantai,gunung,budaya,kuliner,lainnya'],
            'description' => ['nullable', 'string'],
        ]);

        $destination = $this->mapsService->findOrCreateFromMap($validated, Auth::id());

        return response()->json([
            'success' => true,
            'message' => 'Destinasi berhasil disimpan ke katalog!',
            'destination' => $destination,
            'redirect_url' => route('destinations.show', $destination),
        ]);
    }
}
