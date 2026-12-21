@extends('layouts.layout')

@section('content')
    @php
        if (!isset($searchQuery)) {
            $searchQuery = trim((string) request()->query('q', ''));
        }

        if (!isset($searchResults)) {
            $searchResults = collect();
            if ($searchQuery !== '') {
                try {
                    $escapedQuery = str_replace(
                        ['!', '%', '_'],
                        ['!!', '!%', '!_'],
                        mb_strtolower($searchQuery)
                    );

                    $searchResults = \App\Models\User::query()
                        ->select(['id', 'username', 'bio', 'image', 'created_at'])
                        ->whereRaw("LOWER(username) LIKE ? ESCAPE '!'", ['%' . $escapedQuery . '%'])
                        ->withCount(['reviews', 'movieLists', 'customCollections'])
                        ->orderByRaw('LENGTH(username) asc')
                        ->orderBy('username')
                        ->take(40)
                        ->get();
                } catch (\Throwable $e) {
                    $searchResults = collect();
                }
            }
        }

        if (!isset($recommendedMembers)) {
            try {
                $recentReviewerRows = \Illuminate\Support\Facades\DB::table('reviews')
                    ->join('users', 'users.id', '=', 'reviews.user_id')
                    ->select(
                        'reviews.user_id',
                        \Illuminate\Support\Facades\DB::raw('MAX(reviews.created_at) as last_review_at')
                    )
                    ->groupBy('reviews.user_id')
                    ->orderByDesc('last_review_at')
                    ->limit(20)
                    ->get();

                $recentIds = $recentReviewerRows->pluck('user_id')->map(fn ($id) => (int) $id)->all();

                if (!empty($recentIds)) {
                    $usersById = \App\Models\User::query()
                        ->select(['id', 'username', 'bio', 'image', 'created_at'])
                        ->whereIn('id', $recentIds)
                        ->withCount(['reviews', 'movieLists', 'customCollections'])
                        ->get()
                        ->keyBy('id');

                    $recommendedMembers = collect($recentIds)
                        ->map(fn ($id) => $usersById->get($id))
                        ->filter()
                        ->values();
                } else {
                    $recommendedMembers = collect();
                }
            } catch (\Throwable $e) {
                $recommendedMembers = collect();
            }
        }

        $allMemberIds = $searchResults->pluck('id')
            ->merge($recommendedMembers->pluck('id'))
            ->unique()
            ->values();

        if (!isset($latestReviewsByUser)) {
            $latestReviewsByUser = collect();
            if ($allMemberIds->isNotEmpty()) {
                try {
                    $latestReviewRows = \Illuminate\Support\Facades\DB::table('reviews')
                        ->select(
                            'user_id',
                            \Illuminate\Support\Facades\DB::raw('MAX(id) as latest_id')
                        )
                        ->whereIn('user_id', $allMemberIds)
                        ->whereRaw(
                            'created_at = (SELECT MAX(r2.created_at) FROM reviews r2 WHERE r2.user_id = reviews.user_id)'
                        )
                        ->groupBy('user_id')
                        ->get();

                    $latestReviewIds = $latestReviewRows->pluck('latest_id')->filter()->all();

                    if (!empty($latestReviewIds)) {
                        $latestReviewsByUser = \App\Models\Review::query()
                            ->with('movie')
                            ->whereIn('id', $latestReviewIds)
                            ->whereHas('movie')
                            ->get()
                            ->keyBy('user_id');
                    }
                } catch (\Throwable $e) {
                    $latestReviewsByUser = collect();
                }
            }
        }

        if (!isset($latestReviewRatings)) {
            $latestReviewRatings = collect();
            if ($latestReviewsByUser->isNotEmpty()) {
                try {
                    $pairUserIds = $latestReviewsByUser->pluck('user_id')->unique()->values();
                    $pairMovieIds = $latestReviewsByUser->pluck('movie_id')->unique()->values();

                    $latestReviewRatings = \App\Models\UserMovieList::query()
                        ->whereIn('user_id', $pairUserIds)
                        ->whereIn('movie_id', $pairMovieIds)
                        ->whereNotNull('rating')
                        ->get(['user_id', 'movie_id', 'rating'])
                        ->mapWithKeys(fn ($row) => [$row->user_id . ':' . $row->movie_id => (int) $row->rating]);
                } catch (\Throwable $e) {
                    $latestReviewRatings = collect();
                }
            }
        }
    @endphp

    <div class="container main-center-block rounded-0 px-3 px-md-4 px-lg-5 py-4">
        <div class="mb-4 pb-3 border-bottom border-secondary">
            <h1 class="hero-title mb-2">Members</h1>
            <p class="text-secondary mb-0">
                Search community members by nickname or explore the latest reviewers across CataFilm.
            </p>
        </div>

        {{-- Search by nickname --}}
        <section class="members-search-panel border border-secondary p-3 p-md-4 mb-5"
            style="background-color: rgba(255, 255, 255, 0.04);">
            <form method="GET" action="{{ url('/members') }}" role="search" class="m-0">
                <label for="members-search-q" class="form-label small text-secondary mb-2">
                    Search by nickname
                </label>
                <div class="d-flex flex-column flex-sm-row gap-2">
                    <input
                        type="text"
                        id="members-search-q"
                        name="q"
                        value="{{ $searchQuery }}"
                        placeholder="Enter username..."
                        autocomplete="off"
                        class="form-control members-search-input rounded-0 bg-dark text-white border-secondary"
                    >
                    <div class="d-flex gap-2 flex-shrink-0">
                        <button type="submit" class="btn btn-grn rounded-0 px-4">
                            Search
                        </button>
                        @if ($searchQuery !== '')
                            <a href="{{ url('/members') }}" class="btn btn-outline-secondary text-light rounded-0 px-3 d-flex align-items-center">
                                Clear
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </section>

        {{-- Search results --}}
        @if ($searchQuery !== '')
            <section class="mb-5">
                <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-3">
                    <h2 class="home-section-title fs-3 mb-0">
                        Search results for "{{ $searchQuery }}"
                    </h2>
                    <span class="small text-secondary">
                        {{ $searchResults->count() }} {{ $searchResults->count() === 1 ? 'member' : 'members' }}
                    </span>
                </div>

                @if ($searchResults->isEmpty())
                    <div class="border border-secondary p-4 text-center text-secondary"
                        style="background-color: rgba(255, 255, 255, 0.03);">
                        <p class="mb-2">No users found with a nickname matching "{{ $searchQuery }}".</p>
                        <a href="{{ url('/members') }}" class="btn btn-outline-light btn-sm rounded-0 px-3">
                            Reset search
                        </a>
                    </div>
                @else
                    <div class="row row-cols-1 row-cols-lg-2 g-3">
                        @foreach ($searchResults as $member)
                            @php
                                $latestReview = $latestReviewsByUser->get($member->id);
                                $latestRating = $latestReview
                                    ? $latestReviewRatings->get($member->id . ':' . $latestReview->movie_id)
                                    : null;
                            @endphp
                            <div class="col">
                                <article class="member-card h-100 d-flex flex-column border border-secondary text-white"
                                    style="background-color: rgba(255, 255, 255, 0.04);">
                                    <div class="p-3 d-flex align-items-start gap-3">
                                        <a href="{{ route('profile', $member->username) }}" class="flex-shrink-0">
                                            <img
                                                src="{{ $member->image ?: asset('images/placeholder-pfp.png') }}"
                                                alt="{{ $member->username }}"
                                                width="60"
                                                height="60"
                                                class="member-avatar rounded-circle object-fit-cover border border-secondary"
                                                loading="lazy"
                                            >
                                        </a>

                                        <div class="flex-grow-1" style="min-width: 0;">
                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                                <a href="{{ route('profile', $member->username) }}"
                                                    class="text-decoration-none text-white fw-semibold fs-6 text-break"
                                                    style="overflow-wrap: anywhere;">
                                                    {{ $member->username }}
                                                </a>
                                                <a href="{{ route('profile', $member->username) }}"
                                                    class="btn btn-outline-light btn-sm rounded-0 py-0 px-2"
                                                    style="font-size: 0.78rem;">
                                                    Profile
                                                </a>
                                            </div>

                                            @if ($member->bio)
                                                <p class="small text-light mb-2 member-bio-excerpt text-break"
                                                    style="overflow-wrap: anywhere;">
                                                    {{ \Illuminate\Support\Str::limit($member->bio, 120) }}
                                                </p>
                                            @else
                                                <p class="small text-secondary mb-2">No bio yet.</p>
                                            @endif

                                            <div class="d-flex flex-wrap gap-3 small text-secondary">
                                                <span><strong class="text-white">{{ $member->reviews_count ?? 0 }}</strong> {{ ($member->reviews_count ?? 0) === 1 ? 'review' : 'reviews' }}</span>
                                                <span><strong class="text-white">{{ $member->movie_lists_count ?? 0 }}</strong> {{ ($member->movie_lists_count ?? 0) === 1 ? 'film' : 'films' }}</span>
                                                <span><strong class="text-white">{{ $member->custom_collections_count ?? 0 }}</strong> {{ ($member->custom_collections_count ?? 0) === 1 ? 'collection' : 'collections' }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    @if ($latestReview && $latestReview->movie)
                                        <div class="member-review-preview mt-auto p-3 py-2 d-flex align-items-start gap-2 border-top border-secondary"
                                            style="background-color: rgba(0, 0, 0, 0.25);">
                                            <a href="{{ route('movies.show', $latestReview->movie->tmdb_id) }}" class="flex-shrink-0">
                                                @if ($latestReview->movie->poster_path)
                                                    <img
                                                        src="https://image.tmdb.org/t/p/w300{{ $latestReview->movie->poster_path }}"
                                                        alt="{{ $latestReview->movie->title }}"
                                                        width="36"
                                                        height="54"
                                                        class="object-fit-cover border border-secondary d-block"
                                                        loading="lazy"
                                                    >
                                                @else
                                                    <div class="bg-secondary border border-secondary d-flex align-items-center justify-content-center text-white"
                                                        style="width: 36px; height: 54px; font-size: 0.65rem;">
                                                        N/A
                                                    </div>
                                                @endif
                                            </a>

                                            <div class="flex-grow-1" style="min-width: 0;">
                                                <div class="d-flex align-items-center justify-content-between gap-2 small mb-1">
                                                    <a href="{{ route('movies.show', $latestReview->movie->tmdb_id) }}"
                                                        class="text-decoration-none text-white fw-semibold text-truncate"
                                                        title="{{ $latestReview->movie->title }}">
                                                        {{ $latestReview->movie->title }}
                                                    </a>
                                                    @if ($latestRating !== null)
                                                        <span class="text-warning d-inline-flex align-items-center gap-1 flex-shrink-0">
                                                            <span class="rating-star-icon" aria-hidden="true"></span>
                                                            <span>{{ $latestRating }}/10</span>
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="small text-secondary member-review-excerpt">
                                                    @if ($latestReview->contains_spoilers)
                                                        <span class="badge bg-warning text-dark rounded-0 me-1">SPOILERS</span>
                                                        <span class="spoiler-text" role="button" tabindex="0" title="Click to reveal spoiler">{{ \Illuminate\Support\Str::limit($latestReview->content, 110) }}</span>
                                                    @else
                                                        {{ \Illuminate\Support\Str::limit($latestReview->content, 110) }}
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </article>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- Recommended users: last 20 commentators across all movies --}}
        <section>
            <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-3">
                <div>
                    <h2 class="home-section-title mb-1">Recommended users</h2>
                    <p class="small text-secondary mb-0">
                        Last 20 commentators across all movies
                    </p>
                </div>
                <span class="small text-secondary">
                    {{ $recommendedMembers->count() }} {{ $recommendedMembers->count() === 1 ? 'member' : 'members' }}
                </span>
            </div>

            @if ($recommendedMembers->isEmpty())
                <div class="border border-secondary p-4 text-center text-secondary"
                    style="background-color: rgba(255, 255, 255, 0.03);">
                    No commentators yet. Leave a review on any movie to appear here!
                </div>
            @else
                <div class="row row-cols-1 row-cols-lg-2 g-3">
                    @foreach ($recommendedMembers as $member)
                        @php
                            $latestReview = $latestReviewsByUser->get($member->id);
                            $latestRating = $latestReview
                                ? $latestReviewRatings->get($member->id . ':' . $latestReview->movie_id)
                                : null;
                        @endphp
                        <div class="col">
                            <article class="member-card h-100 d-flex flex-column border border-secondary text-white"
                                style="background-color: rgba(255, 255, 255, 0.04);">
                                <div class="p-3 d-flex align-items-start gap-3">
                                    <a href="{{ route('profile', $member->username) }}" class="flex-shrink-0">
                                        <img
                                            src="{{ $member->image ?: asset('images/placeholder-pfp.png') }}"
                                            alt="{{ $member->username }}"
                                            width="60"
                                            height="60"
                                            class="member-avatar rounded-circle object-fit-cover border border-secondary"
                                            loading="lazy"
                                        >
                                    </a>

                                    <div class="flex-grow-1" style="min-width: 0;">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                            <a href="{{ route('profile', $member->username) }}"
                                                class="text-decoration-none text-white fw-semibold fs-6 text-break"
                                                style="overflow-wrap: anywhere;">
                                                {{ $member->username }}
                                            </a>
                                            @if ($latestReview && $latestReview->created_at)
                                                <span class="small text-secondary flex-shrink-0"
                                                    title="{{ $latestReview->created_at->format('d.m.Y H:i') }}">
                                                    {{ $latestReview->created_at->diffForHumans() }}
                                                </span>
                                            @endif
                                        </div>

                                        @if ($member->bio)
                                            <p class="small text-light mb-2 member-bio-excerpt text-break"
                                                style="overflow-wrap: anywhere;">
                                                {{ \Illuminate\Support\Str::limit($member->bio, 120) }}
                                            </p>
                                        @else
                                            <p class="small text-secondary mb-2">No bio yet.</p>
                                        @endif

                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small text-secondary">
                                            <div class="d-flex flex-wrap gap-3">
                                                <span><strong class="text-white">{{ $member->reviews_count ?? 0 }}</strong> {{ ($member->reviews_count ?? 0) === 1 ? 'review' : 'reviews' }}</span>
                                                <span><strong class="text-white">{{ $member->movie_lists_count ?? 0 }}</strong> {{ ($member->movie_lists_count ?? 0) === 1 ? 'film' : 'films' }}</span>
                                                <span><strong class="text-white">{{ $member->custom_collections_count ?? 0 }}</strong> {{ ($member->custom_collections_count ?? 0) === 1 ? 'collection' : 'collections' }}</span>
                                            </div>
                                            <a href="{{ route('profile', $member->username) }}"
                                                class="text-white text-decoration-none small flex-shrink-0">
                                                View profile →
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                @if ($latestReview && $latestReview->movie)
                                    <div class="member-review-preview mt-auto p-3 py-2 d-flex align-items-start gap-2 border-top border-secondary"
                                        style="background-color: rgba(0, 0, 0, 0.25);">
                                        <a href="{{ route('movies.show', $latestReview->movie->tmdb_id) }}" class="flex-shrink-0">
                                            @if ($latestReview->movie->poster_path)
                                                <img
                                                    src="https://image.tmdb.org/t/p/w300{{ $latestReview->movie->poster_path }}"
                                                    alt="{{ $latestReview->movie->title }}"
                                                    width="36"
                                                    height="54"
                                                    class="object-fit-cover border border-secondary d-block"
                                                    loading="lazy"
                                                >
                                            @else
                                                <div class="bg-secondary border border-secondary d-flex align-items-center justify-content-center text-white"
                                                    style="width: 36px; height: 54px; font-size: 0.65rem;">
                                                    N/A
                                                </div>
                                            @endif
                                        </a>

                                        <div class="flex-grow-1" style="min-width: 0;">
                                            <div class="d-flex align-items-center justify-content-between gap-2 small mb-1">
                                                <a href="{{ route('movies.show', $latestReview->movie->tmdb_id) }}"
                                                    class="text-decoration-none text-white fw-semibold text-truncate"
                                                    title="{{ $latestReview->movie->title }}">
                                                    {{ $latestReview->movie->title }}
                                                </a>
                                                @if ($latestRating !== null)
                                                    <span class="text-warning d-inline-flex align-items-center gap-1 flex-shrink-0">
                                                        <span class="rating-star-icon" aria-hidden="true"></span>
                                                        <span>{{ $latestRating }}/10</span>
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="small text-secondary member-review-excerpt">
                                                @if ($latestReview->contains_spoilers)
                                                    <span class="badge bg-warning text-dark rounded-0 me-1">SPOILERS</span>
                                                    <span class="spoiler-text" role="button" tabindex="0" title="Click to reveal spoiler">{{ \Illuminate\Support\Str::limit($latestReview->content, 110) }}</span>
                                                @else
                                                    {{ \Illuminate\Support\Str::limit($latestReview->content, 110) }}
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </article>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
