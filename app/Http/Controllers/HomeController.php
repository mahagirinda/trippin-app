<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Itinerary;
use App\Models\Review;
use App\Models\User;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $featuredDestinations = Destination::with(['reviews'])
            ->withCount('reviews')
            ->latest()
            ->take(6)
            ->get();

        $stats = [
            'destinations_count' => Destination::count(),
            'users_count' => User::count(),
            'reviews_count' => Review::count(),
            'itineraries_count' => Itinerary::count(),
        ];

        return view('landing', compact('featuredDestinations', 'stats'));
    }
}
