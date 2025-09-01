<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    // GET /api/users/{user}
    public function show(User $user)
    {
        $user->loadCount('publications');
        return response()->json($user->only(['id', 'name', 'bio']) + [
            'avatar_url' => $user->avatar_url,
            'publications_count' => $user->publications_count,
        ]);
    }

    // PATCH /api/users/me  (editar perfil propio)
    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'   => ['sometimes', 'string', 'max:80'],
            'bio'    => ['sometimes', 'nullable', 'string', 'max:500'],
            'avatar' => ['sometimes', 'nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar) Storage::disk('public')->delete($user->avatar);
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($data);

        return response()->json($user->only(['id', 'name', 'bio']) + [
            'avatar_url' => $user->avatar_url,
        ]);
    }
}
