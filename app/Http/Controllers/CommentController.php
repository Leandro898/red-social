<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Publication;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    // GET /api/publications/{publication}/comments
    public function index(Publication $publication)
    {
        $comments = $publication->comments()
            ->with('user:id,name')
            ->paginate(10);

        return response()->json($comments);
    }

    // POST /api/publications/{publication}/comments
    public function store(Request $request, Publication $publication)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $comment = Comment::create([
            'publication_id' => $publication->id,
            'user_id'        => $request->user()->id,
            'body'           => $data['body'],
        ])->load('user:id,name');

        return response()->json($comment, 201);
    }

    // PATCH /api/comments/{comment}
    public function update(Request $request, Comment $comment)
    {
        // Sólo el autor del comentario puede editar
        if ($request->user()->id !== $comment->user_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $comment->update(['body' => $data['body']]);
        $comment->load('user:id,name');

        return response()->json($comment);
    }

    // DELETE /api/comments/{comment}
    public function destroy(Request $request, Comment $comment)
    {
        // Puede borrar: autor del comentario o autor de la publicación
        $userId = $request->user()->id;
        $comment->loadMissing('publication:id,user_id');

        if ($userId !== $comment->user_id && $userId !== $comment->publication->user_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $comment->delete();

        return response()->json(['deleted' => true]);
    }
}
