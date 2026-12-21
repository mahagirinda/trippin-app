<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Services\MapsService;
use App\Services\WeatherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        $destinations = $query->latest()->paginate(12)->withQueryString();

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

        return view('destinations.index', compact('destinations', 'userFavoriteIds', 'categories', 'mapSuggestions'));
    }

    public function show(Request $request, Destination $destination, WeatherService $weatherService, MapsService $mapsService): View
    {
        $destination->load(['creator']);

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
        if (is_numeric($requestedRating)) {
            $ratingInt = (int) $requestedRating;
            if ($ratingInt >= 1 && $ratingInt <= 5) {
                $activeRatingFilter = $ratingInt;
            }
        }

        $requestedSort = (string) $request->query('sort', 'latest');
        $activeSort = in_array($requestedSort, ['latest', 'helpful'], true) ? $requestedSort : 'latest';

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
}
