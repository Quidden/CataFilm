<?php

namespace App\Services\Tmdb;
use RuntimeException;

class TmdbMovieMapper
{
    public function mapMovie(array $data): array
    {
        if (!isset($data['id'], $data['title'])) {
            throw new RuntimeException('Invalid movie data from TMDb.');
        }
        return [
            'tmdb_id' => (int) $data['id'],
            'title' => $data['title'],
            'original_title' => $data['original_title'] ?? null,
            'tagline' => $data['tagline'] ?? null,
            'overview' => $data['overview'] ?? null,
            'release_date' => $data['release_date'] ?? null,
            'runtime_minutes' => $data['runtime'] ?? null,
            'poster_path' => $data['poster_path'] ?? null,
            'backdrop_path' => $data['backdrop_path'] ?? null,
            'tmdb_vote_average' => isset($data['vote_average'])
                ? (float) $data['vote_average']
                : null,
            'genres' => array_map(
                fn (array $genre) => [
                    'tmdb_genre_id' => (int) $genre['id'],
                    'name' => $genre['name'],
                ],
                $data['genres'] ?? []
            ),
            'budget' => isset($data['budget'])
                ? (int) $data['budget']
                : null,
            'revenue' => isset($data['revenue'])
                ? (int) $data['revenue']
                : null,
            'status' => $data['status'] ?? null,
            'original_language' => $data['original_language'] ?? null,
            'production_countries' => array_map(
                fn (array $country) => $country['name'],
                $data['production_countries'] ?? []
            ),
        ];
    }

    public function mapMovies(array $data): array
    {
        return array_map(
            fn (array $movie) => $this->mapMovie($movie),
            $data['results'] ?? []
        );
    }

    public function mapGenres(array $data): array
    {
        return array_map(function (array $genre) {
            if (!isset($genre['id'], $genre['name'])) {
                throw new RuntimeException('Invalid genre data from TMDb.');
            }
            return [
                'tmdb_id' => (int) $genre['id'],
                'name' => $genre['name'],
            ];
        }, $data['genres'] ?? []);
    }
}
