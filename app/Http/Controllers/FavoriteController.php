<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Favorite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    public function index(): View
    {
        $favorites = Auth::user()
            ->favorites()
            ->with(['destination.reviews'])
            ->latest()
            ->paginate(12);

        $userFavoriteIds = Auth::user()->favorites()->pluck('destination_id')->toArray();

        return view('favorites.index', compact('favorites', 'userFavoriteIds'));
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
