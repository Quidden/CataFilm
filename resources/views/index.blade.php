@extends('layouts.layout')

@section('content')
    <div class="container main-center-block rounded-0">
        @auth
            <div class="text-center py-2 mb-4">
                <h1 class="hero-title mb-0 text-break" style="overflow-wrap: anywhere;">
                    Welcome back, {{ auth()->user()->username }}!
                </h1>
            </div>
        @else
            <div class="text-center py-2 mb-4">
                <h1 class="hero-title mb-4"> Seems like you doesn't have an account. </h1>

                <a href="{{ url('/register') }}" class="btn btn-grn">
                    Sign Up
                </a>
            </div>
        @endauth

        <div class="block-1">"Popular on TMDb" slider list here.</div>
        <div class="block-2">"Upcoming movies" slider list here.</div>
        <div class="block-3">"Last reviews" slider list here.</div>
    </div>
@endsection