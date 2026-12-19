<?php

namespace App\Services\Analytics;

use App\Models\UserMovieList;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class UserMovieStatsService
{
    public function totalWatchMinutes(int $userId): int
    {
        $minutes = UserMovieList::query()
            ->completed()
            ->join('movies', 'movies.id', '=', 'user_movie_lists.movie_id')
            ->where('user_movie_lists.user_id', $userId)
            ->selectRaw('SUM(COALESCE(movies.runtime_minutes, 0) * (user_movie_lists.rewatch_count + 1)) as total_minutes')
            ->value('total_minutes');

        return (int) $minutes;
    }

    public function averageRating(int $userId): ?float
    {
        $average = UserMovieList::query()
            ->where('user_id', $userId)
            ->whereNotNull('rating')
            ->avg('rating');

        return $average !== null ? round((float) $average, 2) : null;
    }

    public function ratingHistogram(int $userId): array
    {
        $counts = UserMovieList::query()
            ->where('user_id', $userId)
            ->whereNotNull('rating')
            ->select('rating')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $histogram = [];
        for ($rating = 1; $rating <= 10; $rating++) {
            $histogram[] = [
                'rating' => $rating,
                'count' => (int) ($counts[$rating] ?? 0),
            ];
        }

        return $histogram;
    }

    /**
     * Favorite genres, based on completed movies only, ranked by how many
     * of them the user watched or by the average rating given to them.
     */
    public function topGenres(int $userId, int $limit, string $sortBy = 'count'): Collection
    {
        $moviesCountExpr = 'COUNT(DISTINCT movies.id)';
        $averageRatingExpr = 'AVG(user_movie_lists.rating)';
        $orderExpr = $sortBy === 'rating' ? $averageRatingExpr : $moviesCountExpr;

        return DB::table('user_movie_lists')
            ->join('movies', 'movies.id', '=', 'user_movie_lists.movie_id')
            ->join('genre_movie', 'genre_movie.movie_id', '=', 'movies.id')
            ->join('genres', 'genres.id', '=', 'genre_movie.genre_id')
            ->where('user_movie_lists.user_id', $userId)
            ->where('user_movie_lists.status', UserMovieList::STATUS_COMPLETED)
            ->groupBy('genres.id', 'genres.name')
            // Postgres sorts NULL first on DESC by default, unlike MySQL/SQLite; push it last everywhere.
            // (Ordering by the full aggregate expression, not its alias: Postgres only allows a bare
            // alias reference in ORDER BY, not one used inside a larger expression like "... IS NULL".)
            ->orderByRaw("{$orderExpr} IS NULL")
            ->orderByRaw("{$orderExpr} DESC")
            ->limit($limit)
            ->select('genres.id', 'genres.name')
            ->selectRaw("{$moviesCountExpr} as movies_count")
            ->selectRaw("{$averageRatingExpr} as average_rating")
            ->get()
            ->map(fn ($row) => [
                'id' => (int) $row->id,
                'name' => $row->name,
                'moviesCount' => (int) $row->movies_count,
                'averageRating' => $row->average_rating !== null ? round((float) $row->average_rating, 2) : null,
            ]);
    }
}
