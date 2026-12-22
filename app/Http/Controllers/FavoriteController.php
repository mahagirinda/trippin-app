<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Favorite;
use App\Models\FavoriteFolder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $rawSearch = $request->query('q');
        $search = is_string($rawSearch) ? mb_substr(trim($rawSearch), 0, 120) : '';

        $rawFolder = $request->query('folder');
        $requestedFolder = is_string($rawFolder) ? mb_substr(trim($rawFolder), 0, 32) : 'all';
        if ($requestedFolder === '') {
            $requestedFolder = 'all';
        }

        $folders = $user->favoriteFolders()
            ->withCount([
                'favorites' => function (Builder $query): void {
                    $query->whereHas('destination');
                },
            ])
            ->orderBy('name')
            ->get();

        $allFavoritesCount = $user->favorites()
            ->whereHas('destination')
            ->count();

        $uncategorizedCount = $user->favorites()
            ->whereHas('destination')
            ->whereNull('favorite_folder_id')
            ->count();

        $activeFolder = 'all';
        $activeFolderModel = null;

        if ($requestedFolder === 'uncategorized') {
            $activeFolder = 'uncategorized';
        } elseif (ctype_digit($requestedFolder)) {
            $activeFolderModel = $folders->firstWhere('id', (int) $requestedFolder);
            if ($activeFolderModel) {
                $activeFolder = (string) $activeFolderModel->id;
            }
        }

        $favorites = $user->favorites()
            ->with(['destination.images', 'folder'])
            ->whereHas('destination')
            ->when($activeFolder === 'uncategorized', function (Builder $query): void {
                $query->whereNull('favorite_folder_id');
            })
            ->when($activeFolderModel !== null, function (Builder $query) use ($activeFolderModel): void {
                $query->where('favorite_folder_id', $activeFolderModel->id);
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->whereHas('destination', function (Builder $destination) use ($search): void {
                    $term = '%'.$search.'%';
                    $destination->where('name', 'like', $term)
                        ->orWhere('location_name', 'like', $term)
                        ->orWhere('category', 'like', $term);
                });
            })
            ->latest()
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $basemaps = config('tripin.basemaps', []);
        $defaultBasemap = (string) config('tripin.default_basemap', 'osm');
        $folderColors = FavoriteFolder::COLORS;

        return view('favorites.index', compact(
            'favorites',
            'folders',
            'activeFolder',
            'activeFolderModel',
            'allFavoritesCount',
            'uncategorizedCount',
            'folderColors',
            'search',
            'basemaps',
            'defaultBasemap'
        ));
    }

    public function toggle(Request $request, Destination $destination): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        $favorite = Favorite::where('user_id', $user->id)
            ->where('destination_id', $destination->id)
            ->first();

        if ($favorite) {
            $folderId = $favorite->favorite_folder_id;
            $favorite->delete();
            $favorited = false;
            $message = 'Destinasi dihapus dari favorit.';
        } else {
            $validated = $request->validate([
                'favorite_folder_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('favorite_folders', 'id')->where(fn ($query) => $query->where('user_id', $user->id)),
                ],
            ]);

            $folderId = $validated['favorite_folder_id'] ?? null;

            $createdFavorite = Favorite::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'destination_id' => $destination->id,
                ],
                [
                    'favorite_folder_id' => $folderId,
                ]
            );
            $folderId = $createdFavorite->favorite_folder_id;
            $favorited = true;
            $message = 'Destinasi ditambahkan ke favorit!';
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'favorited' => $favorited,
                'favorite_folder_id' => $folderId,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function storeFolder(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('favorite_folders', 'name')->where(fn ($query) => $query->where('user_id', $user->id)),
            ],
            'color' => ['nullable', 'string', Rule::in(array_keys(FavoriteFolder::COLORS))],
            'description' => ['nullable', 'string', 'max:200'],
        ], [
            'name.required' => 'Nama folder wishlist wajib diisi.',
            'name.max' => 'Nama folder maksimal 80 karakter.',
            'name.unique' => 'Anda sudah memiliki folder wishlist dengan nama tersebut.',
            'description.max' => 'Deskripsi folder maksimal 200 karakter.',
            'color.in' => 'Warna aksen folder tidak valid.',
        ]);

        $folder = $user->favoriteFolders()->create([
            'name' => trim($validated['name']),
            'color' => $validated['color'] ?? 'emerald',
            'description' => isset($validated['description']) ? trim($validated['description']) ?: null : null,
        ]);

        $message = "Folder \"{$folder->name}\" berhasil dibuat!";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'folder' => [
                    'id' => $folder->id,
                    'name' => $folder->name,
                    'color' => $folder->color,
                    'description' => $folder->description,
                    'badge_classes' => $folder->badgeClasses(),
                    'dot_class' => $folder->dotClass(),
                    'favorites_count' => 0,
                ],
            ], 201);
        }

        return redirect()
            ->route('favorites.index', ['folder' => $folder->id])
            ->with('success', $message);
    }

    public function updateFolder(Request $request, FavoriteFolder $folder): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($folder->user_id === $user->id, 403);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('favorite_folders', 'name')
                    ->where(fn ($query) => $query->where('user_id', $user->id))
                    ->ignore($folder->id),
            ],
            'color' => ['nullable', 'string', Rule::in(array_keys(FavoriteFolder::COLORS))],
            'description' => ['nullable', 'string', 'max:200'],
        ], [
            'name.required' => 'Nama folder wishlist wajib diisi.',
            'name.max' => 'Nama folder maksimal 80 karakter.',
            'name.unique' => 'Anda sudah memiliki folder wishlist dengan nama tersebut.',
            'description.max' => 'Deskripsi folder maksimal 200 karakter.',
            'color.in' => 'Warna aksen folder tidak valid.',
        ]);

        $folder->update([
            'name' => trim($validated['name']),
            'color' => $validated['color'] ?? $folder->color,
            'description' => isset($validated['description']) ? trim($validated['description']) ?: null : null,
        ]);

        $message = "Folder \"{$folder->name}\" berhasil diperbarui!";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'folder' => [
                    'id' => $folder->id,
                    'name' => $folder->name,
                    'color' => $folder->color,
                    'description' => $folder->description,
                    'badge_classes' => $folder->badgeClasses(),
                    'dot_class' => $folder->dotClass(),
                ],
            ]);
        }

        return redirect()
            ->route('favorites.index', ['folder' => $folder->id])
            ->with('success', $message);
    }

    public function destroyFolder(Request $request, FavoriteFolder $folder): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($folder->user_id === $user->id, 403);

        $name = $folder->name;
        $folder->delete();

        $message = "Folder \"{$name}\" dihapus. Destinasi di dalamnya tetap tersimpan di Semua Favorit.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
            ]);
        }

        return redirect()
            ->route('favorites.index')
            ->with('success', $message);
    }

    public function moveToFolder(Request $request, Favorite $favorite): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($favorite->user_id === $user->id, 403);

        $validated = $request->validate([
            'favorite_folder_id' => [
                'nullable',
                'integer',
                Rule::exists('favorite_folders', 'id')->where(fn ($query) => $query->where('user_id', $user->id)),
            ],
        ], [
            'favorite_folder_id.exists' => 'Folder wishlist tujuan tidak ditemukan.',
        ]);

        $previousFolderId = $favorite->favorite_folder_id;
        $newFolderId = $validated['favorite_folder_id'] ?? null;

        $favorite->update([
            'favorite_folder_id' => $newFolderId,
        ]);

        $newFolder = $newFolderId ? FavoriteFolder::find($newFolderId) : null;
        $message = $newFolder
            ? "Destinasi dipindahkan ke folder \"{$newFolder->name}\"."
            : 'Destinasi dipindahkan ke Tanpa Folder.';

        $uncategorizedCount = $user->favorites()
            ->whereHas('destination')
            ->whereNull('favorite_folder_id')
            ->count();

        $folderCounts = $user->favoriteFolders()
            ->withCount([
                'favorites' => function (Builder $query): void {
                    $query->whereHas('destination');
                },
            ])
            ->get()
            ->mapWithKeys(fn (FavoriteFolder $folder): array => [(string) $folder->id => $folder->favorites_count])
            ->all();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'favorite_id' => $favorite->id,
                'previous_folder_id' => $previousFolderId,
                'folder_id' => $newFolderId,
                'folder' => $newFolder ? [
                    'id' => $newFolder->id,
                    'name' => $newFolder->name,
                    'color' => $newFolder->color,
                    'badge_classes' => $newFolder->badgeClasses(),
                    'dot_class' => $newFolder->dotClass(),
                ] : null,
                'uncategorized_count' => $uncategorizedCount,
                'folder_counts' => $folderCounts,
            ]);
        }

        return back()->with('success', $message);
    }
}
