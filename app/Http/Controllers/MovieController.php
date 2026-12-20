<?php

namespace App\Http\Controllers;

use App\Services\Movies\MovieCatalogService;
use App\Services\Tmdb\TmdbClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MovieController extends Controller
{
    private const ALLOWED_SORTS = [
        'popularity.desc',
        'vote_average.desc',
        'vote_average.asc',
        'primary_release_date.desc',
        'primary_release_date.asc',
    ];

    public function index(Request $request, TmdbClient $tmdb): View
    {
        $genres = $tmdb->getGenres();

        $rawGenre = filter_var($request->query('genre'), FILTER_VALIDATE_INT);
        $selectedGenre = ($rawGenre !== false && $rawGenre > 0) ? $rawGenre : null;

        $selectedGenreName = null;
        if ($selectedGenre !== null) {
            foreach ($genres as $genre) {
                if ($genre['tmdb_id'] === $selectedGenre) {
                    $selectedGenreName = $genre['name'];
                    break;
                }
            }
            if ($selectedGenreName === null) {
                $selectedGenre = null;
            }
        }

        $searchQuery = trim((string) $request->query('q', ''));

        $rawSort = (string) $request->query('sort', 'popularity.desc');
        $sort = in_array($rawSort, self::ALLOWED_SORTS, true)
            ? $rawSort
            : 'popularity.desc';

        $maxYear = (int) date('Y') + 1;

        $rawYearFrom = filter_var($request->query('year_from'), FILTER_VALIDATE_INT);
        $yearFrom = ($rawYearFrom !== false && $rawYearFrom >= 1900 && $rawYearFrom <= $maxYear)
            ? $rawYearFrom
            : null;

        $rawYearTo = filter_var($request->query('year_to'), FILTER_VALIDATE_INT);
        $yearTo = ($rawYearTo !== false && $rawYearTo >= 1900 && $rawYearTo <= $maxYear)
            ? $rawYearTo
            : null;

        if ($yearFrom !== null && $yearTo !== null && $yearFrom > $yearTo) {
            [$yearFrom, $yearTo] = [$yearTo, $yearFrom];
        }

        $rawRatingFrom = $request->query('rating_from');
        $ratingFrom = (is_numeric($rawRatingFrom) && (float) $rawRatingFrom >= 0 && (float) $rawRatingFrom <= 10)
            ? (float) $rawRatingFrom
            : null;

        $rawRatingTo = $request->query('rating_to');
        $ratingTo = (is_numeric($rawRatingTo) && (float) $rawRatingTo >= 0 && (float) $rawRatingTo <= 10)
            ? (float) $rawRatingTo
            : null;

        if ($ratingFrom !== null && $ratingTo !== null && $ratingFrom > $ratingTo) {
            [$ratingFrom, $ratingTo] = [$ratingTo, $ratingFrom];
        }

        $rawPage = filter_var($request->query('page', 1), FILTER_VALIDATE_INT);
        $page = ($rawPage !== false && $rawPage >= 1) ? min($rawPage, 500) : 1;

        if ($searchQuery !== '') {
            $searchParams = [
                'language' => 'en-US',
                'page' => $page,
            ];
            if ($yearFrom !== null && $yearFrom === $yearTo) {
                $searchParams['primary_release_year'] = $yearFrom;
            }
            $response = $tmdb->search($searchQuery, $searchParams);

            $movies = array_values(array_filter(
                $response['results'],
                function (array $movie) use ($yearFrom, $yearTo, $ratingFrom, $ratingTo): bool {
                    if ($yearFrom !== null || $yearTo !== null) {
                        $releaseYear = !empty($movie['release_date'])
                            ? (int) substr((string) $movie['release_date'], 0, 4)
                            : null;
                        if ($releaseYear === null) {
                            return false;
                        }
                        if ($yearFrom !== null && $releaseYear < $yearFrom) {
                            return false;
                        }
                        if ($yearTo !== null && $releaseYear > $yearTo) {
                            return false;
                        }
                    }

                    if ($ratingFrom !== null || $ratingTo !== null) {
                        $voteAverage = $movie['tmdb_vote_average'] ?? null;
                        if ($voteAverage === null) {
                            return false;
                        }
                        if ($ratingFrom !== null && (float) $voteAverage < $ratingFrom) {
                            return false;
                        }
                        if ($ratingTo !== null && (float) $voteAverage > $ratingTo) {
                            return false;
                        }
                    }

                    return true;
                }
            ));
        } else {
            $params = [
                'language' => 'en-US',
                'page' => $page,
                'sort_by' => $sort,
            ];

            if ($selectedGenre !== null) {
                $params['with_genres'] = $selectedGenre;
            }

            if ($yearFrom !== null) {
                $params['primary_release_date.gte'] = sprintf('%04d-01-01', $yearFrom);
            }

            if ($yearTo !== null) {
                $params['primary_release_date.lte'] = sprintf('%04d-12-31', $yearTo);
            }

            if ($ratingFrom !== null) {
                $params['vote_average.gte'] = $ratingFrom;
            }

            if ($ratingTo !== null) {
                $params['vote_average.lte'] = $ratingTo;
            }

            if ($sort === 'vote_average.desc' || $sort === 'vote_average.asc' || $ratingFrom !== null) {
                $params['vote_count.gte'] = 100;
            } elseif ($ratingTo !== null) {
                $params['vote_count.gte'] = 20;
            }

            $response = $tmdb->discoverMovies($params);
            $movies = $response['results'];
        }

        $currentPage = (int) ($response['page'] ?? $page);
        $totalPages = min(500, (int) ($response['total_pages'] ?? 1));
        $yearOptions = range($maxYear, 1900);
        $ratingOptions = range(1, 10);

        return view('movies', compact(
            'movies',
            'genres',
            'selectedGenre',
            'selectedGenreName',
            'sort',
            'yearFrom',
            'yearTo',
            'ratingFrom',
            'ratingTo',
            'yearOptions',
            'ratingOptions',
            'searchQuery',
            'currentPage',
            'totalPages'
        ));
    }

    public function show(int $movieId, MovieCatalogService $catalog): View
    {
        $movie = $catalog->findOrFetch($movieId);
        $userEntry = Auth::check() ? $movie->findListEntryFor(Auth::user()) : null;
        $catafilmRating = $movie->listEntries()
            ->whereNotNull('rating')
            ->avg('rating');

        $reviews = $movie->reviews()
            ->with('user')
            ->orderByLatestFirst()
            ->get();

        $userReview = Auth::check()
            ? $reviews->firstWhere('user_id', Auth::id())
            : null;

        $reviewRatings = $movie->listEntries()
            ->whereIn('user_id', $reviews->pluck('user_id'))
            ->whereNotNull('rating')
            ->pluck('rating', 'user_id');

        $userCollections = Auth::check()
            ? Auth::user()->customCollections()->withCount('movies')->latest()->get()
            : collect();

        $movieCollectionIds = (Auth::check() && $userCollections->isNotEmpty())
            ? DB::table('collection_movie')
                ->where('movie_id', $movie->id)
                ->whereIn('collection_id', $userCollections->pluck('id'))
                ->pluck('collection_id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        return view('movie-details', compact(
            'movie',
            'userEntry',
            'catafilmRating',
            'reviews',
            'userReview',
            'reviewRatings',
            'userCollections',
            'movieCollectionIds'
        ));
    }
}
