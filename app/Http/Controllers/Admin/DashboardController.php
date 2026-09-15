<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\Itinerary;
use App\Models\Review;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_destinations' => Destination::count(),
            'total_users' => User::count(),
            'total_itineraries' => Itinerary::count(),
            'total_reviews' => Review::count(),
        ];

        $latestUsers = User::latest()->limit(5)->get();
        $latestItineraries = Itinerary::with(['user'])->withCount('items')->latest()->limit(5)->get();
        $latestReviews = Review::with(['user', 'destination'])->latest()->limit(5)->get();

        return view('admin.dashboard', compact('stats', 'latestUsers', 'latestItineraries', 'latestReviews'));
    }
}
