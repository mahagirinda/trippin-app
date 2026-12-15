<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Itinerary;
use App\Models\ItineraryItem;
use App\Services\MapsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ItineraryController extends Controller
{
    public function __construct(
        protected MapsService $mapsService
    ) {}

    public function index(Request $request): View
    {
        $query = Itinerary::with(['user', 'items.destination'])->withCount('items');

        if ($request->filled('q')) {
            $term = '%'.$request->q.'%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                    ->orWhereHas('user', function ($uq) use ($term) {
                        $uq->where('name', 'like', $term)
                            ->orWhere('email', 'like', $term);
                    });
            });
        }

        $itineraries = $query->latest()->paginate(12)->withQueryString();

        $stats = [
            'total_itineraries' => Itinerary::count(),
            'total_items' => ItineraryItem::count(),
        ];

        return view('admin.itineraries.index', compact('itineraries', 'stats'));
    }

    public function show(Itinerary $itinerary): View
    {
        $itinerary->load(['user', 'items.destination']);

        $itemsByDay = $itinerary->items
            ->sortBy(['day_number', 'order_in_day'])
            ->groupBy('day_number');

        $dayRoutes = [];
        foreach ($itemsByDay as $day => $items) {
            $routes = [];
            $totalDayDistance = 0.0;
            $totalDayTravelMinutes = 0;
            $previousItem = null;

            foreach ($items as $item) {
                if ($previousItem && $previousItem->destination && $item->destination) {
                    $distance = $this->mapsService->calculateDistance(
                        $previousItem->destination->latitude,
                        $previousItem->destination->longitude,
                        $item->destination->latitude,
                        $item->destination->longitude
                    );
                    $travelMinutes = $this->mapsService->estimateTravelMinutes($distance);

                    $routes[$item->id] = [
                        'from_name' => $previousItem->destination->name,
                        'to_name' => $item->destination->name,
                        'distance_km' => $distance,
                        'travel_minutes' => $travelMinutes,
                    ];

                    $totalDayDistance += $distance;
                    $totalDayTravelMinutes += $travelMinutes;
                } else {
                    $routes[$item->id] = null;
                }
                $previousItem = $item;
            }

            $dayRoutes[$day] = [
                'items' => $items,
                'routes' => $routes,
                'total_distance' => round($totalDayDistance, 2),
                'total_travel_minutes' => $totalDayTravelMinutes,
            ];
        }

        return view('admin.itineraries.show', compact('itinerary', 'dayRoutes'));
    }

    public function destroy(Request $request, Itinerary $itinerary): RedirectResponse
    {
        $title = $itinerary->title;
        $snapshot = [
            'itinerary_id' => $itinerary->id,
            'title' => $title,
            'owner_user_id' => $itinerary->user_id,
        ];
        $itinerary->delete();

        AuditLog::record(
            event: 'admin_itinerary_deleted',
            description: "Admin menghapus rencana perjalanan '{$title}'.",
            user: Auth::user(),
            category: 'admin',
            status: 'warning',
            auditable: null,
            metadata: $snapshot,
            request: $request,
        );

        return redirect()->route('admin.itineraries.index')
            ->with('success', "Rencana perjalanan '{$title}' berhasil dihapus dari sistem.");
    }
}
