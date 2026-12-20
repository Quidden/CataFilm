<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreUserMovieRequest;
use App\Http\Requests\Api\UpdateUserMovieRequest;
use App\Http\Resources\Api\UserMovieListResource;
use App\Models\UserMovieList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserMovieListController extends Controller
{
    public function index(Request $request)
    {
        $movies = UserMovieList::with('movie.genres')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();
        return UserMovieListResource::collection($movies);
    }

    public function store(StoreUserMovieRequest $request)
    {
        $movie = DB::transaction(function () use ($request) {
            return UserMovieList::create([
                ...$request->validated(),
                'user_id' => $request->user()->id,
            ]);
        });
        return (new UserMovieListResource($movie->load('movie.genres')))
            ->additional(['catafilm_rating' => $this->movieAverageRating($movie->movie_id)]);
    }

    public function update(UpdateUserMovieRequest $request, int $id)
    {
        $movie = DB::transaction(function () use ($request, $id) {
            $entry = UserMovieList::where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->findOrFail($id);
            $entry->update($request->validated());
            return $entry;
        });
        return (new UserMovieListResource($movie->load('movie.genres')))
            ->additional(['catafilm_rating' => $this->movieAverageRating($movie->movie_id)]);
    }

    public function destroy(Request $request, int $id)
    {
        $movieId = DB::transaction(function () use ($request, $id) {
            $entry = UserMovieList::where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->findOrFail($id);
            $movieId = $entry->movie_id;
            $entry->delete();
            return $movieId;
        });
        return response()->json([
            'message' => 'Movie removed from your list.',
            'catafilm_rating' => $this->movieAverageRating($movieId),
        ]);
    }

    public function rewatch(Request $request, int $id)
    {
        $movie = DB::transaction(function () use ($request, $id) {
            $entry = UserMovieList::where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->findOrFail($id);
            $entry->increment('rewatch_count');
            $entry->update([
                'status' => UserMovieList::STATUS_COMPLETED,
                'watched_at' => now()->toDateString(),
            ]);
            return $entry->fresh();
        });
        return (new UserMovieListResource($movie->load('movie.genres')))
            ->additional(['catafilm_rating' => $this->movieAverageRating($movie->movie_id)]);
    }

    private function movieAverageRating(int $movieId): ?float
    {
        $avg = UserMovieList::where('movie_id', $movieId)
            ->whereNotNull('rating')
            ->avg('rating');

        return $avg !== null ? round((float) $avg, 1) : null;
    }
}
