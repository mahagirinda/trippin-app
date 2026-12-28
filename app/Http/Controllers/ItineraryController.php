<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreItineraryRequest;
use App\Models\Destination;
use App\Models\Itinerary;
use App\Models\ItineraryExpense;
use App\Models\ItineraryItem;
use App\Models\User;
use App\Services\MapsService;
use App\Services\TravelAiService;
use App\Services\WeatherService;
use App\Support\CurrencyInput;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ItineraryController extends Controller
{
    protected MapsService $mapsService;

    protected WeatherService $weatherService;

    protected TravelAiService $travelAiService;

    public function __construct(MapsService $mapsService, WeatherService $weatherService, TravelAiService $travelAiService)
    {
        $this->mapsService = $mapsService;
        $this->weatherService = $weatherService;
        $this->travelAiService = $travelAiService;
    }

    public function index(): View
    {
        $user = Auth::user();
        $itineraries = $user->itineraries()
            ->with(['items.destination.images'])
            ->withSum('expenses', 'amount')
            ->latest()
            ->latest('id')
            ->paginate(9);

        $calendarTrips = $user->itineraries()
            ->whereNotNull('start_date')
            ->orderBy('start_date')
            ->get(['id', 'title', 'start_date', 'end_date']);

        return view('itineraries.index', compact('itineraries', 'calendarTrips'));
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

        $itinerary->load(['items.destination.images', 'expenses']);

        $summary = $this->buildItinerarySummary($itinerary);
        $dayRoutes = $summary['dayRoutes'];
        $budgetBreakdown = $summary['budgetBreakdown'];

        $allDestinations = Destination::orderBy('name')->get(['id', 'name', 'location_name', 'category']);
        $budgetCategories = ItineraryItem::BUDGET_CATEGORIES;

        $dayColors = ['#059669', '#2563eb', '#d97706', '#9333ea', '#e11d48', '#0891b2'];
        $mapDays = [];

        foreach ($dayRoutes as $day => $data) {
            $stops = [];
            foreach ($data['items'] as $item) {
                if (! $item->destination || $item->destination->latitude === null || $item->destination->longitude === null) {
                    continue;
                }

                $route = $data['routes'][$item->id] ?? null;
                $stops[] = [
                    'item_id' => $item->id,
                    'order_in_day' => $item->order_in_day,
                    'name' => $item->destination->name,
                    'location_name' => $item->destination->location_name,
                    'latitude' => (float) $item->destination->latitude,
                    'longitude' => (float) $item->destination->longitude,
                    'url' => route('destinations.show', $item->destination),
                    'notes' => $item->notes,
                    'distance_from_prev_km' => $route['distance_km'] ?? null,
                    'travel_minutes_from_prev' => $route['travel_minutes'] ?? null,
                ];
            }

            if (count($stops) > 0) {
                $mapDays[] = [
                    'day_number' => (int) $day,
                    'color' => $dayColors[((int) $day - 1) % count($dayColors)],
                    'total_distance' => $data['total_distance'],
                    'stops' => $stops,
                ];
            }
        }

        $basemaps = config('tripin.basemaps', []);
        $defaultBasemap = (string) config('tripin.default_basemap', 'osm');
        $aiAnalysis = $this->travelAiService->getCachedItineraryAnalysis($itinerary);

        return view('itineraries.show', compact(
            'itinerary',
            'dayRoutes',
            'budgetBreakdown',
            'allDestinations',
            'budgetCategories',
            'dayColors',
            'mapDays',
            'basemaps',
            'defaultBasemap',
            'aiAnalysis'
        ));
    }

    public function clone(Itinerary $itinerary): RedirectResponse
    {
        $this->authorizeOwner($itinerary);

        $itinerary->load(['items', 'expenses']);

        $cloned = DB::transaction(function () use ($itinerary): Itinerary {
            $newItinerary = $itinerary->replicate();
            $newItinerary->user_id = Auth::id();
            $newItinerary->title = Str::limit($itinerary->title, 235, '').' (Salinan)';
            $newItinerary->save();

            foreach ($itinerary->items as $item) {
                $newItem = $item->replicate();
                $newItem->itinerary_id = $newItinerary->id;
                $newItem->save();
            }

            foreach ($itinerary->expenses as $expense) {
                $newExpense = $expense->replicate();
                $newExpense->itinerary_id = $newItinerary->id;
                $newExpense->save();
            }

            return $newItinerary;
        });

        return redirect()->route('itineraries.show', $cloned)
            ->with('success', 'Itinerary berhasil dikloning! Anda sekarang melihat versi salinan.');
    }

    public function optimizeRoute(Request $request, Itinerary $itinerary): RedirectResponse
    {
        $this->authorizeOwner($itinerary);

        $validated = $request->validate([
            'day_number' => ['nullable', 'integer', 'min:1'],
        ]);

        $itinerary->load(['items.destination']);

        $targetDay = isset($validated['day_number']) ? (int) $validated['day_number'] : null;
        $items = $targetDay !== null
            ? $itinerary->items->where('day_number', $targetDay)
            : $itinerary->items;

        $itemsByDay = $items->toBase()->groupBy('day_number');

        $changes = [];
        $savedKm = 0;
        $hasRoute = false;
        foreach ($itemsByDay as $dayItems) {
            $route = $this->mapsService->optimizeDailyRoute($dayItems);
            if ($route === null) {
                continue;
            }

            $hasRoute = true;
            if ($route['saved_km'] > 0) {
                $changes[] = $route['items'];
                $savedKm += $route['saved_km'];
            }
        }

        if (! $hasRoute) {
            return back()->with('info', 'Perlu minimal 3 destinasi berkoordinat dalam satu hari. Dua destinasi memiliki jarak yang sama di kedua arah.');
        }

        if (! $changes) {
            return back()->with('info', 'Urutan tetap. Tidak ditemukan rute yang lebih pendek.');
        }

        DB::transaction(function () use ($changes): void {
            foreach ($changes as $orderedItems) {
                $previous = null;
                foreach ($orderedItems as $index => $item) {
                    $destination = $item->destination;
                    $travelMinutes = null;
                    if ($previous !== null) {
                        $distance = $this->mapsService->calculateDistance(
                            $previous->latitude, $previous->longitude,
                            $destination->latitude, $destination->longitude
                        );
                        $travelMinutes = $this->mapsService->estimateTravelMinutes($distance);
                    }

                    $item->update([
                        'order_in_day' => $index + 1,
                        'estimated_travel_minutes' => $travelMinutes,
                    ]);
                    $previous = $destination;
                }
            }
        });

        $scope = $targetDay !== null ? "hari ke-{$targetDay}" : 'untuk '.count($changes).' hari';

        return back()->with('success', "Rute {$scope} diperbarui. Jarak berkurang ".number_format($savedKm, 2, ',', '.').' km.');
    }

    public function print(Itinerary $itinerary): View
    {
        $this->authorizeOwner($itinerary);

        $itinerary->load(['items.destination', 'expenses', 'user']);

        $summary = $this->buildItinerarySummary($itinerary);

        return view('itineraries.print', [
            'itinerary' => $itinerary,
            'dayRoutes' => $summary['dayRoutes'],
            'budgetBreakdown' => $summary['budgetBreakdown'],
            'budgetCategories' => ItineraryItem::BUDGET_CATEGORIES,
            'aiAnalysis' => $this->travelAiService->getCachedItineraryAnalysis($itinerary),
            'generatedAt' => now(),
        ]);
    }

    public function exportPdf(Itinerary $itinerary): Response
    {
        $this->authorizeOwner($itinerary);

        $itinerary->load(['items.destination', 'expenses', 'user']);

        $summary = $this->buildItinerarySummary($itinerary);
        $dayRoutes = $summary['dayRoutes'];
        $budgetBreakdown = $summary['budgetBreakdown'];

        $pdf = Pdf::loadView('itineraries.pdf', [
            'itinerary' => $itinerary,
            'dayRoutes' => $dayRoutes,
            'budgetBreakdown' => $budgetBreakdown,
            'budgetCategories' => ItineraryItem::BUDGET_CATEGORIES,
            'aiAnalysis' => $this->travelAiService->getCachedItineraryAnalysis($itinerary),
            'generatedAt' => now(),
        ])->setPaper('a4', 'portrait');

        $filename = Str::slug($itinerary->title ?: 'itinerary').'-tripin.pdf';

        return $pdf->download($filename);
    }

    /**
     * Menghitung ringkasan rute harian (jarak, waktu tempuh) serta rincian anggaran per hari dan per kategori.
     *
     * @return array{dayRoutes: array<int, array<string, mixed>>, budgetBreakdown: array<string, mixed>}
     */
    protected function buildItinerarySummary(Itinerary $itinerary): array
    {
        $itemsByDay = $itinerary->items
            ->sortBy(['day_number', 'order_in_day'])
            ->groupBy('day_number');

        /** @var array<int, array{items: mixed, routes: array<int, mixed>, total_distance: float, total_travel_minutes: int, day_budget: int}> $dayRoutes */
        $dayRoutes = [];
        $totalBudget = 0;
        $totalDistance = 0.0;
        $totalTravelMinutes = 0;
        $budgetByDay = [];
        $categoryTotals = [];

        foreach (array_keys(ItineraryItem::BUDGET_CATEGORIES) as $catKey) {
            $categoryTotals[$catKey] = 0;
        }

        foreach ($itemsByDay as $day => $items) {
            $routes = [];
            $totalDayDistance = 0.0;
            $totalDayTravelMinutes = 0;
            $dayBudget = 0;
            $previousItem = null;

            foreach ($items as $item) {
                $itemBudget = $item->effective_budget;
                $dayBudget += $itemBudget;

                $categoryKey = array_key_exists($item->budget_category ?? '', $categoryTotals)
                    ? $item->budget_category
                    : 'tiket';
                $categoryTotals[$categoryKey] += $itemBudget;

                $hasValidCoords = $item->destination !== null
                    && $item->destination->latitude !== null
                    && $item->destination->longitude !== null;

                if ($previousItem && $previousItem->destination && $hasValidCoords
                    && $previousItem->destination->latitude !== null
                    && $previousItem->destination->longitude !== null) {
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

            $roundedDayDistance = round($totalDayDistance, 2);
            $totalBudget += $dayBudget;
            $totalDistance += $roundedDayDistance;
            $totalTravelMinutes += $totalDayTravelMinutes;
            $budgetByDay[$day] = $dayBudget;

            $dayRoutes[(int) $day] = [
                'items' => $items,
                'routes' => $routes,
                'total_distance' => $roundedDayDistance,
                'total_travel_minutes' => $totalDayTravelMinutes,
                'day_budget' => $dayBudget,
            ];
        }

        $byCategory = [];
        $generalExpenses = 0;

        foreach ($itinerary->expenses as $expense) {
            $amount = (int) $expense->amount;
            $catKey = array_key_exists($expense->category, $categoryTotals) ? $expense->category : 'lainnya';
            $categoryTotals[$catKey] += $amount;
            $totalBudget += $amount;

            if ($expense->day_number !== null) {
                $dayNum = (int) $expense->day_number;
                $budgetByDay[$dayNum] = ($budgetByDay[$dayNum] ?? 0) + $amount;
                if (isset($dayRoutes[$dayNum])) {
                    $dayRoutes[$dayNum]['day_budget'] = (int) $dayRoutes[$dayNum]['day_budget'] + $amount;
                }
            } else {
                $generalExpenses += $amount;
            }
        }

        ksort($budgetByDay);

        foreach (ItineraryItem::BUDGET_CATEGORIES as $key => $label) {
            $amount = $categoryTotals[$key] ?? 0;
            $byCategory[$key] = [
                'label' => $label,
                'amount' => $amount,
                'percentage' => $totalBudget > 0 ? round(($amount / $totalBudget) * 100, 1) : 0.0,
            ];
        }

        return [
            'dayRoutes' => $dayRoutes,
            'budgetBreakdown' => [
                'total_budget' => $totalBudget,
                'general_expenses' => $generalExpenses,
                'by_day' => $budgetByDay,
                'by_category' => $byCategory,
                'total_distance' => round($totalDistance, 2),
                'total_travel_minutes' => $totalTravelMinutes,
            ],
        ];
    }

    public function addExpense(Request $request, Itinerary $itinerary): RedirectResponse
    {
        $this->authorizeOwner($itinerary);

        if ($request->has('amount')) {
            $request->merge([
                'amount' => CurrencyInput::normalize($request->input('amount')),
            ]);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', Rule::in(array_keys(ItineraryItem::BUDGET_CATEGORIES))],
            'amount' => ['required', 'integer', 'min:0'],
            'day_number' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        $itinerary->expenses()->create([
            'title' => $validated['title'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'day_number' => $validated['day_number'] ?? null,
        ]);

        $this->travelAiService->forgetItineraryAnalysisCache($itinerary->id);

        return back()->with('success', 'Pengeluaran tambahan berhasil ditambahkan ke Budget Breakdown.');
    }

    public function removeExpense(Itinerary $itinerary, ItineraryExpense $expense): RedirectResponse
    {
        $this->authorizeOwner($itinerary);

        if ($expense->itinerary_id !== $itinerary->id) {
            abort(404, 'Pengeluaran tidak ditemukan di itinerary ini.');
        }

        $expense->delete();
        $this->travelAiService->forgetItineraryAnalysisCache($itinerary->id);

        return back()->with('success', 'Pengeluaran tambahan berhasil dihapus.');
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

        if ($request->has('custom_budget')) {
            $request->merge([
                'custom_budget' => CurrencyInput::normalize($request->input('custom_budget')),
            ]);
        }

        $validated = $request->validate([
            'destination_id' => ['required', 'exists:destinations,id'],
            'day_number' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
            'custom_budget' => ['nullable', 'integer', 'min:0'],
            'budget_category' => ['nullable', 'string', Rule::in(array_keys(ItineraryItem::BUDGET_CATEGORIES))],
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
            'custom_budget' => $validated['custom_budget'] ?? null,
            'budget_category' => $validated['budget_category'] ?? 'tiket',
        ]);

        $this->travelAiService->forgetItineraryAnalysisCache($itinerary->id);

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

        if ($request->has('custom_budget')) {
            $request->merge([
                'custom_budget' => CurrencyInput::normalize($request->input('custom_budget')),
            ]);
        }

        $validated = $request->validate([
            'day_number' => ['nullable', 'integer', 'min:1'],
            'order_in_day' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
            'custom_budget' => ['nullable', 'integer', 'min:0'],
            'budget_category' => ['nullable', 'string', Rule::in(array_keys(ItineraryItem::BUDGET_CATEGORIES))],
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
            $updateData = array_filter(
                collect($validated)->only(['day_number', 'order_in_day', 'notes', 'budget_category'])->all(),
                fn ($value) => $value !== null
            );

            if ($request->exists('custom_budget')) {
                $updateData['custom_budget'] = $validated['custom_budget'];
            }

            if ($request->exists('notes')) {
                $updateData['notes'] = $validated['notes'];
            }

            $item->update($updateData);
        }

        $this->travelAiService->forgetItineraryAnalysisCache($itinerary->id);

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

        $this->travelAiService->forgetItineraryAnalysisCache($itinerary->id);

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

        $this->travelAiService->forgetItineraryAnalysisCache($itinerary->id);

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
        $user = Auth::user();
        $isAdmin = $user instanceof User && $user->isAdmin();

        if ($itinerary->user_id !== Auth::id() && ! $isAdmin) {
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
