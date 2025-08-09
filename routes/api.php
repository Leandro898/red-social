<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\LikeController;

Route::apiResource('publications', PublicationController::class);

Route::get('ping', fn() => 'pong');

/** Rutas para manejar Likes  */
Route::post('publications/{publication}/like', [LikeController::class, 'store'])->middleware('auth');
Route::delete('publications/{publication}/like', [LikeController::class, 'destroy'])->middleware('auth');