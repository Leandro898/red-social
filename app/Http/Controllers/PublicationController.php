<?php

// app/Http/Controllers/PublicationController.php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Publication;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\User;

class PublicationController extends Controller
{
    public function index()
    {
        $userId = auth()->id();

        $pubs = \App\Models\Publication::with('user')
            ->withCount('likes')
            ->withCount(['likes as liked_by_me' => fn($q) => $q->where('user_id', $userId)])
            ->latest()
            ->cursorPaginate(5); // 👈 scroll infinito

        $pubs->getCollection()->transform(function ($p) {
            $p->image_url = $p->image ? \Storage::url($p->image) : null;
            $p->liked = (bool) ($p->liked_by_me ?? 0);
            return $p;
        });

        return response()->json($pubs);
    }


    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
        ]);

        $path = null;
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('publications', 'public');
        }

        $pub = Publication::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'image' => $path,
            'user_id' => Auth::id() ?? 1, // MVP
        ]);

        $pub->load('user');
        $pub->image_url = $path ? Storage::url($path) : null;

        return response()->json($pub, 201);
    }

    public function show(Publication $publication)
    {
        $publication->load('user');
        $publication->image_url = $publication->image ? Storage::url($publication->image) : null;
        return response()->json($publication);
    }

    public function update(Request $request, Publication $publication)
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('image')) {
            if ($publication->image) Storage::disk('public')->delete($publication->image);
            $data['image'] = $request->file('image')->store('publications', 'public');
        }

        $publication->update($data);
        $publication->image_url = $publication->image ? Storage::url($publication->image) : null;

        return response()->json($publication);
    }

    public function destroy(Publication $publication)
    {
        if ($publication->image) Storage::disk('public')->delete($publication->image);
        $publication->delete();
        return response()->json(['message' => 'Publication deleted']);
    }

    // Endpoint para obtener las publicaciones de un usuario específico
    public function userPublications(Request $request, User $user)
    {
        $authId = $request->user()?->id;

        $data = \App\Models\Publication::query()
            ->with('user:id,name')
            ->withCount('likes')
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(10);

        $data->getCollection()->transform(function ($pub) use ($authId) {
            $pub->liked = $authId ? $pub->likes()->where('user_id', $authId)->exists() : false;
            $pub->image_url = $pub->image ? url('storage/' . $pub->image) : null;
            return $pub;
        });

        return response()->json($data);
    }
}
