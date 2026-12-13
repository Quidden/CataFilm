@extends('layouts.layout')

@section('content')
    <img src="{{ asset('images/film-catalog.png') }}" alt="Background" class="side-bg half-transparent-left">
    <img src="{{ asset('images/film-catalog.png') }}" alt="Background" class="side-bg half-transparent-right">

    <div class="container d-flex flex-column justify-content-center align-items-center login-wrapper">

        <p class="login-line text-center mb-4">
            Memories, collections, reviews and much more all in one place!
        </p>

        <div class="login-card rounded-2">
            <h2 class="text-center mb-4">Log In</h2>

            <form method="POST" action="{{ url('/login') }}">
                @csrf

                <div class="mb-3">
                    <label for="login" class="form-label">Username or Email</label>
                    <input type="text" class="form-control login-input" id="login" name="login" required>
                </div>

                <div class="mb-5">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control login-input" id="password" name="password" required>
                </div>

                <button type="submit" class="btn btn-light w-100 fw-semibold py-2">Log In</button>
            </form>

            <p class="text-center mt-4 mb-0 login-footer-text">
                Don't have an account?
                <a href="{{ url('/register') }}" class="login-link">Sign Up</a>
            </p>
        </div>
    </div>
@endsection