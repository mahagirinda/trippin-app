<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Services\MapsService;
use App\Services\WeatherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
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

        $allowedCategories = array_keys(array_diff_key($categories, ['semua' => true]));

        // MULTI-FILTER: normalisasi parameter kategori (termasuk link lama ?category=pantai / ?category=semua)
        $rawCategory = $request->query('category');
        $selectedCategories = [];

        if (is_string($rawCategory)) {
            if (in_array($rawCategory, $allowedCategories, true)) {
                $selectedCategories = [$rawCategory];
            }
        } elseif (is_array($rawCategory)) {
            foreach ($rawCategory as $cat) {
                if (is_string($cat) && in_array($cat, $allowedCategories, true)) {
                    $selectedCategories[] = $cat;
                }
            }
            $selectedCategories = array_values(array_unique($selectedCategories));
        }

        if (empty($selectedCategories)) {
            $request->query->remove('category');
        } else {
            $request->query->set('category', $selectedCategories);
        }

        // SORTING DINAMIS: validasi aman tanpa redirect loop pada GET
        $rawSort = $request->query('sort');
        $currentSort = is_string($rawSort) && array_key_exists($rawSort, Destination::SORT_OPTIONS)
            ? $rawSort
            : 'terbaru';

        if (! is_string($rawSort) || ! array_key_exists($rawSort, Destination::SORT_OPTIONS)) {
            $request->query->remove('sort');
        }

        // MULTI-FILTER: sanitasi harga dan rating minimal secara aman
        $minPriceFilter = $this->parseIntQueryParam($request->query('min_price'), 0);
        $maxPriceFilter = $this->parseIntQueryParam($request->query('max_price'), 0);
        $minRatingFilter = $this->parseIntQueryParam($request->query('min_rating'), 1, 5);

        if ($minPriceFilter === null) {
            $request->query->remove('min_price');
        }
        if ($maxPriceFilter === null) {
            $request->query->remove('max_price');
        }
        if ($minRatingFilter === null) {
            $request->query->remove('min_rating');
        }

        // MULTI-FILTER: tukar jika min lebih besar dari max
        if ($minPriceFilter !== null && $maxPriceFilter !== null && $minPriceFilter > $maxPriceFilter) {
            [$minPriceFilter, $maxPriceFilter] = [$maxPriceFilter, $minPriceFilter];
            $request->query->set('min_price', (string) $minPriceFilter);
            $request->query->set('max_price', (string) $maxPriceFilter);
        }

        $filters = [
            'category' => $selectedCategories,
            'min_price' => $minPriceFilter,
            'max_price' => $maxPriceFilter,
            'min_rating' => $minRatingFilter,
        ];

        $query = Destination::query()
            ->with(['images'])
            ->withAvg('reviews', 'rating');

        // MULTI-FILTER: terapkan filter kategori, harga, rating
        $query->filter($filters);

        if ($request->filled('q')) {
            $searchTerm = '%'.$request->q.'%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('location_name', 'like', $searchTerm)
                    ->orWhere('description', 'like', $searchTerm);
            });
        }

        $destinations = $query->urutkan($currentSort)->paginate(12)->withQueryString();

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

        $minPriceValue = $minPriceFilter !== null ? min($minPriceFilter, $maxPrice) : 0;
        $maxPriceValue = $maxPriceFilter !== null ? min($maxPriceFilter, $maxPrice) : $maxPrice;
        $minRatingValue = $minRatingFilter ?? 0;
        $hasActiveFilter = $request->filled('q')
            || ! empty($selectedCategories)
            || ($minPriceFilter !== null && $minPriceFilter > 0)
            || ($maxPriceFilter !== null && $maxPriceFilter < $maxPrice)
            || $minRatingFilter !== null;

        return view('destinations.index', compact(
            'destinations',
            'userFavoriteIds',
            'categories',
            'mapSuggestions',
            'sortOptions',
            'maxPrice',
            'selectedCategories',
            'minPriceValue',
            'maxPriceValue',
            'minRatingValue',
            'hasActiveFilter',
            'currentSort',
        ));
    }

    // KOMPARASI: bandingkan 2-3 destinasi berdampingan
    public function compare(Request $request, WeatherService $weatherService): View|RedirectResponse
    {
        $validator = Validator::make($request->query(), [
            'ids' => ['required', 'array', 'min:2', 'max:3'],
            'ids.*' => [
                'string',
                'distinct',
                Rule::exists('destinations', 'slug')->whereNull('deleted_at'),
            ],
        ], [
            'ids.required' => 'Pilih minimal 2 destinasi untuk dibandingkan.',
            'ids.array' => 'Format daftar destinasi tidak valid.',
            'ids.min' => 'Pilih minimal 2 destinasi untuk dibandingkan.',
            'ids.max' => 'Maksimal 3 destinasi yang dapat dibandingkan sekaligus.',
            'ids.*.distinct' => 'Destinasi yang dibandingkan tidak boleh sama.',
            'ids.*.exists' => 'Salah satu destinasi yang dipilih tidak ditemukan atau sudah dihapus.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('destinations.index')
                ->withErrors($validator);
        }

        $validated = $validator->validated();
        $slugs = array_values($validated['ids']);

        $destinations = Destination::query()
            ->whereIn('slug', $slugs)
            ->with(['images'])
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

    public function show(Request $request, Destination $destination, WeatherService $weatherService, MapsService $mapsService): View
    {
        $destination->load(['creator', 'images'])->loadAvg('reviews', 'rating');

        $allReviews = $destination->reviews()->select(['id', 'user_id', 'rating', 'comment'])->get();
        $totalReviewsCount = $allReviews->count();
        $commentedReviewsCount = $allReviews->filter(fn ($review): bool => filled($review->comment))->count();

        $ratingBreakdown = [];
        for ($star = 5; $star >= 1; $star--) {
            $count = $allReviews->where('rating', $star)->count();
            $ratingBreakdown[$star] = [
                'count' => $count,
                'percent' => $totalReviewsCount > 0 ? (int) round(($count / $totalReviewsCount) * 100) : 0,
            ];
        }

        $requestedRating = $request->query('rating');
        $activeRatingFilter = null;
        if (is_scalar($requestedRating) && is_numeric($requestedRating)) {
            $ratingInt = (int) $requestedRating;
            if ($ratingInt >= 1 && $ratingInt <= 5) {
                $activeRatingFilter = $ratingInt;
            }
        }

        $requestedSort = $request->query('sort');
        $activeSort = is_string($requestedSort) && in_array($requestedSort, ['latest', 'helpful'], true)
            ? $requestedSort
            : 'latest';

        $reviewsQuery = $destination->reviews()
            ->with(['user', 'photos'])
            ->withCount('votes')
            ->when($activeRatingFilter !== null, function ($query) use ($activeRatingFilter): void {
                $query->where('rating', $activeRatingFilter);
            });

        if ($activeSort === 'helpful') {
            $reviewsQuery->orderByDesc('votes_count')->latest()->latest('id');
        } else {
            $reviewsQuery->latest()->latest('id');
        }

        $reviews = $reviewsQuery->get();

        $userVotedReviewIds = [];
        if (Auth::check() && $reviews->isNotEmpty()) {
            $userVotedReviewIds = Auth::user()->reviewVotes()
                ->whereIn('review_id', $reviews->pluck('id'))
                ->pluck('review_id')
                ->all();
        }

        $userReview = Auth::check()
            ? $destination->reviews()->with('photos')->where('user_id', Auth::id())->first()
            : null;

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
            'userItineraries',
            'reviews',
            'totalReviewsCount',
            'commentedReviewsCount',
            'ratingBreakdown',
            'activeRatingFilter',
            'activeSort',
            'userVotedReviewIds'
        ));
    }

    private function parseIntQueryParam(mixed $value, int $min, ?int $max = null): ?int
    {
        if (! is_scalar($value) || trim((string) $value) === '') {
            return null;
        }

        $options = ['min_range' => $min];
        if ($max !== null) {
            $options['max_range'] = $max;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_INT, ['options' => $options]);

        return $parsed === false ? null : (int) $parsed;
    }
}
