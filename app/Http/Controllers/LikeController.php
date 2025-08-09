<?php

namespace App\Http\Controllers;

use App\Models\Publication;

class LikeController extends Controller
{
    public function store(Publication $publication)
    {
        $publication->likes()->firstOrCreate([
            'user_id' => auth()->id(),
        ]);

        return response()->json([
            'count' => $publication->likes()->count(),
            'liked' => true
        ]);
    }

    public function destroy(Publication $publication)
    {
        $publication->likes()->where('user_id', auth()->id())->delete();

        return response()->json([
            'count' => $publication->likes()->count(),
            'liked' => false
        ]);
    }
}
