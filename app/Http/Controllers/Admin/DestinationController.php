<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDestinationRequest;
use App\Http\Requests\UpdateDestinationRequest;
use App\Models\AuditLog;
use App\Models\Destination;
use App\Models\Review;
use App\Models\User;
use App\Services\DestinationImportExportService;
use App\Services\MapsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DestinationController extends Controller
{
    public function __construct(
        protected MapsService $mapsService,
        protected DestinationImportExportService $importExportService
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

        $query = Destination::with(['creator', 'images'])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating');

        if ($request->filled('q')) {
            $searchTerm = '%'.$request->q.'%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('location_name', 'like', $searchTerm);
            });
        }

        $destinations = $query->latest()->paginate(10)->withQueryString();
        $trashedCount = Destination::onlyTrashed()->count();

        return view('admin.destinations.index', compact('stats', 'destinations', 'trashedCount'));
    }

    public function create(): View
    {
        return view('admin.destinations.create');
    }

    public function store(StoreDestinationRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $slug = Str::slug($validated['name']) ?: 'destinasi-'.Str::lower(Str::random(6));
        $originalSlug = $slug;
        $counter = 1;

        while (Destination::withTrashed()->where('slug', $slug)->exists()) {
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

        $request->validate([
            'gallery' => ['nullable', 'array', 'max:6'],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($destination->name !== $validated['name']) {
            $slug = Str::slug($validated['name']) ?: 'destinasi-'.Str::lower(Str::random(6));
            $originalSlug = $slug;
            $counter = 1;
            while (Destination::withTrashed()->where('slug', $slug)->where('id', '!=', $destination->id)->exists()) {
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

        $order = (int) $destination->images()->reorder()->max('sort_order');

        foreach ($request->file('gallery', []) as $photo) {
            $destination->images()->create([
                'path' => $photo->store('destinations', 'public'),
                'sort_order' => ++$order,
            ]);
        }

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
        // Jangan hapus file cover_image saat soft delete agar tetap utuh bila dipulihkan.
        $snapshot = [
            'destination_id' => $destination->id,
            'destination_name' => $destination->name,
            'slug' => $destination->slug,
            'soft_delete' => true,
        ];
        $destination->delete();

        AuditLog::record(
            event: 'admin_destination_deleted',
            description: "Admin memindahkan destinasi '{$snapshot['destination_name']}' ke Tempat Sampah.",
            user: Auth::user(),
            category: 'admin',
            status: 'warning',
            auditable: $destination,
            metadata: $snapshot,
            request: $request,
        );

        return redirect()->route('admin.destinations.index')
            ->with('success', 'Destinasi dipindahkan ke Tempat Sampah dan dapat dipulihkan.');
    }

    public function export(Request $request): StreamedResponse
    {
        $search = $request->filled('q') ? (string) $request->query('q') : null;
        $category = $request->filled('category') ? (string) $request->query('category') : null;

        AuditLog::record(
            event: 'admin_destinations_exported',
            description: 'Admin mengekspor data destinasi ke file CSV.',
            user: Auth::user(),
            category: 'admin',
            status: 'success',
            auditable: null,
            metadata: [
                'search_filter' => $search,
                'category_filter' => $category,
            ],
            request: $request,
        );

        return $this->importExportService->exportCsv($search, $category);
    }

    public function downloadTemplate(): StreamedResponse
    {
        return $this->importExportService->downloadTemplateCsv();
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:csv,txt', 'extensions:csv'],
            'skip_duplicates' => ['nullable', 'boolean'],
        ], [
            'file.required' => 'Pilih file CSV destinasi terlebih dahulu.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
            'file.mimes' => 'Format file harus berupa CSV yang valid.',
            'file.extensions' => 'Ekstensi file wajib .csv.',
        ]);

        $skipDuplicates = $request->boolean('skip_duplicates', true);

        try {
            $result = $this->importExportService->importCsv(
                file: $validated['file'],
                userId: (int) Auth::id(),
                skipDuplicates: $skipDuplicates,
            );
        } catch (\RuntimeException $e) {
            return redirect()->route('admin.destinations.index')
                ->with('error', $e->getMessage());
        }

        AuditLog::record(
            event: 'admin_destinations_imported_bulk',
            description: "Admin mengimpor {$result['imported']} destinasi dari CSV (dilewati: {$result['skipped']}, gagal: {$result['failed']}).",
            user: Auth::user(),
            category: 'admin',
            status: $result['imported'] > 0 ? 'success' : 'warning',
            auditable: null,
            metadata: [
                'filename' => $validated['file']->getClientOriginalName(),
                'imported' => $result['imported'],
                'skipped' => $result['skipped'],
                'failed' => $result['failed'],
                'skip_duplicates' => $skipDuplicates,
            ],
            request: $request,
        );

        $message = "Impor CSV selesai: {$result['imported']} berhasil, {$result['skipped']} dilewati, {$result['failed']} gagal.";

        return redirect()->route('admin.destinations.index')
            ->with($result['imported'] > 0 || $result['failed'] === 0 ? 'success' : 'error', $message)
            ->with('import_summary', $result);
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:delete,update_category'],
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['required', 'integer', 'distinct', Rule::exists('destinations', 'id')->whereNull('deleted_at')],
            'category' => ['required_if:action,update_category', 'nullable', 'in:pantai,gunung,budaya,kuliner,lainnya'],
        ], [
            'action.required' => 'Pilih tindakan massal terlebih dahulu.',
            'action.in' => 'Tindakan massal tidak valid.',
            'ids.required' => 'Pilih minimal satu destinasi terlebih dahulu.',
            'ids.min' => 'Pilih minimal satu destinasi terlebih dahulu.',
            'ids.max' => 'Maksimal 200 destinasi per tindakan massal.',
            'ids.*.exists' => 'Sebagian destinasi yang dipilih tidak ditemukan.',
            'category.required_if' => 'Pilih kategori tujuan untuk pembaruan massal.',
            'category.in' => 'Kategori harus salah satu dari: pantai, gunung, budaya, kuliner, lainnya.',
        ]);

        $action = $validated['action'];
        $ids = array_map('intval', $validated['ids']);
        $search = $request->filled('current_q') ? trim((string) $request->input('current_q')) : null;
        $redirectParams = $search !== null && $search !== '' ? ['q' => $search] : [];

        if ($action === 'update_category') {
            $targetCategory = $validated['category'];

            $result = DB::transaction(function () use ($ids, $targetCategory) {
                $destinations = Destination::whereIn('id', $ids)->get(['id', 'name', 'category']);

                $updatedIds = [];
                $unchangedCount = 0;

                foreach ($destinations as $destination) {
                    if ($destination->category === $targetCategory) {
                        $unchangedCount++;

                        continue;
                    }
                    $updatedIds[] = $destination->id;
                }

                if (! empty($updatedIds)) {
                    Destination::whereIn('id', $updatedIds)->update([
                        'category' => $targetCategory,
                        'updated_at' => now(),
                    ]);
                }

                return [
                    'updated' => count($updatedIds),
                    'unchanged' => $unchangedCount,
                    'names' => $destinations->pluck('name')->all(),
                ];
            });

            AuditLog::record(
                event: 'admin_destinations_bulk_updated',
                description: "Admin memperbarui kategori massal {$result['updated']} destinasi menjadi '{$targetCategory}'.",
                user: Auth::user(),
                category: 'admin',
                status: 'success',
                auditable: null,
                metadata: [
                    'destination_ids' => $ids,
                    'target_category' => $targetCategory,
                    'updated_count' => $result['updated'],
                    'unchanged_count' => $result['unchanged'],
                    'destination_names' => $result['names'],
                ],
                request: $request,
            );

            $label = ucfirst($targetCategory);
            $message = $result['updated'] > 0
                ? "Kategori {$result['updated']} destinasi berhasil diperbarui menjadi {$label}"
                    .($result['unchanged'] > 0 ? " ({$result['unchanged']} sudah berkategori {$label})." : '.')
                : "Semua {$result['unchanged']} destinasi terpilih sudah berkategori {$label}.";

            return redirect()->route('admin.destinations.index', $redirectParams)
                ->with('success', $message);
        }

        // Action: delete (soft delete massal)
        $deletedSnapshots = [];

        DB::transaction(function () use ($ids, &$deletedSnapshots) {
            $destinations = Destination::whereIn('id', $ids)->get();

            foreach ($destinations as $destination) {
                $deletedSnapshots[] = [
                    'destination_id' => $destination->id,
                    'destination_name' => $destination->name,
                    'slug' => $destination->slug,
                ];

                $destination->delete();
            }
        });

        $deletedCount = count($deletedSnapshots);

        AuditLog::record(
            event: 'admin_destinations_bulk_deleted',
            description: "Admin memindahkan massal {$deletedCount} destinasi ke Tempat Sampah.",
            user: Auth::user(),
            category: 'admin',
            status: 'warning',
            auditable: null,
            metadata: [
                'deleted_count' => $deletedCount,
                'soft_delete' => true,
                'destinations' => $deletedSnapshots,
            ],
            request: $request,
        );

        return redirect()->route('admin.destinations.index', $redirectParams)
            ->with('success', "{$deletedCount} destinasi dipindahkan ke Tempat Sampah dan masih dapat dipulihkan.");
    }

    public function trash(Request $request): View
    {
        $query = Destination::onlyTrashed()
            ->with(['creator'])
            ->withCount(['reviews', 'itineraryItems']);

        if ($request->filled('q')) {
            $searchTerm = '%'.trim((string) $request->q).'%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                    ->orWhere('location_name', 'like', $searchTerm);
            });
        }

        $trashedDestinations = $query->orderByDesc('deleted_at')->paginate(10)->withQueryString();
        $trashedCount = Destination::onlyTrashed()->count();

        return view('admin.trash', compact('trashedDestinations', 'trashedCount'));
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        $destination = Destination::onlyTrashed()->findOrFail($id);
        $destination->restore();

        AuditLog::record(
            event: 'admin_destination_restored',
            description: "Admin memulihkan destinasi '{$destination->name}' dari Tempat Sampah.",
            user: Auth::user(),
            category: 'admin',
            status: 'success',
            auditable: $destination,
            metadata: [
                'destination_id' => $destination->id,
                'destination_name' => $destination->name,
                'slug' => $destination->slug,
            ],
            request: $request,
        );

        return redirect()->route('admin.destinations.trash')
            ->with('success', "Destinasi '{$destination->name}' berhasil dipulihkan ke katalog!");
    }

    public function restoreAll(Request $request): RedirectResponse
    {
        $trashedCount = Destination::onlyTrashed()->count();
        if ($trashedCount === 0) {
            return redirect()->route('admin.destinations.trash')
                ->with('error', 'Tempat Sampah sudah kosong.');
        }

        $restoredSnapshots = [];

        DB::transaction(function () use (&$restoredSnapshots) {
            $items = Destination::onlyTrashed()->get();

            foreach ($items as $item) {
                $restoredSnapshots[] = [
                    'destination_id' => $item->id,
                    'destination_name' => $item->name,
                    'slug' => $item->slug,
                ];

                $item->restore();
            }
        });

        $restoredCount = count($restoredSnapshots);

        if ($restoredCount === 0) {
            return redirect()->route('admin.destinations.trash')
                ->with('error', 'Tempat Sampah sudah kosong.');
        }

        AuditLog::record(
            event: 'admin_destinations_restored_all',
            description: "Admin memulihkan semua destinasi dari Tempat Sampah ({$restoredCount} destinasi dipulihkan).",
            user: Auth::user(),
            category: 'admin',
            status: 'success',
            auditable: null,
            metadata: [
                'restored_count' => $restoredCount,
                'destinations' => $restoredSnapshots,
            ],
            request: $request,
        );

        return redirect()->route('admin.destinations.trash')
            ->with('success', "Semua destinasi ({$restoredCount}) berhasil dipulihkan ke katalog!");
    }

    public function forceDelete(Request $request, int $id): RedirectResponse
    {
        $destination = Destination::onlyTrashed()->with('images')->findOrFail($id);
        $imagesToDelete = [];
        if ($destination->cover_image) {
            $imagesToDelete[] = $destination->cover_image;
        }
        foreach ($destination->images as $img) {
            if (! Str::startsWith($img->path, ['http://', 'https://'])) {
                $imagesToDelete[] = $img->path;
            }
        }
        $snapshot = [
            'destination_id' => $destination->id,
            'destination_name' => $destination->name,
            'slug' => $destination->slug,
        ];

        $destination->forceDelete();

        // Hapus file cover_image dan foto galeri lokal setelah baris DB benar-benar terhapus permanen
        foreach (array_unique($imagesToDelete) as $imagePath) {
            if (Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
        }

        AuditLog::record(
            event: 'admin_destination_force_deleted',
            description: "Admin menghapus permanen destinasi '{$snapshot['destination_name']}' dari Tempat Sampah.",
            user: Auth::user(),
            category: 'admin',
            status: 'warning',
            auditable: null,
            metadata: $snapshot,
            request: $request,
        );

        return redirect()->route('admin.destinations.trash')
            ->with('success', "Destinasi '{$snapshot['destination_name']}' berhasil dihapus permanen.");
    }

    public function emptyTrash(Request $request): RedirectResponse
    {
        $trashedCount = Destination::onlyTrashed()->count();
        if ($trashedCount === 0) {
            return redirect()->route('admin.destinations.trash')
                ->with('error', 'Tempat Sampah sudah kosong.');
        }

        $deletedSnapshots = [];
        $coverImagesToDelete = [];

        DB::transaction(function () use (&$deletedSnapshots, &$coverImagesToDelete) {
            $items = Destination::onlyTrashed()->with('images')->get();

            foreach ($items as $item) {
                $deletedSnapshots[] = [
                    'destination_id' => $item->id,
                    'destination_name' => $item->name,
                    'slug' => $item->slug,
                ];

                if ($item->cover_image) {
                    $coverImagesToDelete[] = $item->cover_image;
                }

                foreach ($item->images as $img) {
                    if (! Str::startsWith($img->path, ['http://', 'https://'])) {
                        $coverImagesToDelete[] = $img->path;
                    }
                }

                $item->forceDelete();
            }
        });

        foreach (array_unique($coverImagesToDelete) as $imagePath) {
            if (Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
        }

        $deletedCount = count($deletedSnapshots);

        AuditLog::record(
            event: 'admin_destinations_trash_emptied',
            description: "Admin mengosongkan Tempat Sampah ({$deletedCount} destinasi dihapus permanen).",
            user: Auth::user(),
            category: 'admin',
            status: 'warning',
            auditable: null,
            metadata: [
                'deleted_count' => $deletedCount,
                'destinations' => $deletedSnapshots,
            ],
            request: $request,
        );

        return redirect()->route('admin.destinations.trash')
            ->with('success', "Tempat Sampah dikosongkan ({$deletedCount} destinasi dihapus permanen).");
    }
}
