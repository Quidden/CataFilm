@extends('layouts.layout')

@section('content')
    @php
        $mapCachedMovies = function ($collection) {
            return $collection->map(function ($movie) {
                return [
                    'tmdb_id' => (int) $movie->tmdb_id,
                    'title' => $movie->title,
                    'release_date' => $movie->release_date?->toDateString(),
                    'poster_path' => $movie->poster_path,
                    'tmdb_vote_average' => $movie->tmdb_vote_average !== null ? (float) $movie->tmdb_vote_average : null,
                ];
            })->all();
        };

        $popularError = false;
        if (!isset($popularMovies)) {
            $popularMovies = [];
            try {
                $popularMovies = \Illuminate\Support\Facades\Cache::remember(
                    'home.popular_movies.v1',
                    now()->addMinutes(15),
                    function () {
                        $tmdb = app(\App\Services\Tmdb\TmdbClient::class);
                        $response = $tmdb->discoverMovies([
                            'language' => 'en-US',
                            'sort_by' => 'popularity.desc',
                            'page' => 1,
                        ]);

                        return array_slice($response['results'] ?? [], 0, 16);
                    }
                );
            } catch (\Throwable $e) {
                $popularError = true;
                try {
                    $popularMovies = $mapCachedMovies(
                        \App\Models\Movie::query()
                            ->whereNotNull('poster_path')
                            ->orderByDesc('tmdb_vote_average')
                            ->take(16)
                            ->get()
                    );
                } catch (\Throwable $dbError) {
                    $popularMovies = [];
                }
            }
        }

        $upcomingError = false;
        if (!isset($upcomingMovies)) {
            $upcomingMovies = [];
            try {
                $upcomingMovies = \Illuminate\Support\Facades\Cache::remember(
                    'home.upcoming_movies.v1',
                    now()->addMinutes(15),
                    function () {
                        $tmdb = app(\App\Services\Tmdb\TmdbClient::class);
                        $response = $tmdb->discoverMovies([
                            'language' => 'en-US',
                            'primary_release_date.gte' => date('Y-m-d'),
                            'primary_release_date.lte' => date('Y-m-d', strtotime('+6 months')),
                            'sort_by' => 'popularity.desc',
                            'page' => 1,
                        ]);

                        return array_slice($response['results'] ?? [], 0, 16);
                    }
                );
            } catch (\Throwable $e) {
                $upcomingError = true;
                try {
                    $upcomingMovies = $mapCachedMovies(
                        \App\Models\Movie::query()
                            ->whereDate('release_date', '>=', now()->toDateString())
                            ->orderBy('release_date')
                            ->take(16)
                            ->get()
                    );
                } catch (\Throwable $dbError) {
                    $upcomingMovies = [];
                }
            }
        }

        if (!isset($latestReviews)) {
            try {
                $latestReviews = \App\Models\Review::query()
                    ->with(['user', 'movie'])
                    ->whereHas('user')
                    ->whereHas('movie')
                    ->orderByLatestFirst()
                    ->take(15)
                    ->get();
            } catch (\Throwable $e) {
                $latestReviews = collect();
            }
        }

        if (!isset($reviewRatings)) {
            try {
                $userIds = $latestReviews->pluck('user_id')->unique()->values();
                $movieIds = $latestReviews->pluck('movie_id')->unique()->values();
                $reviewRatings = ($userIds->isNotEmpty() && $movieIds->isNotEmpty())
                    ? \App\Models\UserMovieList::query()
                        ->whereIn('user_id', $userIds)
                        ->whereIn('movie_id', $movieIds)
                        ->whereNotNull('rating')
                        ->get(['user_id', 'movie_id', 'rating'])
                        ->mapWithKeys(fn ($row) => [$row->user_id . ':' . $row->movie_id => (int) $row->rating])
                    : collect();
            } catch (\Throwable $e) {
                $reviewRatings = collect();
            }
        }

        $formatReleaseDate = function ($dateStr, string $format = 'Y') {
            if (empty($dateStr)) {
                return null;
            }
            try {
                return \Illuminate\Support\Carbon::parse($dateStr)->format($format);
            } catch (\Throwable $e) {
                return is_string($dateStr) ? substr($dateStr, 0, 4) : null;
            }
        };
    @endphp

    <div class="container main-center-block rounded-0 px-3 px-md-4 px-lg-5 py-4">
        <section class="home-hero text-center py-4 mb-5 border-bottom border-secondary">
            @auth
                <h1 class="hero-title mb-2 text-break" style="overflow-wrap: anywhere;">
                    Welcome back, {{ auth()->user()->username }}!
                </h1>
                <p class="text-secondary mb-4 mx-auto" style="max-width: 600px;">
                    Track what you have watched, explore upcoming releases, and see what the CataFilm community is reviewing.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ route('movies.index') }}" class="btn btn-grn rounded-0 px-4">
                        Browse Movies
                    </a>
                    <a href="{{ route('profile', auth()->user()->username) }}" class="btn btn-outline-light rounded-0 px-4">
                        My Profile
                    </a>
                    <a href="{{ url('/members') }}" class="btn btn-outline-secondary text-light rounded-0 px-4">
                        Members
                    </a>
                </div>
            @else
                <h1 class="hero-title mb-2">
                    Keep your own film buff’s diary.
                </h1>
                <p class="text-secondary mb-4 mx-auto" style="max-width: 620px;">
                    Discover popular and upcoming movies, organize collections, rate every film you watch, and share reviews with other members.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ route('register') }}" class="btn btn-grn rounded-0 px-4">
                        Sign Up
                    </a>
                    <a href="{{ route('login') }}" class="btn btn-outline-light rounded-0 px-4">
                        Log In
                    </a>
                    <a href="{{ route('movies.index') }}" class="btn btn-outline-secondary text-light rounded-0 px-4">
                        Browse Movies
                    </a>
                </div>
            @endauth
        </section>

        {{-- Block 1: Popular on TMDb --}}
        <section class="mb-5" data-slider="popular">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h2 class="home-section-title mb-0">Popular on TMDb</h2>
                    @if ($popularError && !empty($popularMovies))
                        <p class="small text-secondary mb-0">Showing locally cached highlights while TMDb is unavailable.</p>
                    @endif
                </div>

                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('movies.index', ['sort' => 'popularity.desc']) }}"
                        class="btn btn-link btn-sm text-secondary text-decoration-none p-0 me-2">
                        View all →
                    </a>
                    <button type="button" class="btn btn-outline-light btn-sm rounded-0 home-slider-btn"
                        data-slider-prev aria-label="Scroll popular movies left" title="Previous">
                        ‹
                    </button>
                    <button type="button" class="btn btn-outline-light btn-sm rounded-0 home-slider-btn"
                        data-slider-next aria-label="Scroll popular movies right" title="Next">
                        ›
                    </button>
                </div>
            </div>

            @if (empty($popularMovies))
                <div class="border border-secondary p-4 text-center text-secondary"
                    style="background-color: rgba(255, 255, 255, 0.03);">
                    Could not load popular movies right now.
                    <a href="{{ route('movies.index') }}" class="text-white ms-1">Open movie catalog</a>
                </div>
            @else
                <div class="home-slider-track d-flex flex-nowrap overflow-auto pb-2" style="gap: 1rem;" data-slider-track>
                    @foreach ($popularMovies as $movie)
                        <div class="home-movie-slide flex-shrink-0" style="width: 185px;">
                            <a href="{{ route('movies.show', $movie['tmdb_id']) }}" class="text-decoration-none d-block h-100">
                                <div class="home-movie-card card h-100 bg-dark text-white border-secondary rounded-0">
                                    @if (!empty($movie['poster_path']))
                                        <img
                                            src="https://image.tmdb.org/t/p/w500{{ $movie['poster_path'] }}"
                                            alt="{{ $movie['title'] }}"
                                            class="home-movie-poster card-img-top rounded-0"
                                            style="height: 270px; object-fit: cover;"
                                            loading="lazy"
                                        >
                                    @else
                                        <div class="d-flex align-items-center justify-content-center bg-secondary text-white-50 small"
                                            style="height: 270px;">
                                            No poster
                                        </div>
                                    @endif

                                    <div class="card-body p-2 d-flex flex-column">
                                        <h6 class="card-title text-white small mb-1 text-truncate" title="{{ $movie['title'] }}">
                                            {{ $movie['title'] }}
                                        </h6>
                                        <div class="d-flex align-items-center justify-content-between mt-auto small">
                                            <span class="text-secondary">
                                                {{ $formatReleaseDate($movie['release_date'] ?? null, 'Y') ?? '—' }}
                                            </span>
                                            <span class="text-warning d-inline-flex align-items-center gap-1">
                                                <span class="rating-star-icon" aria-hidden="true"></span>
                                                <span>
                                                    {{ isset($movie['tmdb_vote_average']) && $movie['tmdb_vote_average'] !== null
                                                        ? number_format((float) $movie['tmdb_vote_average'], 1)
                                                        : 'N/A' }}
                                                </span>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Block 2: Upcoming movies --}}
        <section class="mb-5" data-slider="upcoming">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h2 class="home-section-title mb-0">Upcoming movies</h2>
                    @if ($upcomingError && !empty($upcomingMovies))
                        <p class="small text-secondary mb-0">Showing locally cached upcoming titles while TMDb is unavailable.</p>
                    @endif
                </div>

                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('movies.index', ['sort' => 'primary_release_date.desc', 'year_from' => date('Y')]) }}"
                        class="btn btn-link btn-sm text-secondary text-decoration-none p-0 me-2">
                        View all →
                    </a>
                    <button type="button" class="btn btn-outline-light btn-sm rounded-0 home-slider-btn"
                        data-slider-prev aria-label="Scroll upcoming movies left" title="Previous">
                        ‹
                    </button>
                    <button type="button" class="btn btn-outline-light btn-sm rounded-0 home-slider-btn"
                        data-slider-next aria-label="Scroll upcoming movies right" title="Next">
                        ›
                    </button>
                </div>
            </div>

            @if (empty($upcomingMovies))
                <div class="border border-secondary p-4 text-center text-secondary"
                    style="background-color: rgba(255, 255, 255, 0.03);">
                    No upcoming movies available right now.
                </div>
            @else
                <div class="home-slider-track d-flex flex-nowrap overflow-auto pb-2" style="gap: 1rem;" data-slider-track>
                    @foreach ($upcomingMovies as $movie)
                        <div class="home-movie-slide flex-shrink-0" style="width: 185px;">
                            <a href="{{ route('movies.show', $movie['tmdb_id']) }}" class="text-decoration-none d-block h-100">
                                <div class="home-movie-card card h-100 bg-dark text-white border-secondary rounded-0 position-relative">
                                    @php
                                        $upcomingDate = $formatReleaseDate($movie['release_date'] ?? null, 'M d, Y');
                                    @endphp

                                    @if (!empty($movie['poster_path']))
                                        <img
                                            src="https://image.tmdb.org/t/p/w500{{ $movie['poster_path'] }}"
                                            alt="{{ $movie['title'] }}"
                                            class="home-movie-poster card-img-top rounded-0"
                                            style="height: 270px; object-fit: cover;"
                                            loading="lazy"
                                        >
                                    @else
                                        <div class="d-flex align-items-center justify-content-center bg-secondary text-white-50 small"
                                            style="height: 270px;">
                                            No poster
                                        </div>
                                    @endif

                                    <div class="card-body p-2 d-flex flex-column">
                                        <h6 class="card-title text-white small mb-1 text-truncate" title="{{ $movie['title'] }}">
                                            {{ $movie['title'] }}
                                        </h6>
                                        <div class="d-flex align-items-center justify-content-between mt-auto small">
                                            <span class="text-info">
                                                {{ $upcomingDate ?? 'TBA' }}
                                            </span>
                                            @if (isset($movie['tmdb_vote_average']) && (float) $movie['tmdb_vote_average'] > 0)
                                                <span class="text-warning d-inline-flex align-items-center gap-1">
                                                    <span class="rating-star-icon" aria-hidden="true"></span>
                                                    <span>{{ number_format((float) $movie['tmdb_vote_average'], 1) }}</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Block 3: Last reviews --}}
        <section data-slider="reviews">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h2 class="home-section-title mb-0">Last reviews</h2>

                <div class="d-flex align-items-center gap-2">
                    <a href="{{ url('/members') }}"
                        class="btn btn-link btn-sm text-secondary text-decoration-none p-0 me-2">
                        Meet members →
                    </a>
                    <button type="button" class="btn btn-outline-light btn-sm rounded-0 home-slider-btn"
                        data-slider-prev aria-label="Scroll reviews left" title="Previous">
                        ‹
                    </button>
                    <button type="button" class="btn btn-outline-light btn-sm rounded-0 home-slider-btn"
                        data-slider-next aria-label="Scroll reviews right" title="Next">
                        ›
                    </button>
                </div>
            </div>

            @if ($latestReviews->isEmpty())
                <div class="border border-secondary p-4 text-center text-secondary"
                    style="background-color: rgba(255, 255, 255, 0.03);">
                    No reviews yet. Pick a movie and be the first to share your thoughts!
                </div>
            @else
                <div class="home-slider-track d-flex flex-nowrap overflow-auto pb-2" style="gap: 1rem;" data-slider-track>
                    @foreach ($latestReviews as $review)
                        @continue(!$review->user || !$review->movie)
                        @php
                            $ratingKey = $review->user_id . ':' . $review->movie_id;
                            $authorRating = $reviewRatings->get($ratingKey);
                        @endphp
                        <div class="home-review-slide flex-shrink-0" style="width: min(86vw, 390px);">
                            <article class="home-review-card h-100 d-flex gap-3 p-3 border border-secondary text-white"
                                style="background-color: rgba(255, 255, 255, 0.04);">
                                <a href="{{ route('movies.show', $review->movie->tmdb_id) }}" class="flex-shrink-0">
                                    @if ($review->movie->poster_path)
                                        <img
                                            src="https://image.tmdb.org/t/p/w300{{ $review->movie->poster_path }}"
                                            alt="{{ $review->movie->title }}"
                                            width="84"
                                            height="126"
                                            class="object-fit-cover border border-secondary d-block"
                                            loading="lazy"
                                        >
                                    @else
                                        <div class="bg-secondary d-flex align-items-center justify-content-center text-white small border border-secondary"
                                            style="width: 84px; height: 126px;">
                                            N/A
                                        </div>
                                    @endif
                                </a>

                                <div class="flex-grow-1 d-flex flex-column" style="min-width: 0;">
                                    <a href="{{ route('movies.show', $review->movie->tmdb_id) }}"
                                        class="text-decoration-none text-white fw-semibold text-truncate mb-1"
                                        title="{{ $review->movie->title }}">
                                        {{ $review->movie->title }}
                                    </a>

                                    <div class="d-flex align-items-center gap-2 mb-2" style="min-width: 0;">
                                        <a href="{{ route('profile', $review->user->username) }}"
                                            class="d-inline-flex align-items-center gap-2 text-decoration-none text-light small text-truncate"
                                            style="min-width: 0;">
                                            <img
                                                src="{{ $review->user->image ?: asset('images/placeholder-pfp.png') }}"
                                                alt="{{ $review->user->username }}"
                                                width="24"
                                                height="24"
                                                class="rounded-circle object-fit-cover flex-shrink-0"
                                            >
                                            <span class="text-truncate">{{ $review->user->username }}</span>
                                        </a>

                                        @if ($authorRating !== null)
                                            <span class="small text-warning d-inline-flex align-items-center gap-1 flex-shrink-0 ms-auto">
                                                <span class="rating-star-icon" aria-hidden="true"></span>
                                                <span>{{ $authorRating }}/10</span>
                                            </span>
                                        @endif
                                    </div>

                                    <div class="small text-light home-review-excerpt mb-2" style="white-space: pre-wrap;">
                                        @if ($review->contains_spoilers)
                                            <span class="badge bg-warning text-dark rounded-0 me-1">SPOILERS</span>
                                            <span class="spoiler-text" role="button" tabindex="0" title="Click to reveal spoiler">{{ \Illuminate\Support\Str::limit($review->content, 160) }}</span>
                                        @else
                                            {{ \Illuminate\Support\Str::limit($review->content, 160) }}
                                        @endif
                                    </div>

                                    <div class="mt-auto d-flex align-items-center justify-content-between small text-secondary">
                                        <span>{{ $review->created_at?->format('d.m.Y H:i') }}</span>
                                        <a href="{{ route('movies.show', $review->movie->tmdb_id) }}#reviews-section"
                                            class="text-secondary text-decoration-none">
                                            Read →
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
