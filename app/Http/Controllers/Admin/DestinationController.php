<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDestinationRequest;
use App\Http\Requests\UpdateDestinationRequest;
use App\Models\AuditLog;
use App\Models\Destination;
use App\Models\Review;
use App\Models\User;
use App\Services\MapsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DestinationController extends Controller
{
    public function __construct(
        protected MapsService $mapsService
    ) {}

    public function importMaps(Request $request): View
    {
        $query = trim((string) $request->get('q', ''));
        $places = [];

        if ($query !== '') {
            $rawPlaces = $this->mapsService->searchPlaces($query, 15);
            foreach ($rawPlaces as $p) {
                $exists = Destination::where('name', $p['name'])
                    ->orWhere(function ($q) use ($p) {
                        $q->whereBetween('latitude', [$p['latitude'] - 0.002, $p['latitude'] + 0.002])
                            ->whereBetween('longitude', [$p['longitude'] - 0.002, $p['longitude'] + 0.002]);
                    })->exists();

                $p['already_in_catalog'] = $exists;
                $places[] = $p;
            }
        }

        return view('admin.destinations.import-maps', compact('query', 'places'));
    }

    public function storeImportMaps(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'category' => ['required', 'in:pantai,gunung,budaya,kuliner,lainnya'],
            'price_estimate' => ['nullable', 'numeric', 'min:0'],
            'opening_hours' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
        ]);

        $destination = $this->mapsService->findOrCreateFromMap($validated, Auth::id());

        AuditLog::record(
            event: 'admin_destination_imported',
            description: "Admin mengimpor destinasi '{$destination->name}' dari Maps.",
            user: Auth::user(),
            category: 'admin',
            status: 'success',
            auditable: $destination,
            metadata: [
                'destination_id' => $destination->id,
                'destination_name' => $destination->name,
                'category' => $destination->category,
            ],
            request: $request,
        );

        return redirect()->route('admin.destinations.index')
            ->with('success', "Destinasi '{$destination->name}' berhasil diimpor dari Maps ke katalog!");
    }

    public function index(Request $request): View
    {
        $stats = [
            'total_destinations' => Destination::count(),
            'total_users' => User::count(),
            'total_reviews' => Review::count(),
        ];

        $query = Destination::with(['creator'])->withCount('reviews');

        if ($request->filled('q')) {
            $searchTerm = '%'.$request->q.'%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('location_name', 'like', $searchTerm);
            });
        }

        $destinations = $query->latest()->paginate(10)->withQueryString();

        return view('admin.destinations.index', compact('stats', 'destinations'));
    }

    public function create(): View
    {
        return view('admin.destinations.create');
    }

    public function store(StoreDestinationRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $slug = Str::slug($validated['name']);
        $originalSlug = $slug;
        $counter = 1;
        while (Destination::where('slug', $slug)->exists()) {
            $slug = $originalSlug.'-'.$counter++;
        }
        $validated['slug'] = $slug;
        $validated['created_by'] = Auth::id();

        if ($request->hasFile('cover_image')) {
            $path = $request->file('cover_image')->store('destinations', 'public');
            $validated['cover_image'] = $path;
        }

        $destination = Destination::create($validated);

        AuditLog::record(
            event: 'admin_destination_created',
            description: "Admin menambahkan destinasi baru '{$destination->name}'.",
            user: Auth::user(),
            category: 'admin',
            status: 'success',
            auditable: $destination,
            metadata: [
                'destination_id' => $destination->id,
                'destination_name' => $destination->name,
                'category' => $destination->category,
            ],
            request: $request,
        );

        return redirect()->route('admin.destinations.index')
            ->with('success', 'Destinasi wisata berhasil ditambahkan!');
    }

    public function edit(Destination $destination): View
    {
        return view('admin.destinations.edit', compact('destination'));
    }

    public function update(UpdateDestinationRequest $request, Destination $destination): RedirectResponse
    {
        $validated = $request->validated();

        if ($destination->name !== $validated['name']) {
            $slug = Str::slug($validated['name']);
            $originalSlug = $slug;
            $counter = 1;
            while (Destination::where('slug', $slug)->where('id', '!=', $destination->id)->exists()) {
                $slug = $originalSlug.'-'.$counter++;
            }
            $validated['slug'] = $slug;
        }

        if ($request->hasFile('cover_image')) {
            if ($destination->cover_image && Storage::disk('public')->exists($destination->cover_image)) {
                Storage::disk('public')->delete($destination->cover_image);
            }
            $path = $request->file('cover_image')->store('destinations', 'public');
            $validated['cover_image'] = $path;
        }

        $destination->fill($validated);
        $changedFields = array_keys($destination->getDirty());
        $destination->save();

        AuditLog::record(
            event: 'admin_destination_updated',
            description: "Admin memperbarui destinasi '{$destination->name}'.",
            user: Auth::user(),
            category: 'admin',
            status: 'success',
            auditable: $destination,
            metadata: [
                'destination_id' => $destination->id,
                'destination_name' => $destination->name,
                'changed_fields' => $changedFields,
            ],
            request: $request,
        );

        return redirect()->route('admin.destinations.index')
            ->with('success', 'Destinasi wisata berhasil diperbarui!');
    }

    public function destroy(Request $request, Destination $destination): RedirectResponse
    {
        if ($destination->cover_image && Storage::disk('public')->exists($destination->cover_image)) {
            Storage::disk('public')->delete($destination->cover_image);
        }

        $snapshot = [
            'destination_id' => $destination->id,
            'destination_name' => $destination->name,
            'slug' => $destination->slug,
        ];
        $destination->delete();

        AuditLog::record(
            event: 'admin_destination_deleted',
            description: "Admin menghapus destinasi '{$snapshot['destination_name']}'.",
            user: Auth::user(),
            category: 'admin',
            status: 'warning',
            auditable: null,
            metadata: $snapshot,
            request: $request,
        );

        return redirect()->route('admin.destinations.index')
            ->with('success', 'Destinasi wisata berhasil dihapus!');
    }
}
