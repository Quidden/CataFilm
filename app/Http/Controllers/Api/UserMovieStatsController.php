<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UserMovieStatsRequest;
use App\Http\Resources\Api\UserMovieStatsResource;
use App\Services\Analytics\UserMovieStatsService;

class UserMovieStatsController extends Controller
{
    protected const TOP_GENRES_LIMIT = 5;

    public function __construct(private UserMovieStatsService $stats)
    {
    }

    /**
     * @OA\Get(
     *     path="/api/my-movies/stats",
     *     tags={"UserMovies"},
     *     summary="Aggregated watching statistics for the authenticated user",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="genreSortBy",
     *         in="query",
     *         required=false,
     *         description="Sort top genres by movie count or average rating",
     *         @OA\Schema(type="string", enum={"count", "rating"}, default="count")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="stats",
     *                 type="object",
     *                 @OA\Property(property="totalWatchMinutes", type="integer", example=1240),
     *                 @OA\Property(property="averageRating", type="number", format="float", example=7.8, nullable=true),
     *                 @OA\Property(
     *                     property="ratingHistogram",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="rating", type="integer", example=8),
     *                         @OA\Property(property="count", type="integer", example=3)
     *                     )
     *                 ),
     *                 @OA\Property(property="topGenres", type="array", @OA\Items(type="object"))
     *             )
     *         )
     *     )
     * )
     */
    public function show(UserMovieStatsRequest $request)
    {
        $userId = $request->user()->id;
        $sortBy = $request->validated('genreSortBy', 'count');

        return new UserMovieStatsResource([
            'totalWatchMinutes' => $this->stats->totalWatchMinutes($userId),
            'averageRating' => $this->stats->averageRating($userId),
            'ratingHistogram' => $this->stats->ratingHistogram($userId),
            'topGenres' => $this->stats->topGenres($userId, static::TOP_GENRES_LIMIT, $sortBy),
        ]);
    }
}
