@extends('layouts.layout')
@section('content')

    <img src="{{ asset('images/film-catalog.png') }}" alt="Background" class="side-bg half-transparent-left">
    <img src="{{ asset('images/film-catalog.png') }}" alt="Background" class="side-bg half-transparent-right">
    <div class="container-fluid px-3 px-lg-4 px-xl-5">
        <div class="row g-4 align-items-start">
            <!-- Search, sorting, filters, genres sidebar -->
            <aside class="col-12 col-lg-3 col-xl-2 pt-4 sticky-lg-top" style="top: 1.5rem; z-index: 1;">
                <div class="card text-white border-secondary rounded-0" style="background-color: rgba(10, 15, 15, 0.75); max-height: calc(100vh - 3rem); overflow-y: auto;">
                    <div class="card-body">
                        <h5 class="card-title text-white mb-3">Filters &amp; Sort</h5>

                        <form method="GET" action="{{ route('movies.index') }}" class="d-flex flex-column gap-3">
                            @if ($selectedGenre)
                                <input type="hidden" name="genre" value="{{ $selectedGenre }}">
                            @endif

                            <div>
                                <label for="q" class="form-label text-secondary small mb-1">Search by title</label>
                                <input
                                    type="text"
                                    id="q"
                                    name="q"
                                    value="{{ $searchQuery }}"
                                    placeholder="e.g. Inception"
                                    class="form-control form-control-sm bg-dark text-white border-secondary"
                                >
                            </div>

                            <div>
                                <label for="sort" class="form-label text-secondary small mb-1">Sort by</label>
                                <select
                                    id="sort"
                                    name="sort"
                                    class="form-select form-select-sm bg-dark text-white border-secondary"
                                >
                                    <option value="popularity.desc" {{ $sort === 'popularity.desc' ? 'selected' : '' }}>
                                        Most Popular
                                    </option>
                                    <option value="vote_average.desc" {{ $sort === 'vote_average.desc' ? 'selected' : '' }}>
                                        Rating (DESC)
                                    </option>
                                    <option value="vote_average.asc" {{ $sort === 'vote_average.asc' ? 'selected' : '' }}>
                                        Rating (ASC)
                                    </option>
                                    <option value="primary_release_date.desc" {{ $sort === 'primary_release_date.desc' ? 'selected' : '' }}>
                                        Release Year (DESC)
                                    </option>
                                    <option value="primary_release_date.asc" {{ $sort === 'primary_release_date.asc' ? 'selected' : '' }}>
                                        Release Year (ASC)
                                    </option>
                                </select>
                            </div>

                            <div>
                                <div class="form-label text-secondary small mb-1">Release year</div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label for="year_from" class="form-label text-secondary mb-1 d-block" style="font-size: 0.75rem;">From</label>
                                        <select
                                            id="year_from"
                                            name="year_from"
                                            class="form-select form-select-sm bg-dark text-white border-secondary"
                                        >
                                            <option value="">Any</option>
                                            @foreach ($yearOptions as $yearOption)
                                                <option value="{{ $yearOption }}" {{ $yearFrom === $yearOption ? 'selected' : '' }}>
                                                    {{ $yearOption }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label for="year_to" class="form-label text-secondary mb-1 d-block" style="font-size: 0.75rem;">To</label>
                                        <select
                                            id="year_to"
                                            name="year_to"
                                            class="form-select form-select-sm bg-dark text-white border-secondary"
                                        >
                                            <option value="">Any</option>
                                            @foreach ($yearOptions as $yearOption)
                                                <option value="{{ $yearOption }}" {{ $yearTo === $yearOption ? 'selected' : '' }}>
                                                    {{ $yearOption }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <div class="form-label text-secondary small mb-1">Rating</div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label for="rating_from" class="form-label text-secondary mb-1 d-block" style="font-size: 0.75rem;">From</label>
                                        <select
                                            id="rating_from"
                                            name="rating_from"
                                            class="form-select form-select-sm bg-dark text-white border-secondary"
                                        >
                                            <option value="">Any</option>
                                            @foreach ($ratingOptions as $ratingOption)
                                                <option value="{{ $ratingOption }}" {{ $ratingFrom !== null && (float) $ratingFrom === (float) $ratingOption ? 'selected' : '' }}>
                                                    {{ $ratingOption }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label for="rating_to" class="form-label text-secondary mb-1 d-block" style="font-size: 0.75rem;">To</label>
                                        <select
                                            id="rating_to"
                                            name="rating_to"
                                            class="form-select form-select-sm bg-dark text-white border-secondary"
                                        >
                                            <option value="">Any</option>
                                            @foreach ($ratingOptions as $ratingOption)
                                                <option value="{{ $ratingOption }}" {{ $ratingTo !== null && (float) $ratingTo === (float) $ratingOption ? 'selected' : '' }}>
                                                    {{ $ratingOption }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary btn-sm w-100">Apply</button>
                                @if ($selectedGenre || $searchQuery !== '' || $yearFrom || $yearTo || $ratingFrom !== null || $ratingTo !== null || $sort !== 'popularity.desc')
                                    <a href="{{ route('movies.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                                @endif
                            </div>
                        </form>

                        <hr class="border-secondary my-4">

                        <h5 class="card-title text-white mb-3">Genres</h5>

                        <div class="row row-cols-2 g-1">
                            <div class="col">
                                <a
                                    href="{{ route('movies.index', array_filter([
                                        'sort' => $sort !== 'popularity.desc' ? $sort : null,
                                        'year_from' => $yearFrom,
                                        'year_to' => $yearTo,
                                        'rating_from' => $ratingFrom,
                                        'rating_to' => $ratingTo,
                                    ], fn ($value) => $value !== null && $value !== '')) }}"
                                    class="btn btn-sm w-100 text-start text-truncate {{ !$selectedGenre && $searchQuery === '' ? 'btn-light text-dark fw-semibold' : 'btn-outline-secondary text-light border-0' }}"
                                    title="All Genres"
                                >
                                    All Genres
                                </a>
                            </div>

                            @foreach ($genres as $genre)
                                <div class="col">
                                    <a
                                        href="{{ route('movies.index', array_filter([
                                            'genre' => $genre['tmdb_id'],
                                            'sort' => $sort !== 'popularity.desc' ? $sort : null,
                                            'year_from' => $yearFrom,
                                            'year_to' => $yearTo,
                                            'rating_from' => $ratingFrom,
                                            'rating_to' => $ratingTo,
                                        ], fn ($value) => $value !== null && $value !== '')) }}"
                                        class="btn btn-sm w-100 text-start text-truncate {{ $selectedGenre === $genre['tmdb_id'] && $searchQuery === '' ? 'btn-light text-dark fw-semibold' : 'btn-outline-secondary text-light border-0' }}"
                                        title="{{ $genre['name'] }}"
                                    >
                                        {{ $genre['name'] }}
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </aside>

            {{-- Main content --}}
            <div class="col-12 col-lg-9 col-xl-8">
                <div class="main-center-block movies-film-block rounded-0 mx-auto">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="text-white mb-2">
                            @if ($searchQuery !== '')
                                Search results for "{{ $searchQuery }}"
                            @elseif ($selectedGenreName)
                                {{ $selectedGenreName }} Movies
                            @else
                                Popular Movies
                            @endif
                        </h1>
                    </div>
                </div>

                <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-5 g-3">
                    @forelse ($movies as $movie)
                        <div class="col">
                            <a
                                href="{{ route('movies.show', $movie['tmdb_id']) }}"
                                class="text-decoration-none"
                            >

                                <div class="card h-100 bg-dark text-white border-secondary rounded-0 movie-card">
                                    @if ($movie['poster_path'])
                                        <img
                                            src="https://image.tmdb.org/t/p/w500{{ $movie['poster_path'] }}"
                                            class="card-img-top rounded-0"
                                            alt="{{ $movie['title'] }}"
                                            loading="lazy"
                                            style="height: 270px; object-fit: cover;"
                                        >
                                    @else
                                        <div
                                            class="d-flex align-items-center justify-content-center bg-secondary rounded-0"
                                            style="height: 270px;"
                                        >
                                            <span class="small">No poster available</span>
                                        </div>
                                    @endif

                                    <div class="card-body p-3 d-flex flex-column">
                                        <h6 class="card-title text-white mb-1">
                                            {{ $movie['title'] }}
                                        </h6>
                                        <p class="text-secondary small mb-1">
                                            {{ $movie['release_date'] ?: 'Release date unknown' }}
                                        </p>
                                        <p class="text-warning small mb-0 mt-auto">
                                            ★
                                            {{ $movie['tmdb_vote_average'] !== null
                                                ? number_format($movie['tmdb_vote_average'], 1) . ' / 10'
                                                : 'N/A' }}
                                        </p>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @empty

                        <div class="col-12 w-100 text-center text-white py-5">
                            <h4>No movies found.</h4>
                            <p class="text-secondary">
                                Try changing the genre, search query, or filters.
                            </p>
                        </div>
                    @endforelse
                </div>

                @if ($totalPages > 1)
                    <div class="d-flex justify-content-between align-items-center mt-5">
                        @if ($currentPage > 1)
                            <a
                                href="{{ route('movies.index', array_merge(request()->query(), ['page' => $currentPage - 1])) }}"
                                class="btn btn-outline-light"
                            >
                                ← Previous
                            </a>
                        @else
                            <span class="btn btn-outline-secondary disabled">← Previous</span>
                        @endif

                        <span class="text-secondary">
                            Page {{ $currentPage }} of {{ $totalPages }}
                        </span>

                        @if ($currentPage < $totalPages)
                            <a
                                href="{{ route('movies.index', array_merge(request()->query(), ['page' => $currentPage + 1])) }}"
                                class="btn btn-outline-light"
                            >
                                Next →
                            </a>
                        @else
                            <span class="btn btn-outline-secondary disabled">Next →</span>
                        @endif
                    </div>
                @endif
                </div>
            </div>
        </div>
    </div>
@endsection
