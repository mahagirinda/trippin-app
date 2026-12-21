<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Services\MapsService;
use App\Services\WeatherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DestinationController extends Controller
{
    public function index(Request $request, MapsService $mapsService): View
    {
        $query = Destination::query()->with(['reviews']);

        if ($request->filled('category') && $request->category !== 'semua') {
            $query->where('category', $request->category);
        }

        if ($request->filled('q')) {
            $searchTerm = '%'.$request->q.'%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('location_name', 'like', $searchTerm)
                    ->orWhere('description', 'like', $searchTerm);
            });
        }

        // SORTING DINAMIS: validasi pilihan urutan lalu terapkan
        $validated = $request->validate([
            'sort' => ['nullable', 'string', Rule::in(array_keys(Destination::SORT_OPTIONS))],
        ]);

        $destinations = $query->urutkan($validated['sort'] ?? null)->paginate(12)->withQueryString();

        $mapSuggestions = [];
        if ($request->filled('q')) {
            $mapSuggestions = $mapsService->searchPlaces($request->q, 6);
        }

        $userFavoriteIds = Auth::check()
            ? Auth::user()->favorites()->pluck('destination_id')->toArray()
            : [];

        $categories = [
            'semua' => 'Semua Kategori',
            'pantai' => 'Pantai',
            'gunung' => 'Gunung',
            'budaya' => 'Budaya & Sejarah',
            'kuliner' => 'Kuliner',
            'lainnya' => 'Lainnya',
        ];

        // SORTING DINAMIS: daftar pilihan untuk dropdown
        $sortOptions = Destination::SORT_OPTIONS;

        return view('destinations.index', compact('destinations', 'userFavoriteIds', 'categories', 'mapSuggestions', 'sortOptions'));
    }

    public function show(Destination $destination, WeatherService $weatherService, MapsService $mapsService): View
    {
        $destination->load(['reviews.user', 'creator']);

        $weather = $weatherService->getCurrentWeather(
            (float) $destination->latitude,
            (float) $destination->longitude
        );

        $multiDayForecast = $weatherService->getMultiDayForecast(
            (float) $destination->latitude,
            (float) $destination->longitude,
            (int) config('tripin.forecast_days', 7)
        );

        $nearbyRadiusKm = (float) config('tripin.nearby_radius_km', 15);
        $nearbyDestinations = $mapsService->getNearbyDestinations($destination, $nearbyRadiusKm, 5);

        $nearbyMapPoints = $nearbyDestinations->map(function (array $entry): array {
            /** @var Destination $nearby */
            $nearby = $entry['destination'];

            return [
                'id' => $nearby->id,
                'slug' => $nearby->slug,
                'name' => $nearby->name,
                'location_name' => $nearby->location_name,
                'category' => $nearby->category,
                'latitude' => (float) $nearby->latitude,
                'longitude' => (float) $nearby->longitude,
                'distance_km' => $entry['distance_km'],
                'travel_minutes' => $entry['travel_minutes'],
                'url' => route('destinations.show', $nearby),
            ];
        })->values()->all();

        $isFavorited = Auth::check() ? $destination->isFavoritedBy(Auth::user()) : false;

        $userReview = Auth::check()
            ? $destination->reviews->firstWhere('user_id', Auth::id())
            : null;

        $userItineraries = Auth::check()
            ? Auth::user()->itineraries()->latest()->get()
            : collect();

        $originMapPoint = [
            'name' => $destination->name,
            'location_name' => $destination->location_name,
            'latitude' => (float) $destination->latitude,
            'longitude' => (float) $destination->longitude,
        ];

        $basemaps = config('tripin.basemaps', []);
        $defaultBasemap = (string) config('tripin.default_basemap', 'osm');

        return view('destinations.show', compact(
            'destination',
            'weather',
            'multiDayForecast',
            'nearbyRadiusKm',
            'nearbyDestinations',
            'nearbyMapPoints',
            'originMapPoint',
            'basemaps',
            'defaultBasemap',
            'isFavorited',
            'userReview',
            'userItineraries'
        ));
    }
}
