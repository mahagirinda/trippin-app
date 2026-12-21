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
                $hasValidCoords = $item->destination
                    && $item->destination->latitude !== null
                    && $item->destination->longitude !== null;

                if ($previousItem && $hasValidCoords) {
                    $distance = $this->mapsService->calculateDistance(
                        (float) $previousItem->destination->latitude,
                        (float) $previousItem->destination->longitude,
                        (float) $item->destination->latitude,
                        (float) $item->destination->longitude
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

                if ($hasValidCoords) {
                    $previousItem = $item;
                }
            }

            $dayRoutes[$day] = [
                'items' => $items,
                'routes' => $routes,
                'total_distance' => round($totalDayDistance, 2),
                'total_travel_minutes' => $totalDayTravelMinutes,
            ];
        }

        $dayColors = ['#059669', '#2563eb', '#d97706', '#7c3aed', '#e11d48', '#0891b2'];
        $mapDays = [];

        foreach ($dayRoutes as $day => $data) {
            $stops = [];
            foreach ($data['items'] as $item) {
                if (! $item->destination || $item->destination->latitude === null || $item->destination->longitude === null) {
                    continue;
                }

                $routeInfo = $data['routes'][$item->id] ?? null;

                $stops[] = [
                    'item_id' => $item->id,
                    'order_in_day' => $item->order_in_day,
                    'name' => $item->destination->name,
                    'slug' => $item->destination->slug,
                    'location_name' => $item->destination->location_name,
                    'category' => $item->destination->category,
                    'latitude' => (float) $item->destination->latitude,
                    'longitude' => (float) $item->destination->longitude,
                    'notes' => $item->notes,
                    'url' => route('destinations.show', $item->destination),
                    'distance_from_prev_km' => $routeInfo['distance_km'] ?? null,
                    'travel_minutes_from_prev' => $routeInfo['travel_minutes'] ?? null,
                ];
            }

            $dayGoogleMapsUrl = null;
            if (count($stops) === 1) {
                $dayGoogleMapsUrl = sprintf(
                    'https://www.google.com/maps/dir/?api=1&destination=%s,%s&travelmode=driving',
                    $stops[0]['latitude'],
                    $stops[0]['longitude']
                );
            } elseif (count($stops) >= 2) {
                $firstStop = $stops[0];
                $lastStop = $stops[count($stops) - 1];
                $middleStops = array_slice($stops, 1, -1);

                $queryParams = [
                    'api' => '1',
                    'origin' => $firstStop['latitude'].','.$firstStop['longitude'],
                    'destination' => $lastStop['latitude'].','.$lastStop['longitude'],
                    'travelmode' => 'driving',
                ];

                if (! empty($middleStops)) {
                    $queryParams['waypoints'] = implode('|', array_map(
                        static fn (array $stop): string => $stop['latitude'].','.$stop['longitude'],
                        $middleStops
                    ));
                }

                $dayGoogleMapsUrl = 'https://www.google.com/maps/dir/?'.http_build_query($queryParams);
            }

            $dayRoutes[$day]['google_maps_url'] = $dayGoogleMapsUrl;

            $mapDays[] = [
                'day_number' => (int) $day,
                'color' => $dayColors[max(0, ((int) $day) - 1) % count($dayColors)],
                'total_distance' => $data['total_distance'],
                'total_travel_minutes' => $data['total_travel_minutes'],
                'google_maps_url' => $dayGoogleMapsUrl,
                'stops' => $stops,
            ];
        }

        $basemaps = config('tripin.basemaps', []);
        $defaultBasemap = (string) config('tripin.default_basemap', 'osm');

        $allDestinations = Destination::orderBy('name')->get(['id', 'name', 'location_name', 'category']);

        return view('itineraries.show', compact(
            'itinerary',
            'dayRoutes',
            'mapDays',
            'basemaps',
            'defaultBasemap',
            'allDestinations'
        ));
    }

    public function weather(Itinerary $itinerary): JsonResponse
    {
        $this->authorizeOwner($itinerary);

        $itinerary->load(['items.destination']);

        $weatherData = [];
        $startDate = $itinerary->start_date;
        $endDate = $itinerary->end_date;
        $maxForecastDays = (int) config('tripin.forecast_days', 7);

        $rangeStart = $startDate?->format('Y-m-d');
        $rangeEnd = $endDate?->format('Y-m-d');

        if ($startDate && ! $endDate && $itinerary->items->isNotEmpty()) {
            $maxDayNumber = max(1, (int) $itinerary->items->max('day_number'));
            $rangeEnd = $startDate->copy()->addDays($maxDayNumber - 1)->format('Y-m-d');
        }

        $forecastsByCoordinate = [];
        $primaryForecast = null;

        foreach ($itinerary->items->sortBy(['day_number', 'order_in_day']) as $item) {
            $destination = $item->destination;
            if (! $destination || $destination->latitude === null || $destination->longitude === null) {
                $weatherData[$item->id] = [
                    'available' => false,
                    'message' => 'Koordinat destinasi tidak tersedia',
                ];

                continue;
            }

            $lat = (float) $destination->latitude;
            $lon = (float) $destination->longitude;
            $coordKey = sprintf('%s_%s', round($lat, 4), round($lon, 4));

            if (! array_key_exists($coordKey, $forecastsByCoordinate)) {
                $forecastsByCoordinate[$coordKey] = $this->weatherService->getMultiDayForecast(
                    $lat,
                    $lon,
                    $maxForecastDays,
                    $rangeStart,
                    $rangeEnd
                );
            }

            $multiDay = $forecastsByCoordinate[$coordKey];

            if ($primaryForecast === null) {
                $primaryForecast = array_merge($multiDay, [
                    'location_label' => $destination->name,
                ]);
            }

            $itemDate = $startDate
                ? $startDate->copy()->addDays($item->day_number - 1)->format('Y-m-d')
                : null;

            $matchedDay = null;
            if ($itemDate && ($multiDay['available'] ?? false)) {
                foreach ($multiDay['days'] as $dayEntry) {
                    if ($dayEntry['date'] === $itemDate) {
                        $matchedDay = $dayEntry;
                        break;
                    }
                }
            }

            if ($matchedDay !== null) {
                $weather = [
                    'available' => true,
                    'temperature' => $matchedDay['temperature'],
                    'temp_min' => $matchedDay['temp_min'],
                    'temp_max' => $matchedDay['temp_max'],
                    'humidity' => null,
                    'wind_speed' => $matchedDay['wind_speed'],
                    'precipitation_probability' => $matchedDay['precipitation_probability'],
                    'weather_code' => $matchedDay['weather_code'],
                    'description' => $matchedDay['description'],
                    'icon' => $matchedDay['icon'],
                    'is_forecast' => true,
                    'fallback_current' => false,
                    'date' => $matchedDay['date'],
                ];
            } else {
                $weather = $this->weatherService->getWeatherForDate($lat, $lon, $itemDate);
            }

            $dateLabel = null;
            if ($itemDate) {
                $dateLabel = Carbon::parse($itemDate)->locale('id')->translatedFormat('d M Y');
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
            'forecast' => $primaryForecast ?? [
                'available' => false,
                'is_forecast' => false,
                'start_date' => $rangeStart,
                'end_date' => $rangeEnd,
                'days_count' => 0,
                'location_label' => null,
                'days' => [],
                'fallback_reason' => 'no_items',
                'message' => 'Tambahkan destinasi untuk melihat prakiraan cuaca multi-hari.',
            ],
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
