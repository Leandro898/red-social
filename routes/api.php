<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\LikeController;
use Illuminate\Http\Request;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\UserController;

Route::apiResource('publications', PublicationController::class);

Route::get('ping', fn() => 'pong');

/** Rutas para manejar Likes  */
Route::post('publications/{publication}/like', [LikeController::class, 'store'])->middleware('auth:sanctum');
Route::delete('publications/{publication}/like', [LikeController::class, 'destroy'])->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->get('/me', function (Request $request) {
    return $request->user();
});


Route::get('debug/cookies', function (Request $r) {
    // Qué cookies llegan a la API
    return response()->json([
        'cookies' => $r->cookies->all(),
        'session_id' => $r->cookie(config('session.cookie')),
    ]);
});

Route::middleware('auth:sanctum')->get('debug/me', function (Request $r) {
    return $r->user();
});


// Rutas para manejar Comentarios
Route::get('publications/{publication}/comments', [CommentController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('publications/{publication}/comments', [CommentController::class, 'store']);
    Route::delete('comments/{comment}', [CommentController::class, 'destroy']);
    Route::patch('comments/{comment}', [CommentController::class, 'update']);});

// Perfil público
Route::get('users/{user}', [UserController::class, 'show']);

// Publicaciones del usuario
Route::get('users/{user}/publications', [PublicationController::class, 'userPublications']);

// Editar perfil propio
Route::middleware('auth:sanctum')->patch('users/me', [UserController::class, 'update']);