@extends('layouts.layout')

@section('content')
    @php
        $tabs = [
            'profile' => ['label' => 'Profile', 'count' => null],
            'planned' => ['label' => 'Planned', 'count' => $tabCounts['planned']],
            'watching' => ['label' => 'Watching', 'count' => $tabCounts['watching']],
            'completed' => ['label' => 'Completed', 'count' => $tabCounts['completed']],
            'dropped' => ['label' => 'Dropped', 'count' => $tabCounts['dropped']],
            'reviews' => ['label' => 'Reviews', 'count' => $reviews->count()],
            'collections' => ['label' => 'Collections', 'count' => $collections->count()],
        ];

        $movieTabMeta = [
            'planned' => 'No planned movies yet.',
            'watching' => 'No movies currently watching.',
            'completed' => 'No completed movies yet.',
            'dropped' => 'No dropped movies.',
        ];

        $maxHistogramCount = max(1, ...array_column($stats['ratingHistogram'], 'count'));
        $watchHours = intdiv($stats['totalWatchMinutes'], 60);
        $watchMins = $stats['totalWatchMinutes'] % 60;
    @endphp

    <div class="container main-center-block profile-fade-block rounded-0 p-4 p-md-5">
        <div id="profile-api-status" class="border border-white text-white rounded-0 small px-3 py-2 mb-4 d-none"
            style="background-color: rgba(255, 255, 255, 0.08);"></div>

        @if (session('status'))
            <div class="border border-white text-white rounded-0 small px-3 py-2 mb-4"
                style="background-color: rgba(255, 255, 255, 0.08);">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger rounded-0 small py-2 mb-4">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="d-flex flex-column flex-sm-row align-items-start gap-4">
            <div class="flex-shrink-0">
                <img
                    src="{{ $user->image ?: asset('images/placeholder-pfp.png') }}"
                    alt="{{ $user->username }}"
                    width="100"
                    height="100"
                    class="rounded-circle object-fit-cover"
                >
            </div>

            <div class="flex-grow-1 d-flex flex-column w-100" style="min-width: 0;">
                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                    <h4 class="text-white mb-0 pt-3 text-break" style="min-width: 0; max-width: 100%; overflow-wrap: anywhere;">{{ $user->username }}</h4>

                    @if ($isOwner)
                        <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                            <form method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data"
                                id="avatar-upload-form" class="m-0">
                                @csrf
                                <input type="file" name="avatar" id="avatar-input"
                                    accept="image/png,image/jpeg,image/webp,image/gif" class="d-none">
                                <button type="button" id="change-avatar-btn"
                                    class="btn btn-outline-light btn-sm rounded-0">
                                    Change Avatar
                                </button>
                            </form>

                            <button type="button" id="edit-bio-btn"
                                class="btn btn-outline-light btn-sm rounded-0 {{ $errors->has('bio') ? 'd-none' : '' }}">
                                Edit Bio
                            </button>

                            <button type="button" id="change-password-btn"
                                class="btn btn-outline-light btn-sm rounded-0">
                                Change Password
                            </button>
                        </div>
                    @endif
                </div>

                <div id="bio-display" class="{{ $errors->has('bio') ? 'd-none' : '' }}">
                    @if ($user->bio)
                        <p class="text-light small mb-0 text-break" style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ $user->bio }}</p>
                    @else
                        <p class="text-secondary small mb-0">This user has no bio.</p>
                    @endif
                </div>

                @if ($isOwner)
                    <form method="POST" action="{{ route('profile.bio.update') }}" id="bio-edit-form"
                        class="{{ $errors->has('bio') ? '' : 'd-none' }} mt-2">
                        @csrf
                        @method('PATCH')

                        <div class="mb-2">
                            <textarea name="bio" id="bio-textarea" rows="4" maxlength="1000"
                                class="form-control bg-dark text-white border-secondary rounded-0"
                                placeholder="Tell others about yourself and your favorite movies...">{{ old('bio', $user->bio) }}</textarea>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-light btn-sm rounded-0 px-3">
                                Save Bio
                            </button>
                            <button type="button" id="cancel-bio-btn"
                                class="btn btn-outline-secondary btn-sm rounded-0 px-3">
                                Cancel
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        <nav class="profile-tab-bar my-4" id="profile-tabs" role="tablist" aria-label="Profile sections">
            @foreach ($tabs as $tabKey => $tabInfo)
                <button
                    type="button"
                    role="tab"
                    class="profile-tab-btn {{ $activeTab === $tabKey ? 'is-active' : '' }}"
                    data-tab="{{ $tabKey }}"
                    aria-selected="{{ $activeTab === $tabKey ? 'true' : 'false' }}"
                >
                    {{ $tabInfo['label'] }}
                    @if ($tabInfo['count'] !== null)
                        <span class="small text-secondary ms-1">({{ $tabInfo['count'] }})</span>
                    @endif
                </button>
            @endforeach
        </nav>

        <section class="profile-tab-panel {{ $activeTab === 'profile' ? '' : 'd-none' }}" data-tab-panel="profile">
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="border border-secondary p-3 h-100" style="background-color: rgba(255, 255, 255, 0.04);">
                        <div class="small text-secondary mb-1">Movies in Lists</div>
                        <div class="fs-4 fw-semibold text-white">{{ $stats['totalMovies'] }}</div>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="border border-secondary p-3 h-100" style="background-color: rgba(255, 255, 255, 0.04);">
                        <div class="small text-secondary mb-1">Completed</div>
                        <div class="fs-4 fw-semibold text-white">{{ $stats['completedCount'] }}</div>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="border border-secondary p-3 h-100" style="background-color: rgba(255, 255, 255, 0.04);">
                        <div class="small text-secondary mb-1">Watch Time</div>
                        <div class="fs-4 fw-semibold text-white">
                            @if ($stats['totalWatchMinutes'] > 0)
                                {{ $watchHours }}h {{ $watchMins }}m
                            @else
                                0h
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="border border-secondary p-3 h-100" style="background-color: rgba(255, 255, 255, 0.04);">
                        <div class="small text-secondary mb-1">Average Rating</div>
                        <div class="fs-4 fw-semibold text-warning d-flex align-items-center gap-1">
                            @if ($stats['averageRating'] !== null)
                                <span class="profile-star-icon" aria-hidden="true"></span>
                                <span>{{ number_format($stats['averageRating'], 1) }}</span>
                            @else
                                <span class="text-white">N/A</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-12 col-lg-7">
                    <div class="border border-secondary p-3 h-100" style="background-color: rgba(255, 255, 255, 0.04);">
                        <h6 class="text-white mb-3">Rating Distribution</h6>
                        <div class="d-flex align-items-end justify-content-between gap-2" style="height: 110px;">
                            @foreach ($stats['ratingHistogram'] as $bar)
                                @php
                                    $heightPct = $bar['count'] > 0 ? max(12, (int) round(($bar['count'] / $maxHistogramCount) * 100)) : 4;
                                @endphp
                                <div class="d-flex flex-column align-items-center flex-grow-1 h-100 justify-content-end"
                                    title="Rating {{ $bar['rating'] }}: {{ $bar['count'] }}">
                                    <div class="w-100 {{ $bar['count'] > 0 ? 'bg-warning' : 'bg-secondary bg-opacity-25' }}"
                                        style="height: {{ $heightPct }}%;"></div>
                                    <span class="small text-secondary mt-1" style="font-size: 0.72rem;">{{ $bar['rating'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="border border-secondary p-3 h-100" style="background-color: rgba(255, 255, 255, 0.04);">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                            <h6 class="text-white mb-0">Top Genres</h6>
                            @if ($stats['topGenresByCount']->isNotEmpty())
                                <div class="btn-group btn-group-sm" role="group" aria-label="Sort top genres">
                                    <button type="button"
                                        class="btn btn-light text-dark rounded-0 py-0 px-2 top-genres-toggle"
                                        style="font-size: 0.72rem;"
                                        data-genres-sort="count">
                                        By count
                                    </button>
                                    <button type="button"
                                        class="btn btn-outline-secondary text-light rounded-0 py-0 px-2 top-genres-toggle"
                                        style="font-size: 0.72rem;"
                                        data-genres-sort="rating">
                                        By rating
                                    </button>
                                </div>
                            @endif
                        </div>

                        @if ($stats['topGenresByCount']->isEmpty())
                            <p class="small text-secondary mb-0">No genre statistics yet.</p>
                        @else
                            <div class="d-flex flex-column gap-2 top-genres-list" data-genres-panel="count">
                                @foreach ($stats['topGenresByCount'] as $genre)
                                    <div class="d-flex align-items-center justify-content-between small">
                                        <span class="text-light">{{ $genre['name'] }}</span>
                                        <span class="text-secondary d-flex align-items-center gap-1">
                                            <span>{{ $genre['moviesCount'] }} {{ $genre['moviesCount'] === 1 ? 'movie' : 'movies' }}</span>
                                            @if ($genre['averageRating'] !== null)
                                                <span>·</span>
                                                <span class="text-warning d-inline-flex align-items-center gap-1">
                                                    <span class="profile-star-icon" aria-hidden="true"></span>
                                                    <span>{{ number_format($genre['averageRating'], 1) }}</span>
                                                </span>
                                            @endif
                                        </span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="d-none flex-column gap-2 top-genres-list" data-genres-panel="rating">
                                @foreach ($stats['topGenresByRating'] as $genre)
                                    <div class="d-flex align-items-center justify-content-between small">
                                        <span class="text-light">{{ $genre['name'] }}</span>
                                        <span class="text-secondary d-flex align-items-center gap-1">
                                            @if ($genre['averageRating'] !== null)
                                                <span class="text-warning d-inline-flex align-items-center gap-1">
                                                    <span class="profile-star-icon" aria-hidden="true"></span>
                                                    <span>{{ number_format($genre['averageRating'], 1) }}</span>
                                                </span>
                                                <span>·</span>
                                            @endif
                                            <span>{{ $genre['moviesCount'] }} {{ $genre['moviesCount'] === 1 ? 'movie' : 'movies' }}</span>
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <h6 class="text-white mb-3">Latest Rates</h6>

                <div class="row row-cols-2 row-cols-sm-3 row-cols-md-6 g-3">
                    @for ($slot = 0; $slot < 6; $slot++)
                        @php
                            $entry = $latestRatings->get($slot);
                        @endphp
                        <div class="col">
                            @if ($entry)
                                <a href="{{ route('movies.show', $entry->movie->tmdb_id) }}" class="text-decoration-none">
                                    <div class="card h-100 bg-dark text-white border-secondary rounded-0">
                                        @if ($entry->movie->poster_path)
                                            <img
                                                src="https://image.tmdb.org/t/p/w500{{ $entry->movie->poster_path }}"
                                                class="card-img-top rounded-0"
                                                alt="{{ $entry->movie->title }}"
                                                loading="lazy"
                                                style="height: 210px; object-fit: cover;"
                                            >
                                        @else
                                            <div class="d-flex align-items-center justify-content-center bg-secondary rounded-0"
                                                style="height: 210px;">
                                                <span class="small">No poster</span>
                                            </div>
                                        @endif

                                        <div class="card-body p-2 d-flex flex-column">
                                            <div class="text-white small text-truncate mb-1" title="{{ $entry->movie->title }}">
                                                {{ $entry->movie->title }}
                                            </div>
                                            <div class="small text-warning d-flex align-items-center gap-1 mt-auto">
                                                <span class="profile-star-icon" aria-hidden="true"></span>
                                                <span>{{ $entry->rating }} / 10</span>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            @else
                                <div class="card h-100 border-secondary rounded-0"
                                    style="background-color: rgba(255, 255, 255, 0.03); min-height: 268px;"
                                    aria-hidden="true">
                                </div>
                            @endif
                        </div>
                    @endfor
                </div>
            </div>

            <div class="mt-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="text-white mb-0">Latest Reviews</h6>
                    @if ($reviews->count() > 3)
                        <button type="button"
                            class="btn btn-link btn-sm text-secondary text-decoration-none p-0 profile-tab-jump"
                            data-tab-target="reviews">
                            View all ({{ $reviews->count() }}) →
                        </button>
                    @endif
                </div>

                @if ($latestReviews->isEmpty())
                    <p class="small text-secondary mb-0">No reviews yet.</p>
                @else
                    <div class="d-grid gap-3">
                        @foreach ($latestReviews as $review)
                            @php
                                $userRating = $movieRatings->get($review->movie_id);
                            @endphp
                            <div class="d-flex align-items-stretch gap-3">
                                <a href="{{ route('movies.show', $review->movie->tmdb_id) }}" class="flex-shrink-0">
                                    @if ($review->movie->poster_path)
                                        <img src="https://image.tmdb.org/t/p/w300{{ $review->movie->poster_path }}"
                                            alt="{{ $review->movie->title }}" width="90" height="135"
                                            class="object-fit-cover border border-secondary d-block">
                                    @else
                                        <div class="bg-secondary d-flex align-items-center justify-content-center text-white small border border-secondary"
                                            style="width: 90px; height: 135px;">
                                            N/A
                                        </div>
                                    @endif
                                </a>

                                <div class="flex-grow-1 border border-secondary d-flex flex-column"
                                    style="background-color: rgba(255, 255, 255, 0.04); min-width: 0;">
                                    <div class="d-flex align-items-center justify-content-between gap-3 px-3 py-2 border-bottom border-secondary"
                                        style="background-color: rgba(255, 255, 255, 0.03);">
                                        <a href="{{ route('movies.show', $review->movie->tmdb_id) }}"
                                            class="text-decoration-none">
                                            <strong class="fs-5 text-white">{{ $review->movie->title }}</strong>
                                        </a>

                                        <div class="d-flex align-items-center gap-3">
                                            @if ($review->contains_spoilers)
                                                <span class="badge bg-warning text-dark rounded-0">SPOILERS</span>
                                            @endif
                                            @if ($userRating !== null)
                                                <span class="small text-warning d-flex align-items-center gap-1">
                                                    <span class="profile-star-icon" aria-hidden="true"></span>
                                                    <span>{{ $userRating }} / 10</span>
                                                </span>
                                            @endif
                                            <span class="small text-white">
                                                {{ $review->created_at?->format('d.m.Y H:i') }}
                                            </span>
                                        </div>
                                    </div>

                                    <div class="p-3 flex-grow-1">
                                        @if ($review->contains_spoilers)
                                            <p class="mb-0 text-light" style="white-space: pre-wrap;"><span class="spoiler-text" role="button" tabindex="0" title="Click to reveal spoiler">{{ $review->content }}</span></p>
                                        @else
                                            <p class="mb-0 text-light" style="white-space: pre-wrap;">{{ $review->content }}</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        @foreach ($movieTabMeta as $statusKey => $emptyMessage)
            <section class="profile-tab-panel {{ $activeTab === $statusKey ? '' : 'd-none' }}" data-tab-panel="{{ $statusKey }}">
                @if ($tabCounts[$statusKey] > 0)
                    <form method="GET" action="{{ route('profile', $user->username) }}"
                        class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <input type="hidden" name="tab" value="{{ $statusKey }}">

                        <select name="sort" aria-label="Sort movies"
                            class="form-select form-select-sm bg-dark text-white border-secondary rounded-0"
                            style="width: auto;">
                            <option value="recent" {{ $movieSort === 'recent' ? 'selected' : '' }}>
                                Recently Updated
                            </option>
                            <option value="rating" {{ $movieSort === 'rating' ? 'selected' : '' }}>
                                Highest Rated
                            </option>
                        </select>

                        @if ($availableGenres->isNotEmpty())
                            <select name="genre" aria-label="Filter by genre"
                                class="form-select form-select-sm bg-dark text-white border-secondary rounded-0"
                                style="width: auto;">
                                <option value="">All Genres</option>
                                @foreach ($availableGenres as $genre)
                                    <option value="{{ $genre->id }}" {{ $selectedGenreId === $genre->id ? 'selected' : '' }}>
                                        {{ $genre->name }}
                                    </option>
                                @endforeach
                            </select>
                        @endif

                        <button type="submit" class="btn btn-outline-light btn-sm rounded-0 px-3">
                            Apply
                        </button>

                        @if ($movieSort !== 'recent' || $selectedGenreId !== null)
                            <a href="{{ route('profile', ['username' => $user->username, 'tab' => $statusKey]) }}"
                                class="btn btn-outline-secondary btn-sm rounded-0">
                                Reset
                            </a>
                        @endif
                    </form>
                @endif

                @if ($groupedMovies[$statusKey]->isEmpty())
                    <p class="text-secondary mb-0">
                        {{ $tabCounts[$statusKey] > 0 ? 'No movies match the selected filter.' : $emptyMessage }}
                    </p>
                @else
                    <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-5 g-3">
                        @foreach ($groupedMovies[$statusKey] as $entry)
                            @continue($entry->movie === null)
                            <div class="col">
                                <a href="{{ route('movies.show', $entry->movie->tmdb_id) }}" class="text-decoration-none">
                                    <div class="card h-100 bg-dark text-white border-secondary rounded-0">
                                        @if ($entry->movie->poster_path)
                                            <img
                                                src="https://image.tmdb.org/t/p/w500{{ $entry->movie->poster_path }}"
                                                class="card-img-top rounded-0"
                                                alt="{{ $entry->movie->title }}"
                                                loading="lazy"
                                                style="height: 260px; object-fit: cover;"
                                            >
                                        @else
                                            <div class="d-flex align-items-center justify-content-center bg-secondary rounded-0"
                                                style="height: 260px;">
                                                <span class="small">No poster</span>
                                            </div>
                                        @endif

                                        <div class="card-body p-2 d-flex flex-column">
                                            <h6 class="card-title text-white small mb-1 text-truncate"
                                                title="{{ $entry->movie->title }}">
                                                {{ $entry->movie->title }}
                                            </h6>

                                            <div class="d-flex align-items-center justify-content-between mt-auto small">
                                                @if ($entry->rating !== null)
                                                    <span class="text-warning d-flex align-items-center gap-1">
                                                        <span class="profile-star-icon" aria-hidden="true"></span>
                                                        <span>{{ $entry->rating }} / 10</span>
                                                    </span>
                                                @else
                                                    <span class="text-secondary">
                                                        {{ $entry->movie->release_date?->format('Y') ?? '—' }}
                                                    </span>
                                                @endif

                                                @if ($statusKey === 'completed' && $entry->rewatch_count > 0)
                                                    <span class="text-secondary" title="Rewatched">
                                                        ↻ {{ $entry->rewatch_count }}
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
        @endforeach

        <section class="profile-tab-panel {{ $activeTab === 'reviews' ? '' : 'd-none' }}" data-tab-panel="reviews">
            @if ($reviews->isEmpty())
                <p class="text-secondary mb-0">No reviews yet.</p>
            @else
                <div class="d-grid gap-3">
                    @foreach ($reviews as $review)
                        @continue($review->movie === null)
                        @php
                            $userRating = $movieRatings->get($review->movie_id);
                        @endphp
                        <div class="d-flex align-items-stretch gap-3">
                            <a href="{{ route('movies.show', $review->movie->tmdb_id) }}" class="flex-shrink-0">
                                @if ($review->movie->poster_path)
                                    <img src="https://image.tmdb.org/t/p/w300{{ $review->movie->poster_path }}"
                                        alt="{{ $review->movie->title }}" width="90" height="135"
                                        class="object-fit-cover border border-secondary d-block">
                                @else
                                    <div class="bg-secondary d-flex align-items-center justify-content-center text-white small border border-secondary"
                                        style="width: 90px; height: 135px;">
                                        N/A
                                    </div>
                                @endif
                            </a>

                            <div class="flex-grow-1 border border-secondary d-flex flex-column"
                                style="background-color: rgba(255, 255, 255, 0.04); min-width: 0;">
                                <div class="d-flex align-items-center justify-content-between gap-3 px-3 py-2 border-bottom border-secondary"
                                    style="background-color: rgba(255, 255, 255, 0.03);">
                                    <a href="{{ route('movies.show', $review->movie->tmdb_id) }}"
                                        class="text-decoration-none">
                                        <strong class="fs-5 text-white">{{ $review->movie->title }}</strong>
                                    </a>

                                    <div class="d-flex align-items-center gap-3">
                                        @if ($review->contains_spoilers)
                                            <span class="badge bg-warning text-dark rounded-0">SPOILERS</span>
                                        @endif
                                        @if ($userRating !== null)
                                            <span class="small text-warning d-flex align-items-center gap-1">
                                                <span class="profile-star-icon" aria-hidden="true"></span>
                                                <span>{{ $userRating }} / 10</span>
                                            </span>
                                        @endif
                                        <span class="small text-white">
                                            {{ $review->created_at?->format('d.m.Y H:i') }}
                                        </span>
                                    </div>
                                </div>

                                <div class="p-3 flex-grow-1">
                                    @if ($review->contains_spoilers)
                                        <p class="mb-0 text-light" style="white-space: pre-wrap;"><span class="spoiler-text" role="button" tabindex="0" title="Click to reveal spoiler">{{ $review->content }}</span></p>
                                    @else
                                        <p class="mb-0 text-light" style="white-space: pre-wrap;">{{ $review->content }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="profile-tab-panel {{ $activeTab === 'collections' ? '' : 'd-none' }}" data-tab-panel="collections">
            @if ($collections->isEmpty())
                <p class="text-secondary mb-0">No collections yet.</p>
            @else
                <div id="collections-overview" class="row g-4 {{ $activeCollectionId !== null ? 'd-none' : '' }}">
                    @foreach ($collections as $collection)
                        @php
                            $previewMovies = $collection->movies->take(5)->values();
                        @endphp
                        <div class="col-12 col-sm-6 col-lg-4">
                            <div class="collection-overview-card h-100 d-flex flex-column"
                                data-open-collection="{{ $collection->id }}"
                                role="button"
                                tabindex="0">
                                <div class="collection-poster-stack">
                                    @for ($slot = 0; $slot < 5; $slot++)
                                        @php
                                            $colMovie = $previewMovies->get($slot);
                                        @endphp
                                        <div class="collection-poster-slot" style="--slot-index: {{ $slot }};">
                                            @if ($colMovie && $colMovie->poster_path)
                                                <img src="https://image.tmdb.org/t/p/w300{{ $colMovie->poster_path }}"
                                                    alt="{{ $colMovie->title }}" loading="lazy">
                                            @elseif ($colMovie)
                                                <div class="w-100 h-100 bg-secondary d-flex align-items-center justify-content-center text-white small px-1 text-center">
                                                    {{ \Illuminate\Support\Str::limit($colMovie->title, 18) }}
                                                </div>
                                            @else
                                                <div class="collection-poster-slot-empty"></div>
                                            @endif
                                        </div>
                                    @endfor
                                </div>

                                <div class="d-flex align-items-baseline justify-content-between gap-2 mt-2">
                                    <h6 class="text-white mb-0 text-truncate" title="{{ $collection->name }}">
                                        {{ $collection->name }}
                                    </h6>
                                    <span class="small text-secondary flex-shrink-0">
                                        {{ $collection->movies->count() }} {{ $collection->movies->count() === 1 ? 'film' : 'films' }}
                                    </span>
                                </div>

                                @if ($collection->description)
                                    <p class="small text-secondary mb-0 mt-1 text-truncate" title="{{ $collection->description }}">
                                        {{ $collection->description }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @foreach ($collections as $collection)
                    <div class="collection-detail-view {{ $activeCollectionId === $collection->id ? '' : 'd-none' }}"
                        data-collection-detail="{{ $collection->id }}">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <button type="button"
                                    class="btn btn-outline-light btn-sm rounded-0 mb-2 collection-back-btn">
                                    ← Back to collections
                                </button>
                                <h5 class="text-white mb-1">{{ $collection->name }}</h5>
                                @if ($collection->description)
                                    <p class="small text-secondary mb-0">{{ $collection->description }}</p>
                                @endif
                            </div>
                            <span class="small text-secondary">
                                {{ $collection->movies->count() }} {{ $collection->movies->count() === 1 ? 'movie' : 'movies' }}
                            </span>
                        </div>

                        @if ($collection->movies->isEmpty())
                            <p class="text-secondary mb-0">No movies in this collection yet.</p>
                        @else
                            <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-5 g-3">
                                @foreach ($collection->movies as $colMovie)
                                    @php
                                        $colMovieRating = $movieRatings->get($colMovie->id);
                                    @endphp
                                    <div class="col">
                                        <a href="{{ route('movies.show', $colMovie->tmdb_id) }}" class="text-decoration-none">
                                            <div class="card h-100 bg-dark text-white border-secondary rounded-0">
                                                @if ($colMovie->poster_path)
                                                    <img
                                                        src="https://image.tmdb.org/t/p/w500{{ $colMovie->poster_path }}"
                                                        class="card-img-top rounded-0"
                                                        alt="{{ $colMovie->title }}"
                                                        loading="lazy"
                                                        style="height: 260px; object-fit: cover;"
                                                    >
                                                @else
                                                    <div class="d-flex align-items-center justify-content-center bg-secondary rounded-0"
                                                        style="height: 260px;">
                                                        <span class="small">No poster</span>
                                                    </div>
                                                @endif

                                                <div class="card-body p-2 d-flex flex-column">
                                                    <h6 class="card-title text-white small mb-1 text-truncate"
                                                        title="{{ $colMovie->title }}">
                                                        {{ $colMovie->title }}
                                                    </h6>

                                                    <div class="d-flex align-items-center justify-content-between mt-auto small">
                                                        @if ($colMovieRating !== null)
                                                            <span class="text-warning d-flex align-items-center gap-1">
                                                                <span class="profile-star-icon" aria-hidden="true"></span>
                                                                <span>{{ $colMovieRating }} / 10</span>
                                                            </span>
                                                        @else
                                                            <span class="text-secondary">
                                                                {{ $colMovie->release_date?->format('Y') ?? '—' }}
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
                    </div>
                @endforeach
            @endif
        </section>
    </div>

    @if ($isOwner)
        @php
            $hasPasswordErrors = $errors->has('current_password') || $errors->has('new_password');
        @endphp
        <div id="change-password-modal"
            class="profile-modal-backdrop {{ $hasPasswordErrors ? 'd-flex' : 'd-none' }} align-items-center justify-content-center"
            role="dialog" aria-modal="true" aria-labelledby="change-password-title">
            <div class="profile-modal-box border border-white rounded-0 p-4 text-white">
                <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                    <h5 id="change-password-title" class="mb-0">Change Password</h5>
                    <button type="button" id="change-password-close"
                        class="btn btn-outline-light btn-sm border-0 rounded-0 px-2 py-0 fs-5 lh-1"
                        aria-label="Close">
                        ×
                    </button>
                </div>

                <div id="change-password-errors"
                    class="alert alert-danger rounded-0 small py-2 mb-3 {{ $hasPasswordErrors ? '' : 'd-none' }}">
                    @if ($hasPasswordErrors)
                        <ul class="mb-0 ps-3">
                            @foreach (['current_password', 'new_password'] as $field)
                                @foreach ($errors->get($field) as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            @endforeach
                        </ul>
                    @endif
                </div>

                <form id="change-password-form" method="POST" action="{{ route('profile.password.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="mb-3">
                        <label for="current_password" class="form-label small text-secondary mb-1">
                            Current Password
                        </label>
                        <input type="password" id="current_password" name="current_password"
                            class="form-control form-control-sm bg-dark text-white border-secondary rounded-0"
                            required>
                    </div>

                    <div class="mb-3">
                        <label for="new_password" class="form-label small text-secondary mb-1">
                            New Password (min 8 characters)
                        </label>
                        <input type="password" id="new_password" name="new_password" minlength="8"
                            class="form-control form-control-sm bg-dark text-white border-secondary rounded-0"
                            required>
                    </div>

                    <div class="mb-4">
                        <label for="new_password_confirmation" class="form-label small text-secondary mb-1">
                            Confirm New Password
                        </label>
                        <input type="password" id="new_password_confirmation" name="new_password_confirmation"
                            minlength="8"
                            class="form-control form-control-sm bg-dark text-white border-secondary rounded-0"
                            required>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" id="change-password-submit" class="btn btn-light btn-sm rounded-0 px-3">
                            Save Password
                        </button>
                        <button type="button" id="change-password-cancel"
                            class="btn btn-outline-secondary btn-sm rounded-0 px-3">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @php
        $profileConfig = [
            'isOwner' => $isOwner,
            'apiChangePassUrl' => route('api.AUTH.change-pass'),
            'apiStatsUrl' => route('api.my-movies.stats'),
            'loginUrl' => route('login'),
        ];
    @endphp
    <script type="application/json" id="profile-config">@json($profileConfig)</script>
@endsection
