<?php
namespace App\Services\Tmdb;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TmdbClient
{
    private string $baseUrl;
    private string $token;
    private TmdbMovieMapper $mapper;

    public function __construct(TmdbMovieMapper $mapper)
    {
        $this->baseUrl = (string) config('services.tmdb.base_url', '');
        $this->token = (string) config('services.tmdb.token', '');
        $this->mapper = $mapper;
    }

    private function get(string $endpoint, array $params = []): array
    {
        if (empty($this->token)) {
            throw new RuntimeException('TMDb API token is not configured.');
        }

        $response = Http::withToken($this->token)
            ->acceptJson()
            ->timeout(15)
            ->get(
                rtrim($this->baseUrl, '/') . '/' . ltrim($endpoint, '/'),
                $params
            );
        $response->throw();
        $data = $response->json();
        if (!is_array($data)) {
            throw new RuntimeException('Invalid response from TMDb API.');
        }
        return $data;
    }

    public function search(string $query, array $params = []): array
    {
        $data = $this->get('search/movie', [
                'query' => $query
            ] + $params);
        return [
            'page' => $data['page'] ?? 1,
            'results' => $this->mapper->mapMovies($data),
            'total_pages' => $data['total_pages'] ?? 0,
            'total_results' => $data['total_results'] ?? 0,
        ];
    }

    public function getMovieDetails(int $movieId): array
    {
        $data = $this->get("movie/{$movieId}");
        return $this->mapper->mapMovie($data);
    }

    public function getGenres(): array
    {
        $data = $this->get('genre/movie/list');
        return $this->mapper->mapGenres($data);
    }

    public function getPopularMovies(array $params = []): array
    {
        $data = $this->get('movie/popular', $params);
        return [
            'page' => $data['page'] ?? 1,
            'results' => $this->mapper->mapMovies($data),
            'total_pages' => $data['total_pages'] ?? 0,
            'total_results' => $data['total_results'] ?? 0,
        ];
    }

    public function discoverMovies(array $params = []): array
    {
        $data = $this->get('discover/movie', $params);
        return [
            'page' => $data['page'] ?? 1,
            'results' => $this->mapper->mapMovies($data),
            'total_pages' => $data['total_pages'] ?? 0,
            'total_results' => $data['total_results'] ?? 0,
        ];
    }
}
