@extends('layouts.layout')

@section('content')
    <img src="{{ asset('images/film-catalog.png') }}" alt="Background" class="side-bg half-transparent-left">
    <img src="{{ asset('images/film-catalog.png') }}" alt="Background" class="side-bg half-transparent-right">

    <div class="container main-center-block rounded-0">
        @guest
            <div class="text-center py-2 mb-4">
                <h1 class="hero-title mb-4"> Seems like you doesn't have an account. </h1>

                <a href="{{ url('/register') }}" class="btn btn-grn">
                    Sign Up
                </a>
            </div>
        @endguest

        <div class="block-1">"Latest films added" slider list here.</div>
        <div class="block-2">"Best films of the month" slider list here.</div>
        <div class="block-3">"Last reviews" slider list here.</div>
    </div>
@endsection