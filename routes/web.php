<?php

use App\Http\Controllers\WebAuthController;
use App\Http\Controllers\MovieController;
use App\Http\Controllers\MovieInteractionController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('index');
})->name('home');

Route::get('/profile', function () {
    return redirect()->route('profile', auth()->user()->username);
})->middleware('auth');

Route::patch('/profile/bio', [ProfileController::class, 'updateBio'])
    ->middleware('auth')
    ->name('profile.bio.update');

Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])
    ->middleware('auth')
    ->name('profile.avatar.update');

Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])
    ->middleware('auth')
    ->name('profile.password.update');

Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [WebAuthController::class, 'login']);

Route::get('/register', [WebAuthController::class, 'showRegister'])->name('register');
Route::post('/register', [WebAuthController::class, 'register']);

Route::post('/logout', [WebAuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/movies', [MovieController::class, 'index'])->name('movies.index');

Route::get('/movies/{movieId}', [MovieController::class, 'show'])->whereNumber('movieId')
    ->name('movies.show');

Route::middleware('auth')->group(function () {
    Route::post('/movies/{movieId}/status', [MovieInteractionController::class, 'updateStatus'])
        ->whereNumber('movieId')
        ->name('movies.status.update');
    Route::post('/movies/{movieId}/rewatch', [MovieInteractionController::class, 'updateRewatch'])
        ->whereNumber('movieId')
        ->name('movies.rewatch.update');
    Route::post('/movies/{movieId}/rate', [MovieInteractionController::class, 'updateRating'])
        ->whereNumber('movieId')
        ->name('movies.rate.update');
    Route::post('/movies/{movieId}/review', [MovieInteractionController::class, 'storeReview'])
        ->whereNumber('movieId')
        ->name('movies.review.store');
    Route::patch('/reviews/{review}', [MovieInteractionController::class, 'updateReview'])
        ->whereNumber('review')
        ->name('reviews.update');
    Route::delete('/reviews/{review}', [MovieInteractionController::class, 'destroyReview'])
        ->whereNumber('review')
        ->name('reviews.destroy');
    Route::post('/movies/{movieId}/collections', [MovieInteractionController::class, 'createCollection'])
        ->whereNumber('movieId')
        ->name('movies.collections.create');
    Route::post('/movies/{movieId}/collections/{collection}/toggle', [MovieInteractionController::class, 'toggleCollection'])
        ->whereNumber('movieId')
        ->whereNumber('collection')
        ->name('movies.collections.toggle');
});

Route::get('/members', function () {
    return view('members');
});

Route::get('/{username}', [ProfileController::class, 'show'])->name('profile');
