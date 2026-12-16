<?php

namespace App\Http\Controllers;

use App\Services\Tmdb\TmdbClient;
use Illuminate\View\View;

class MovieController extends Controller
{
    public function index(TmdbClient $tmdb): View
    {
        $response = $tmdb->getPopularMovies([
            'language' => 'en-US',
            'page' => 1,
        ]);
        $movies = $response['results'];
        return view('movies', compact('movies'));
    }

    public function show(int $movieId, TmdbClient $tmdb): View
    {
        $movie = $tmdb->getMovieDetails($movieId);
        return view('movie-details', compact('movie'));
    }
}
