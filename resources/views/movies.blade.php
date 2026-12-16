@extends('layouts.layout')
@section('content')

    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div>
                <h1 class="text-white mb-2">Popular Movies</h1>
                <p class="text-secondary mb-0">
                    Discover the most popular movies right now.
                </p>
            </div>
        </div>

        <div class="row g-4">
            @forelse ($movies as $movie)
                <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <a
                        href="{{ route('movies.show', $movie['tmdb_id']) }}"
                        class="text-decoration-none"
                    >

                        <div class="card h-100 bg-dark text-white border-secondary movie-card">
                            @if ($movie['poster_path'])
                                <img
                                    src="https://image.tmdb.org/t/p/w500{{ $movie['poster_path'] }}"
                                    class="card-img-top"
                                    alt="{{ $movie['title'] }}"
                                    loading="lazy"
                                    style="height: 380px; object-fit: cover;"
                                >
                            @else
                                <div
                                    class="d-flex align-items-center justify-content-center bg-secondary"
                                    style="height: 380px;"
                                >
                                    <span>No poster available</span>
                                </div>
                            @endif

                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title text-white">
                                    {{ $movie['title'] }}
                                </h5>
                                <p class="text-secondary mb-2">
                                    {{ $movie['release_date'] ?: 'Release date unknown' }}
                                </p>
                                <p class="text-warning mb-3">
                                    ★
                                    {{ $movie['vote_average'] !== null
                                        ? number_format($movie['vote_average'], 1) . ' / 10'
                                        : 'N/A' }}
                                </p>
                                <p class="card-text text-light">
                                    {{ \Illuminate\Support\Str::limit(
                                        $movie['overview'] ?? 'No description available.',
                                        120
                                    ) }}
                                </p>
                                <span class="text-info mt-auto">
                                View details →
                            </span>
                            </div>
                        </div>
                    </a>
                </div>
            @empty

                <div class="col-12 text-center text-white">
                    <h4>No popular movies found.</h4>
                    <p class="text-secondary">
                        Please try again later.
                    </p>
                </div>
            @endforelse
        </div>
    </div>
@endsection
