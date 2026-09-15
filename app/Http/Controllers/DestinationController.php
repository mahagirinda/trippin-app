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

    public function show(Destination $destination, WeatherService $weatherService): View
    {
        $destination->load(['reviews.user', 'creator']);

        $weather = $weatherService->getCurrentWeather(
            (float) $destination->latitude,
            (float) $destination->longitude
        );

        $isFavorited = Auth::check() ? $destination->isFavoritedBy(Auth::user()) : false;

        $userReview = Auth::check()
            ? $destination->reviews->firstWhere('user_id', Auth::id())
            : null;

        $userItineraries = Auth::check()
            ? Auth::user()->itineraries()->latest()->get()
            : collect();

        return view('destinations.show', compact(
            'destination',
            'weather',
            'isFavorited',
            'userReview',
            'userItineraries'
        ));
    }
}
