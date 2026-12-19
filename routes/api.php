<?php

use App\Http\Controllers\Api\GenreController;
use App\Http\Controllers\Api\MovieController;
use App\Http\Middleware\LogAuthenticatedRequest;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserMovieListController;
use App\Http\Controllers\Api\UserMovieStatsController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::name('api.')->group(function () {
    Route::name('genres.')->group(function () {
        Route::get('genres', [GenreController::class, 'getGenreList'])->name('list');
    });

    Route::name('movies.')->group(function () {
        Route::get('movies', [MovieController::class, 'getMovieList'])->name('list');
        Route::get('movies/{tmdbId}', [MovieController::class, 'getMovie'])->name('get');
    });
    Route::name('AUTH.')->middleware(LogAuthenticatedRequest::class)->group(function () {
        Route::post('register', [AuthController::class, 'register'])->name('register');
        Route::post('login', [AuthController::class, 'login'])->name('login');
        Route::patch('change_pass', [AuthController::class, 'change_pass'])->middleware('auth:sanctum')->name('change-pass');
        Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum')->name('logout');
        Route::get('me', [AuthController::class, 'me'])->middleware('auth:sanctum')->name('me');
    });
    Route::name('my-movies.')->middleware('auth:sanctum')->group(function () {
            Route::get('my-movies', [UserMovieListController::class, 'index'])->name('index');
            Route::get('my-movies/stats', [UserMovieStatsController::class, 'show'])->name('stats');
            Route::post('my-movies', [UserMovieListController::class, 'store'])->name('store');
            Route::patch('my-movies/{id}', [UserMovieListController::class, 'update'])->name('update');
            Route::delete('my-movies/{id}', [UserMovieListController::class, 'destroy'])->name('destroy');
            Route::post('my-movies/{id}/rewatch', [UserMovieListController::class, 'rewatch'])->name('rewatch');
        });
});
