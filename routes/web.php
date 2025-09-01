<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Models\User;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});


Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/publications', function () {
    return Inertia::render('Publications');
})->middleware(['auth', 'verified'])->name('publications');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


Route::get('/whoami', function () {
    return [
        'auth' => auth()->check(),
        'user' => auth()->user(),
        'session_id' => session()->getId(),
        'all_session' => session()->all(), // si querés mirar contenido
    ];
});

/**
 * Mostrar perfil de usuario
 */
Route::get('/users/{user}', function (User $user) {
    return Inertia::render('Profile/Show', ['userId' => $user->id]);
})->name('profile.show');
































require __DIR__.'/auth.php';
