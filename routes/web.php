<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MovieController;

Route::get('/', function () {
    return view('index');
});

Route::get('/profile', function () {
    return view('profile');
});

Route::get('/login', function () {
    return view('login');
});

Route::get('/register', function () {
    return view('register');
});

Route::get('/movies', [MovieController::class, 'index'])->name('movies.index');

Route::get('/movies/{movieId}', [MovieController::class, 'show'])->whereNumber('movieId')
    ->name('movies.show');

Route::get('/members', function () {
    return view('members');
});
