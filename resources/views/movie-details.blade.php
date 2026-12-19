@extends('layouts.layout')
@section('content')

    <div class="container py-5">
        <a href="{{ route('movies.index') }}"
           class="btn btn-outline-light mb-4">
            ← Back to movies
        </a>
        @if ($movie->backdrop_path)
            <div class="mb-4 text-center">
                <img
                    src="https://image.tmdb.org/t/p/w1280{{ $movie->backdrop_path }}"
                    alt="{{ $movie->title }}"
                    class="img-fluid rounded"
                    style="width: 100%; max-width: 900px; height: auto;"
                >
            </div>
        @endif

        <div class="row g-4">
            <div class="col-md-4">
                @if ($movie->poster_path)
                    <img
                        src="https://image.tmdb.org/t/p/w500{{ $movie->poster_path }}"
                        alt="{{ $movie->title }}"
                        class="img-fluid rounded shadow"
                    >
                @else
                    <div class="bg-secondary text-white p-5 rounded">
                        No poster available
                    </div>
                @endif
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
                <hr>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <strong>Release date</strong>
                        <p>
                            {{ $movie->release_date?->toDateString() ?: 'Unknown' }}
                        </p>
                    </div>

                    <div class="col-sm-6">
                        <strong>Rating</strong>
                        <p class="text-warning">
                            ★
                            {{ $movie->tmdb_vote_average !== null
                                ? number_format($movie->tmdb_vote_average, 1) . ' / 10'
                                : 'N/A' }}
                        </p>
                    </div>

                    <div class="col-sm-6">
                        <strong>Runtime</strong>
                        <p>
                            @if ($movie->runtime_minutes)
                                {{ intdiv($movie->runtime_minutes, 60) }} h
                                {{ $movie->runtime_minutes % 60 }} min
                            @else
                                Unknown
                            @endif
                        </p>
                    </div>

                    <div class="col-sm-6">
                        <strong>Status</strong>
                        <p>{{ $movie->status ?: 'Unknown' }}</p>
                    </div>

                    <div class="col-sm-6">
                        <strong>Genres</strong>
                        <p>
                            {{ $movie->genres->isNotEmpty()
                                ? $movie->genres->pluck('name')->implode(', ')
                                : 'Unknown' }}
                        </p>
                    </div>

                    <div class="col-sm-6">
                        <strong>Original language</strong>
                        <p>
                            {{ strtoupper($movie->original_language ?? 'Unknown') }}
                        </p>
                    </div>

                    <div class="col-sm-6">
                        <strong>Budget</strong>
                        <p>
                            @if ($movie->budget)
                                ${{ number_format($movie->budget) }}
                            @else
                                Unknown
                            @endif
                        </p>
                    </div>

                    <div class="col-sm-6">
                        <strong>Revenue</strong>
                        <p>
                            @if ($movie->revenue)
                                ${{ number_format($movie->revenue) }}
                            @else
                                Unknown
                            @endif
                        </p>
                    </div>

                    <div class="col-12">
                        <strong>Production countries</strong>
                        <p>
                            {{ !empty($movie->production_countries)
                                ? implode(', ', $movie->production_countries)
                                : 'Unknown' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
