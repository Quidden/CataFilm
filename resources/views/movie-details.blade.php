@extends('layouts.layout')
@section('content')

    <div class="container pt-2 pb-5 d-flex justify-content-center">
        <div class="w-100 position-relative" style="max-width: 1050px; z-index: 1;">
            <div class="w-100 border border-white rounded-0 px-4 px-md-5 text-white position-relative"
                style="background-color: rgba(10, 15, 15, 0.75); padding-top: 40px; padding-bottom: 20px; min-height: 770px;">
                <a href="{{ route('movies.index') }}" class="btn btn-dark btn-sm border-0 rounded-0 position-absolute"
                    style="top: 6px; left: 12px; --bs-btn-bg: transparent; --bs-btn-border-color: transparent; --bs-btn-hover-bg: rgba(255, 255, 255, 0.12); --bs-btn-hover-border-color: transparent;">
                    ← Back to movies
                </a>

                <div class="row g-4 align-items-start">
                    <div class="col-md-4">
                        @if ($movie->poster_path)
                            <img src="https://image.tmdb.org/t/p/w500{{ $movie->poster_path }}" alt="{{ $movie->title }}"
                                class="img-fluid border border-white rounded-0 shadow w-100">
                        @else
                            <div class="bg-secondary text-white p-5 border border-white rounded-0 text-center">
                                No poster available
                            </div>
                        @endif

                        <div class="d-grid gap-2 mt-2" id="movie-actions">
                            <div class="row row-cols-4 g-2">
                                <div class="col text-center">
                                    <button type="button"
                                        class="btn btn-outline-light btn-sm rounded-0 w-100 d-flex align-items-center justify-content-center movie-status-btn"
                                        data-status="plan_to_watch" aria-label="Plan to Watch" title="Plan to Watch">
                                        <img src="{{ asset('images/planned.png') }}" alt="Plan to Watch"
                                            class="movie-status-icon">
                                    </button>
                                    <span class="d-block text-white mt-1 movie-status-label"
                                        data-status-label="plan_to_watch" style="font-size: 0.72rem; line-height: 1.15;">
                                        Plan to Watch
                                    </span>
                                </div>

                                <div class="col text-center">
                                    <button type="button"
                                        class="btn btn-outline-light btn-sm rounded-0 w-100 d-flex align-items-center justify-content-center movie-status-btn"
                                        data-status="watching" aria-label="Watching" title="Watching">
                                        <img src="{{ asset('images/watching.png') }}" alt="Watching"
                                            class="movie-status-icon">
                                    </button>
                                    <span class="d-block text-white mt-1 movie-status-label"
                                        data-status-label="watching" style="font-size: 0.72rem; line-height: 1.15;">
                                        Watching
                                    </span>
                                </div>

                                <div class="col text-center">
                                    <button type="button"
                                        class="btn btn-outline-light btn-sm rounded-0 w-100 d-flex align-items-center justify-content-center movie-status-btn"
                                        data-status="completed" aria-label="Completed" title="Completed">
                                        <img src="{{ asset('images/completed.png') }}" alt="Completed"
                                            class="movie-status-icon">
                                    </button>
                                    <span class="d-block text-white mt-1 movie-status-label"
                                        data-status-label="completed" style="font-size: 0.72rem; line-height: 1.15;">
                                        Completed
                                    </span>
                                </div>

                                <div class="col text-center">
                                    <button type="button"
                                        class="btn btn-outline-light btn-sm rounded-0 w-100 d-flex align-items-center justify-content-center movie-status-btn"
                                        data-status="dropped" aria-label="Dropped" title="Dropped">
                                        <img src="{{ asset('images/dropped.png') }}" alt="Dropped"
                                            class="movie-status-icon">
                                    </button>
                                    <span class="d-block text-white mt-1 movie-status-label" data-status-label="dropped"
                                        style="font-size: 0.72rem; line-height: 1.15;">
                                        Dropped
                                    </span>
                                </div>
                            </div>

                            <div id="rewatched-control"
                                class="d-none align-items-center justify-content-between border border-secondary px-3 py-1"
                                style="background-color: rgba(255, 255, 255, 0.05);">
                                <span class="small text-light">
                                    Rewatched: <strong id="rewatched-count">0</strong>
                                </span>
                                <div class="btn-group btn-group-sm" role="group" aria-label="Rewatched counter">
                                    <button type="button" id="rewatched-minus" class="btn btn-outline-light rounded-0 px-2"
                                        disabled>
                                        −
                                    </button>
                                    <button type="button" id="rewatched-plus" class="btn btn-outline-light rounded-0 px-2">
                                        +
                                    </button>
                                </div>
                            </div>

                            <button type="button" id="add-to-collection-btn"
                                class="btn btn-outline-light rounded-0 d-flex align-items-center justify-content-center gap-2">
                                <img src="{{ asset('images/add_to_collection.png') }}" alt=""
                                    id="add-to-collection-icon" class="movie-collection-icon">
                                <span id="add-to-collection-text">Add to Collection</span>
                            </button>

                            <div class="border border-secondary px-3 py-2"
                                style="background-color: rgba(255, 255, 255, 0.04);" id="movie-rate-box">
                                <div class="text-center mb-2">
                                    <span class="small text-white">Rate</span>
                                </div>

                                <div class="d-flex align-items-center justify-content-between" id="rate-stars" role="group"
                                    aria-label="Rate from 1 to 10">
                                    @for ($star = 1; $star <= 10; $star++)
                                        <button type="button" class="rate-star" data-rate-value="{{ $star }}"
                                            aria-label="Rate {{ $star }} out of 10" title="{{ $star }} / 10">
                                            <div class="rate-star-icon"></div>
                                        </button>
                                    @endfor
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-8 text-white">
                        <h1>{{ $movie->title }}</h1>
                        @if ($movie->original_title)
                            <p class="text-secondary">
                                Original title: {{ $movie->original_title }}
                            </p>
                        @endif
                        @if ($movie->tagline)
                            <p class="fst-italic text-secondary">
                                "{{ $movie->tagline }}"
                            </p>
                        @endif

                        <h4 class="mt-4">Overview</h4>
                        <p>
                            {{ $movie->overview ?: 'No description available.' }}
                        </p>
                        <hr class="border-secondary">

                        <div class="row g-3">
                            <div class="col-sm-6 d-flex flex-column gap-3">
                                <div>
                                    <strong>Release date</strong>
                                    <p class="mb-0">
                                        {{ $movie->release_date?->toDateString() ?: 'Unknown' }}
                                    </p>
                                </div>

                                <div>
                                    <strong>Runtime</strong>
                                    <p class="mb-0">
                                        @if ($movie->runtime_minutes)
                                            {{ intdiv($movie->runtime_minutes, 60) }} h
                                            {{ $movie->runtime_minutes % 60 }} min
                                        @else
                                            Unknown
                                        @endif
                                    </p>
                                </div>

                                <div>
                                    <strong>Budget</strong>
                                    <p class="mb-0">
                                        @if ($movie->budget)
                                            ${{ number_format($movie->budget) }}
                                        @else
                                            Unknown
                                        @endif
                                    </p>
                                </div>

                                <div>
                                    <strong>Production countries</strong>
                                    <p class="mb-0">
                                        {{ !empty($movie->production_countries)
        ? implode(', ', $movie->production_countries)
        : 'Unknown' }}
                                    </p>
                                </div>
                            </div>

                            <div class="col-sm-6 d-flex flex-column gap-3">
                                <div>
                                    <strong>TMDb Rating</strong>
                                    <p class="text-warning mb-0 d-flex align-items-center gap-1">
                                        <span class="rating-star-icon" aria-hidden="true"></span>
                                        <span>
                                            {{ $movie->tmdb_vote_average !== null
        ? number_format($movie->tmdb_vote_average, 1) . ' / 10'
        : 'N/A' }}
                                        </span>
                                    </p>
                                </div>

                                <div>
                                    <strong>CataFilm Rating</strong>
                                    <p class="text-warning mb-0 d-flex align-items-center gap-1">
                                        <span class="rating-star-icon" aria-hidden="true"></span>
                                        <span id="catafilm-rating-value">
                                            {{ $catafilmRating !== null
                                                ? number_format((float) $catafilmRating, 1) . ' / 10'
                                                : 'N/A' }}
                                        </span>
                                    </p>
                                </div>

                                <div>
                                    <strong>Status</strong>
                                    <p class="mb-0">{{ $movie->status ?: 'Unknown' }}</p>
                                </div>

                                <div>
                                    <strong>Original language</strong>
                                    <p class="mb-0">
                                        {{ strtoupper($movie->original_language ?? 'Unknown') }}
                                    </p>
                                </div>

                                <div>
                                    <strong>Revenue</strong>
                                    <p class="mb-0">
                                        @if ($movie->revenue)
                                            ${{ number_format($movie->revenue) }}
                                        @else
                                            Unknown
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="col-12 mt-3">
                                <strong>Genres:</strong>
                                <p class="mb-0">
                                    {{ $movie->genres->isNotEmpty()
                                        ? $movie->genres->pluck('name')->implode(', ')
                                        : 'Unknown' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="w-100 border border-white rounded-0 p-4 p-md-5 text-white mt-4"
                style="background-color: rgba(10, 15, 15, 0.75);">
                <h4 class="mb-3">{{ $userReview ? 'Edit your review' : 'Leave a review' }}</h4>

                @if (session('review_status'))
                    <div class="border border-white text-white rounded-0 small px-3 py-2 mb-3"
                        style="background-color: rgba(255, 255, 255, 0.08);">
                        {{ session('review_status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger rounded-0 small py-2 mb-3">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @auth
                    <form id="review-form" method="POST"
                        action="{{ $userReview ? route('reviews.update', $userReview) : route('movies.review.store', $movie->tmdb_id) }}">
                        @csrf
                        @if ($userReview)
                            @method('PATCH')
                        @endif

                        <div class="mb-3">
                            <textarea id="review-content" name="content" rows="4" maxlength="5000"
                                class="form-control bg-dark text-white border-secondary rounded-0"
                                placeholder="Write your thoughts about this movie..."
                                required>{{ old('content', $userReview?->content) }}</textarea>
                        </div>

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <div class="form-check user-select-none">
                                <input class="form-check-input rounded-0 bg-dark border-secondary shadow-none"
                                    style="cursor: pointer;" type="checkbox"
                                    id="review-spoilers" name="contains_spoilers" value="1"
                                    {{ old('contains_spoilers', $userReview?->contains_spoilers) ? 'checked' : '' }}>
                                <label class="form-check-label text-secondary small user-select-none"
                                    style="cursor: pointer;" for="review-spoilers">
                                    Contains spoilers
                                </label>
                            </div>

                            <div class="d-flex gap-2">
                                @if ($userReview)
                                    @can('delete', $userReview)
                                        <button type="submit" form="delete-review-form"
                                            class="btn btn-outline-danger rounded-0 px-3">
                                            Delete
                                        </button>
                                    @endcan
                                @endif
                                @if (!$userReview)
                                    <button type="submit" class="btn btn-outline-light rounded-0 px-4">
                                        Post Review
                                    </button>
                                @else
                                    @can('update', $userReview)
                                        <button type="submit" class="btn btn-outline-light rounded-0 px-4">
                                            Update Review
                                        </button>
                                    @endcan
                                @endif
                            </div>
                        </div>
                    </form>

                    @if ($userReview)
                        @can('delete', $userReview)
                            <form id="delete-review-form" method="POST"
                                action="{{ route('reviews.destroy', $userReview) }}" class="d-none">
                                @csrf
                                @method('DELETE')
                            </form>
                        @endcan
                    @endif
                @else
                    <p class="text-secondary mb-3">
                        You need to be logged in to leave a review.
                    </p>
                    <a href="{{ route('login') }}" class="btn btn-outline-light rounded-0 px-4">
                        Log In
                    </a>
                @endauth

                <hr class="border-secondary my-4">

                <div id="reviews-section" class="d-flex align-items-baseline justify-content-between mb-3">
                    <h4 class="mb-0">
                        Reviews <span id="reviews-count" class="text-white">({{ $reviews->count() }})</span>
                    </h4>
                </div>

                @if ($reviews->isEmpty())
                    <p id="reviews-empty" class="text-secondary mb-0">
                        No reviews yet.
                    </p>
                @else
                    <div id="reviews-list" class="d-grid gap-3">
                        @foreach ($reviews as $review)
                            @php
                                $authorRating = $reviewRatings->get($review->user_id);
                            @endphp
                            <div class="d-flex align-items-start gap-3">
                                <a href="{{ route('profile', $review->user->username) }}"
                                    class="text-decoration-none flex-shrink-0">
                                    <img src="{{ $review->user->image ?: asset('images/placeholder-pfp.png') }}"
                                        alt="{{ $review->user->username }}" width="88" height="88"
                                        class="rounded-circle object-fit-cover">
                                </a>

                                <div class="flex-grow-1 border border-secondary"
                                    style="background-color: rgba(255, 255, 255, 0.04); min-width: 0;">
                                    <div class="d-flex align-items-center justify-content-between gap-3 px-3 py-1 border-bottom border-secondary"
                                        style="background-color: rgba(255, 255, 255, 0.03);">
                                        <a href="{{ route('profile', $review->user->username) }}"
                                            class="text-decoration-none">
                                            <strong class="fs-6 text-white">{{ $review->user->username }}</strong>
                                        </a>

                                        <div class="d-flex align-items-center gap-3">
                                            @if ($review->contains_spoilers)
                                                <span class="badge bg-warning text-dark rounded-0">SPOILERS</span>
                                            @endif
                                            @if ($authorRating !== null)
                                                <span class="small text-warning d-flex align-items-center gap-1">
                                                    <span class="rating-star-icon" aria-hidden="true"></span>
                                                    <span>{{ $authorRating }} / 10</span>
                                                </span>
                                            @endif
                                            <span class="small text-white">
                                                {{ $review->created_at?->format('d.m.Y H:i') }}
                                            </span>
                                        </div>
                                    </div>

                                    <div class="p-3">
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
        </div>
    </div>

    <div id="collections-modal" class="collections-modal-backdrop d-none align-items-center justify-content-center"
        role="dialog" aria-modal="true" aria-labelledby="collections-modal-title">
        <div class="collections-modal-box border border-white rounded-0 p-4 text-white">
            <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                <div>
                    <h5 id="collections-modal-title" class="mb-1">Collections</h5>
                    <p class="small text-secondary mb-0">{{ $movie->title }}</p>
                </div>
                <button type="button" id="collections-modal-close"
                    class="btn btn-outline-light btn-sm border-0 rounded-0 px-2 py-0 fs-5 lh-1"
                    aria-label="Close">
                    ×
                </button>
            </div>

            <div id="collections-modal-error" class="alert alert-danger rounded-0 small py-2 mb-3 d-none"></div>

            <div id="collections-modal-list" class="d-grid gap-2 mb-3">
                @foreach ($userCollections as $collection)
                    @php
                        $isInCollection = in_array((int) $collection->id, $movieCollectionIds, true);
                    @endphp
                    <button type="button"
                        class="btn text-start border border-secondary rounded-0 p-2 px-3 text-white d-flex align-items-center justify-content-between gap-2 collection-item-btn {{ $isInCollection ? 'is-in-collection' : '' }}"
                        data-collection-id="{{ $collection->id }}">
                        <div class="d-flex align-items-center gap-2 text-truncate">
                            <span class="collection-check-mark fw-semibold" style="width: 16px;">
                                {{ $isInCollection ? '✓' : '+' }}
                            </span>
                            <span class="text-truncate">{{ $collection->name }}</span>
                        </div>
                        <span class="small text-secondary flex-shrink-0 collection-movie-count">
                            {{ $collection->movies_count }} {{ $collection->movies_count === 1 ? 'movie' : 'movies' }}
                        </span>
                    </button>
                @endforeach
            </div>

            <p id="collections-empty-msg" class="small text-secondary mb-3 {{ $userCollections->isNotEmpty() ? 'd-none' : '' }}">
                You don't have any collections yet. Create your first one below:
            </p>

            <div class="border-top border-secondary pt-3">
                <button type="button" id="toggle-create-collection-btn"
                    class="btn btn-outline-light btn-sm rounded-0 w-100 {{ $userCollections->isEmpty() ? 'd-none' : '' }}">
                    + Create New Collection
                </button>

                <form id="create-collection-form" class="{{ $userCollections->isEmpty() ? '' : 'd-none' }}">
                    <div class="mb-2">
                        <label for="new-collection-name" class="form-label small text-secondary mb-1">
                            Collection name
                        </label>
                        <input type="text" id="new-collection-name" name="name" maxlength="255"
                            class="form-control form-control-sm bg-dark text-white border-secondary rounded-0"
                            placeholder="e.g. Favorites, Sci-Fi Marathon" required>
                    </div>

                    <div class="mb-3">
                        <label for="new-collection-description" class="form-label small text-secondary mb-1">
                            Description (optional)
                        </label>
                        <textarea id="new-collection-description" name="description" rows="2" maxlength="1000"
                            class="form-control form-control-sm bg-dark text-white border-secondary rounded-0"
                            placeholder="Short description..."></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" id="create-collection-submit"
                            class="btn btn-light btn-sm rounded-0 px-3">
                            Create &amp; Add Movie
                        </button>
                        <button type="button" id="cancel-create-collection-btn"
                            class="btn btn-outline-secondary btn-sm rounded-0 px-3 {{ $userCollections->isEmpty() ? 'd-none' : '' }}">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @php
        $movieDetailsConfig = [
            'isAuthenticated' => auth()->check(),
            'loginUrl' => route('login'),
            'csrfToken' => csrf_token(),
            'apiMyMoviesUrl' => route('api.my-movies.index'),
            'movieInternalId' => $movie->id,
            'createCollectionUrl' => route('movies.collections.create', $movie->tmdb_id),
            'toggleCollectionUrlTemplate' => route('movies.collections.toggle', ['movieId' => $movie->tmdb_id, 'collection' => 0]),
            'entryId' => $userEntry?->id,
            'activeStatus' => $userEntry?->status,
            'rewatchedCount' => $userEntry?->rewatch_count ?? 0,
            'inCollection' => !empty($movieCollectionIds),
            'selectedRating' => $userEntry?->rating ?? 0,
        ];
    @endphp
    <script type="application/json" id="movie-details-config">@json($movieDetailsConfig)</script>
@endsection