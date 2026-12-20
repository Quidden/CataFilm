<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\CustomCollection;
use App\Models\Movie;
use App\Models\Review;
use App\Models\UserMovieList;
use App\Services\Movies\MovieCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MovieInteractionController extends Controller
{
    public function updateStatus(Request $request, int $movieId, MovieCatalogService $catalog): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', 'string', Rule::in(UserMovieList::STATUSES)],
        ]);

        $movie = $this->resolveMovie($movieId, $catalog);
        $userId = $request->user()->id;
        $ratingAffected = false;

        $entry = DB::transaction(function () use ($userId, $movie, $data, &$ratingAffected) {
            $existing = UserMovieList::where('user_id', $userId)
                ->where('movie_id', $movie->id)
                ->lockForUpdate()
                ->first();

            if ($data['status'] === null) {
                if ($existing !== null) {
                    $ratingAffected = $existing->rating !== null;
                    $existing->delete();
                }

                return null;
            }

            $attributes = ['status' => $data['status']];

            if ($data['status'] === UserMovieList::STATUS_COMPLETED && ($existing === null || $existing->watched_at === null)) {
                $attributes['watched_at'] = now()->toDateString();
            }

            if ($existing !== null) {
                $existing->update($attributes);

                return $existing;
            }

            return UserMovieList::create([
                'user_id' => $userId,
                'movie_id' => $movie->id,
                'status' => $data['status'],
                'watched_at' => $attributes['watched_at'] ?? null,
                'rewatch_count' => 0,
            ]);
        });

        return $this->stateResponse($movie, $entry, $ratingAffected);
    }

    public function updateRewatch(Request $request, int $movieId, MovieCatalogService $catalog): JsonResponse
    {
        $data = $request->validate([
            'delta' => ['required', 'integer', Rule::in([-1, 1])],
        ]);

        $movie = $this->resolveMovie($movieId, $catalog);
        $userId = $request->user()->id;

        $entry = DB::transaction(function () use ($userId, $movie, $data) {
            $existing = UserMovieList::where('user_id', $userId)
                ->where('movie_id', $movie->id)
                ->lockForUpdate()
                ->first();

            if ($existing === null) {
                return UserMovieList::create([
                    'user_id' => $userId,
                    'movie_id' => $movie->id,
                    'status' => UserMovieList::STATUS_COMPLETED,
                    'rewatch_count' => max(0, (int) $data['delta']),
                    'watched_at' => now()->toDateString(),
                ]);
            }

            $existing->update([
                'status' => UserMovieList::STATUS_COMPLETED,
                'rewatch_count' => max(0, $existing->rewatch_count + (int) $data['delta']),
                'watched_at' => $existing->watched_at ?? now()->toDateString(),
            ]);

            return $existing;
        });

        return $this->stateResponse($movie, $entry, false);
    }

    public function updateRating(Request $request, int $movieId, MovieCatalogService $catalog): JsonResponse
    {
        $data = $request->validate([
            'rating' => ['nullable', 'integer', 'between:1,10'],
        ]);

        $movie = $this->resolveMovie($movieId, $catalog);
        $userId = $request->user()->id;

        $entry = DB::transaction(function () use ($userId, $movie, $data) {
            $existing = UserMovieList::where('user_id', $userId)
                ->where('movie_id', $movie->id)
                ->lockForUpdate()
                ->first();

            if ($existing === null) {
                if ($data['rating'] === null) {
                    return null;
                }

                return UserMovieList::create([
                    'user_id' => $userId,
                    'movie_id' => $movie->id,
                    'status' => UserMovieList::STATUS_COMPLETED,
                    'rating' => $data['rating'],
                    'rewatch_count' => 0,
                    'watched_at' => now()->toDateString(),
                ]);
            }

            $existing->update([
                'rating' => $data['rating'],
            ]);

            return $existing;
        });

        return $this->stateResponse($movie, $entry, true);
    }

    public function storeReview(StoreReviewRequest $request, int $movieId, MovieCatalogService $catalog): RedirectResponse
    {
        $data = $request->validated();
        $movie = $this->resolveMovie($movieId, $catalog);

        $existing = Review::where('user_id', $request->user()->id)
            ->where('movie_id', $movie->id)
            ->first();

        if ($existing !== null) {
            $this->authorize('update', $existing);
            $existing->update([
                'content' => trim($data['content']),
                'contains_spoilers' => $request->boolean('contains_spoilers'),
            ]);
        } else {
            $this->authorize('create', Review::class);
            Review::create([
                'user_id' => $request->user()->id,
                'movie_id' => $movie->id,
                'content' => trim($data['content']),
                'contains_spoilers' => $request->boolean('contains_spoilers'),
            ]);
        }

        return redirect()
            ->to(route('movies.show', $movie->tmdb_id) . '#reviews-section')
            ->with('review_status', 'Review saved.');
    }

    public function updateReview(StoreReviewRequest $request, Review $review): RedirectResponse
    {
        $this->authorize('update', $review);

        $data = $request->validated();
        $review->update([
            'content' => trim($data['content']),
            'contains_spoilers' => $request->boolean('contains_spoilers'),
        ]);

        return redirect()
            ->to(route('movies.show', $review->movie->tmdb_id) . '#reviews-section')
            ->with('review_status', 'Review updated.');
    }

    public function destroyReview(Review $review): RedirectResponse
    {
        $this->authorize('delete', $review);

        $tmdbId = $review->movie->tmdb_id;
        $review->delete();

        return redirect()
            ->to(route('movies.show', $tmdbId) . '#reviews-section')
            ->with('review_status', 'Review deleted.');
    }

    public function createCollection(Request $request, int $movieId, MovieCatalogService $catalog): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $movie = $this->resolveMovie($movieId, $catalog);
        $user = $request->user();

        $collection = DB::transaction(function () use ($user, $movie, $data) {
            $collection = CustomCollection::create([
                'user_id' => $user->id,
                'name' => trim($data['name']),
                'description' => isset($data['description']) && trim($data['description']) !== ''
                    ? trim($data['description'])
                    : null,
            ]);

            $collection->movies()->syncWithoutDetaching([$movie->id]);

            return $collection->loadCount('movies');
        });

        return response()->json([
            'collection' => [
                'id' => $collection->id,
                'name' => $collection->name,
                'description' => $collection->description,
                'movies_count' => $collection->movies_count,
                'contains_movie' => true,
            ],
            'in_any_collection' => true,
        ], 201);
    }

    public function toggleCollection(
        Request $request,
        int $movieId,
        CustomCollection $collection,
        MovieCatalogService $catalog
    ): JsonResponse {
        $user = $request->user();

        if ($collection->user_id !== $user->id) {
            abort(403);
        }

        $movie = $this->resolveMovie($movieId, $catalog);

        $containsMovie = DB::transaction(function () use ($collection, $movie) {
            $exists = $collection->movies()
                ->where('movies.id', $movie->id)
                ->exists();

            if ($exists) {
                $collection->movies()->detach($movie->id);

                return false;
            }

            $collection->movies()->syncWithoutDetaching([$movie->id]);

            return true;
        });

        $moviesCount = $collection->movies()->count();
        $inAnyCollection = DB::table('collection_movie')
            ->join('custom_collections', 'custom_collections.id', '=', 'collection_movie.collection_id')
            ->where('custom_collections.user_id', $user->id)
            ->where('collection_movie.movie_id', $movie->id)
            ->exists();

        return response()->json([
            'collection_id' => $collection->id,
            'contains_movie' => $containsMovie,
            'movies_count' => $moviesCount,
            'in_any_collection' => $inAnyCollection,
        ]);
    }

    private function resolveMovie(int $movieId, MovieCatalogService $catalog): Movie
    {
        return Movie::where('tmdb_id', $movieId)->first()
            ?? $catalog->findOrFetch($movieId);
    }

    private function stateResponse(Movie $movie, ?UserMovieList $entry, bool $includeCatafilmRating = false): JsonResponse
    {
        $payload = [
            'status' => $entry?->status,
            'rating' => $entry?->rating,
            'rewatch_count' => $entry?->rewatch_count ?? 0,
        ];

        if ($includeCatafilmRating) {
            $avgRating = $movie->listEntries()
                ->whereNotNull('rating')
                ->avg('rating');

            $payload['catafilm_rating'] = $avgRating !== null ? round((float) $avgRating, 1) : null;
        }

        return response()->json($payload);
    }
}
