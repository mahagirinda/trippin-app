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
        $categories = [
            'semua' => 'Semua Kategori',
            'pantai' => 'Pantai',
            'gunung' => 'Gunung',
            'budaya' => 'Budaya & Sejarah',
            'kuliner' => 'Kuliner',
            'lainnya' => 'Lainnya',
        ];

        // MULTI-FILTER: dukung link lama ?category=pantai (string) menjadi array
        if (is_string($request->query('category'))) {
            $legacy = $request->query('category');
            $request->query->set('category', ($legacy === '' || $legacy === 'semua') ? [] : [$legacy]);
        }

        // MULTI-FILTER + SORTING: validasi semua input katalog
        $validated = $request->validate([
            'sort' => ['nullable', 'string', Rule::in(array_keys(Destination::SORT_OPTIONS))],
            'category' => ['nullable', 'array'],
            'category.*' => ['string', Rule::in(array_keys(array_diff_key($categories, ['semua' => true])))],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'min_rating' => ['nullable', 'integer', 'between:1,5'],
        ]);

        // MULTI-FILTER: tukar jika min lebih besar dari max
        if (isset($validated['min_price'], $validated['max_price'])
            && (int) $validated['min_price'] > (int) $validated['max_price']) {
            [$validated['min_price'], $validated['max_price']] = [$validated['max_price'], $validated['min_price']];
        }

        $query = Destination::query()->with(['reviews']);

        // MULTI-FILTER: terapkan filter kategori, harga, rating
        $query->filter($validated);

        if ($request->filled('q')) {
            $searchTerm = '%'.$request->q.'%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('location_name', 'like', $searchTerm)
                    ->orWhere('description', 'like', $searchTerm);
            });
        }

        $destinations = $query->urutkan($validated['sort'] ?? null)->paginate(12)->withQueryString();

        $mapSuggestions = [];
        if ($request->filled('q')) {
            $mapSuggestions = $mapsService->searchPlaces($request->q, 6);
        }

        $userFavoriteIds = Auth::check()
            ? Auth::user()->favorites()->pluck('destination_id')->toArray()
            : [];

        // SORTING DINAMIS: daftar pilihan untuk dropdown
        $sortOptions = Destination::SORT_OPTIONS;

        // MULTI-FILTER: batas atas slider harga (dibulatkan ke 10.000)
        $highestPrice = (int) Destination::max('price_estimate');
        $maxPrice = $highestPrice > 0 ? (int) (ceil($highestPrice / 10000) * 10000) : 100000;

        return view('destinations.index', compact('destinations', 'userFavoriteIds', 'categories', 'mapSuggestions', 'sortOptions', 'maxPrice'));
    }

    // KOMPARASI: bandingkan 2-3 destinasi berdampingan
    public function compare(Request $request, WeatherService $weatherService): View
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:2', 'max:3'],
            'ids.*' => ['string', 'distinct', 'exists:destinations,slug'],
        ]);

        $slugs = array_values($validated['ids']);

        $destinations = Destination::query()
            ->whereIn('slug', $slugs)
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->get()
            ->sortBy(fn (Destination $d) => array_search($d->slug, $slugs, true))
            ->values();

        $weathers = [];
        foreach ($destinations as $dest) {
            $weathers[$dest->id] = $weatherService->getCurrentWeather(
                (float) $dest->latitude,
                (float) $dest->longitude
            );
        }

        // Fasilitas umum per kategori (tabel destinations belum punya kolom fasilitas)
        $facilityMap = [
            'pantai' => ['Area pantai & bersantai', 'Spot foto sunset', 'Aktivitas air'],
            'gunung' => ['Jalur pendakian/trekking', 'Spot panorama alam', 'Area berkemah'],
            'budaya' => ['Situs & bangunan bersejarah', 'Spot foto budaya', 'Wisata edukasi'],
            'kuliner' => ['Aneka makanan khas', 'Area makan', 'Wisata belanja kuliner'],
            'lainnya' => ['Wisata umum', 'Spot foto', 'Area rekreasi'],
        ];

        return view('destinations.compare', compact('destinations', 'weathers', 'facilityMap'));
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
