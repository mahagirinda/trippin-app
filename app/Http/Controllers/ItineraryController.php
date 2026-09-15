<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreItineraryRequest;
use App\Models\Destination;
use App\Models\Itinerary;
use App\Models\ItineraryItem;
use App\Services\MapsService;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ItineraryController extends Controller
{
    protected MapsService $mapsService;

    protected WeatherService $weatherService;

    public function __construct(MapsService $mapsService, WeatherService $weatherService)
    {
        $this->mapsService = $mapsService;
        $this->weatherService = $weatherService;
    }

    public function index(): View
    {
        $itineraries = Auth::user()
            ->itineraries()
            ->with(['items.destination'])
            ->latest()
            ->paginate(9);

        return view('itineraries.index', compact('itineraries'));
    }

    public function store(StoreItineraryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['user_id'] = Auth::id();

        $itinerary = Itinerary::create($validated);

        return redirect()->route('itineraries.show', $itinerary)
            ->with('success', 'Rencana perjalanan berhasil dibuat! Silakan tambahkan destinasi.');
    }

    public function show(Itinerary $itinerary): View
    {
        $this->authorizeOwner($itinerary);

        $itinerary->load(['items.destination']);

        // Group items by day_number
        $itemsByDay = $itinerary->items
            ->sortBy(['day_number', 'order_in_day'])
            ->groupBy('day_number');

        // Calculate distances and travel times between consecutive stops per day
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
                        'from_id' => $previousItem->destination_id,
                        'from_name' => $previousItem->destination->name,
                        'to_id' => $item->destination_id,
                        'to_name' => $item->destination->name,
                        'distance_km' => $distance,
                        'travel_minutes' => $travelMinutes,
                    ];

                    $totalDayDistance += $distance;
                    $totalDayTravelMinutes += $travelMinutes;

                    // Update stored estimate if different
                    if ($item->estimated_travel_minutes !== $travelMinutes) {
                        $item->update(['estimated_travel_minutes' => $travelMinutes]);
                    }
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

        $allDestinations = Destination::orderBy('name')->get(['id', 'name', 'location_name', 'category']);

        return view('itineraries.show', compact('itinerary', 'dayRoutes', 'allDestinations'));
    }

    public function weather(Itinerary $itinerary): JsonResponse
    {
        $this->authorizeOwner($itinerary);

        $itinerary->load(['items.destination']);

        $weatherData = [];
        $startDate = $itinerary->start_date;

        foreach ($itinerary->items as $item) {
            $destination = $item->destination;
            if (! $destination || $destination->latitude === null || $destination->longitude === null) {
                $weatherData[$item->id] = [
                    'available' => false,
                    'message' => 'Koordinat destinasi tidak tersedia',
                ];

                continue;
            }

            $itemDate = $startDate
                ? $startDate->copy()->addDays($item->day_number - 1)->format('Y-m-d')
                : null;

            $weather = $this->weatherService->getWeatherForDate(
                (float) $destination->latitude,
                (float) $destination->longitude,
                $itemDate
            );

            $dateLabel = null;
            if ($itemDate) {
                $dateLabel = Carbon::parse($itemDate)->translatedFormat('d M Y');
            }

            $weatherData[$item->id] = array_merge($weather, [
                'day_number' => $item->day_number,
                'target_date' => $itemDate,
                'date_label' => $dateLabel,
            ]);
        }

        return response()->json([
            'status' => 'success',
            'itinerary_id' => $itinerary->id,
            'weather' => $weatherData,
        ]);
    }

    public function addItem(Request $request, Itinerary $itinerary): JsonResponse|RedirectResponse
    {
        $this->authorizeOwner($itinerary);

        $destinationInput = $request->input('destination_id');
        $destinationId = null;

        if (is_string($destinationInput) && str_starts_with($destinationInput, 'map:')) {
            $encoded = substr($destinationInput, 4);
            $decoded = json_decode(base64_decode($encoded), true);
            if (is_array($decoded)) {
                $destination = $this->mapsService->findOrCreateFromMap($decoded, Auth::id());
                $destinationId = $destination->id;
            }
        } elseif (is_numeric($destinationInput)) {
            $destinationId = (int) $destinationInput;
        }

        $request->merge(['destination_id' => $destinationId]);

        $validated = $request->validate([
            'destination_id' => ['required', 'exists:destinations,id'],
            'day_number' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $maxOrder = ItineraryItem::where('itinerary_id', $itinerary->id)
            ->where('day_number', $validated['day_number'])
            ->max('order_in_day') ?? 0;

        $item = ItineraryItem::create([
            'itinerary_id' => $itinerary->id,
            'destination_id' => $validated['destination_id'],
            'day_number' => $validated['day_number'],
            'order_in_day' => $maxOrder + 1,
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Destinasi berhasil ditambahkan ke itinerary!',
                'item' => $item->load('destination'),
            ]);
        }

        return back()->with('success', 'Destinasi berhasil ditambahkan ke rencana perjalanan!');
    }

    public function updateItem(Request $request, Itinerary $itinerary, ItineraryItem $item): JsonResponse|RedirectResponse
    {
        $this->authorizeOwner($itinerary);
        $this->authorizeItemBelongsToItinerary($itinerary, $item);

        $validated = $request->validate([
            'day_number' => ['nullable', 'integer', 'min:1'],
            'order_in_day' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
            'direction' => ['nullable', 'in:up,down'],
        ]);

        // Handle up/down order move
        if ($request->filled('direction')) {
            $currentOrder = $item->order_in_day;
            $dayNumber = $item->day_number;

            if ($validated['direction'] === 'up') {
                $targetItem = ItineraryItem::where('itinerary_id', $itinerary->id)
                    ->where('day_number', $dayNumber)
                    ->where('order_in_day', '<', $currentOrder)
                    ->orderBy('order_in_day', 'desc')
                    ->first();
            } else {
                $targetItem = ItineraryItem::where('itinerary_id', $itinerary->id)
                    ->where('day_number', $dayNumber)
                    ->where('order_in_day', '>', $currentOrder)
                    ->orderBy('order_in_day', 'asc')
                    ->first();
            }

            if ($targetItem) {
                $item->order_in_day = $targetItem->order_in_day;
                $targetItem->order_in_day = $currentOrder;
                $targetItem->save();
                $item->save();
            }
        } else {
            $item->update(array_filter($validated));
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Item itinerary berhasil diperbarui.',
            ]);
        }

        return back()->with('success', 'Perubahan tersimpan!');
    }

    public function reorder(Request $request, Itinerary $itinerary): JsonResponse
    {
        $this->authorizeOwner($itinerary);

        $request->validate([
            'items' => ['required', 'array'],
            'items.*.id' => ['required', 'exists:itinerary_items,id'],
            'items.*.day_number' => ['required', 'integer', 'min:1'],
            'items.*.order_in_day' => ['required', 'integer', 'min:1'],
        ]);

        foreach ($request->items as $itemData) {
            ItineraryItem::where('id', $itemData['id'])
                ->where('itinerary_id', $itinerary->id)
                ->update([
                    'day_number' => $itemData['day_number'],
                    'order_in_day' => $itemData['order_in_day'],
                ]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Urutan destinasi berhasil diperbarui.',
        ]);
    }

    public function removeItem(Request $request, Itinerary $itinerary, ItineraryItem $item): JsonResponse|RedirectResponse
    {
        $this->authorizeOwner($itinerary);
        $this->authorizeItemBelongsToItinerary($itinerary, $item);

        $day = $item->day_number;
        $order = $item->order_in_day;
        $item->delete();

        // Re-index remaining items in that day
        ItineraryItem::where('itinerary_id', $itinerary->id)
            ->where('day_number', $day)
            ->where('order_in_day', '>', $order)
            ->decrement('order_in_day');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Destinasi berhasil dihapus dari itinerary.',
            ]);
        }

        return back()->with('success', 'Destinasi dihapus dari itinerary.');
    }

    public function destroy(Itinerary $itinerary): RedirectResponse
    {
        $this->authorizeOwner($itinerary);
        $itinerary->delete();

        return redirect()->route('itineraries.index')
            ->with('success', 'Rencana perjalanan berhasil dihapus.');
    }

    protected function authorizeOwner(Itinerary $itinerary): void
    {
        if ($itinerary->user_id !== Auth::id() && ! (Auth::user()?->isAdmin())) {
            abort(403, 'Anda tidak memiliki akses ke rencana perjalanan ini.');
        }
    }

    protected function authorizeItemBelongsToItinerary(Itinerary $itinerary, ItineraryItem $item): void
    {
        if ($item->itinerary_id !== $itinerary->id) {
            abort(404, 'Item tidak ditemukan di itinerary ini.');
        }
    }
}
