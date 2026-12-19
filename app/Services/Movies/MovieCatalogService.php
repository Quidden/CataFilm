<?php

namespace App\Services\Movies;

use App\Models\Movie;
use App\Services\Tmdb\TmdbClient;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;

class MovieCatalogService
{
    private const CACHE_TTL_HOURS = 24;

    public function __construct(private TmdbClient $tmdb)
    {
    }

    public function findOrFetch(int $tmdbId): Movie
    {
        $movie = Movie::where('tmdb_id', $tmdbId)->first();

        if ($movie !== null && !$movie->isRefreshNeeded()) {
            return $movie->loadMissing('genres');
        }

        $data = $this->fetchFromTmdb($tmdbId);

        $movie = Movie::updateOrCreate(
            ['tmdb_id' => $tmdbId],
            Arr::except($data, ['genres']) + [
                'cached_until' => now()->addHours(self::CACHE_TTL_HOURS),
            ]
        );
        $movie->attachGenres($data['genres']);

        return $movie->load('genres');
    }

    private function fetchFromTmdb(int $tmdbId): array
    {
        try {
            return $this->tmdb->getMovieDetails($tmdbId);
        } catch (RequestException $e) {
            if ($e->response->status() === 404) {
                throw (new ModelNotFoundException())->setModel(Movie::class, [$tmdbId]);
            }

            throw $e;
        }
    }
}
