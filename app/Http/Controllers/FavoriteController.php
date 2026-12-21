<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Favorite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:120']]);
        $search = $validated['q'] ?? '';
        $favorites = $request->user()->favorites()
            ->with('destination')
            ->whereHas('destination')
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

        return view('favorites.index', compact('favorites', 'search', 'basemaps', 'defaultBasemap'));
    }

    public function toggle(Request $request, Destination $destination): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        $favorite = Favorite::where('user_id', $user->id)
            ->where('destination_id', $destination->id)
            ->first();

        if ($favorite) {
            $favorite->delete();
            $favorited = false;
            $message = 'Destinasi dihapus dari favorit.';
        } else {
            Favorite::create([
                'user_id' => $user->id,
                'destination_id' => $destination->id,
            ]);
            $favorited = true;
            $message = 'Destinasi ditambahkan ke favorit!';
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'favorited' => $favorited,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
