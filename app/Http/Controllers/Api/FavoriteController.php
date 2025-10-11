<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Favorite;
use App\Models\Confession;

class FavoriteController extends Controller
{
    // list favorites for authenticated user
    public function index(Request $request)
    {
        $user = $request->user();
        return response()->json(Favorite::with('confession')->where('user_id', $user->id)->get());
    }

    // add favorite (only owner of confession can favorite their own confession)
    public function store(Request $request, $confessionId)
    {
        $user = $request->user();
        $confession = Confession::findOrFail($confessionId);

        if ($confession->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $favorite = Favorite::firstOrCreate([
            'user_id' => $user->id,
            'confession_id' => $confession->id,
        ]);

        return response()->json($favorite, 201);
    }

    // remove favorite
    public function destroy(Request $request, $confessionId)
    {
        $user = $request->user();
        $favorite = Favorite::where('user_id', $user->id)->where('confession_id', $confessionId)->firstOrFail();
        $favorite->delete();

        return response()->json(['message' => 'Favorite removed']);
    }
}
