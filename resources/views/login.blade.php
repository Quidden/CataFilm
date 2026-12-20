@extends('layouts.layout')

@section('content')
    <div class="container d-flex flex-column justify-content-center align-items-center login-wrapper">

        <p class="login-line text-center mb-4">
            Memories, collections, reviews and much more all in one place!
        </p>

        <div class="login-card rounded-2">
            <h2 class="text-center mb-4">Log In</h2>

            <form method="POST" action="{{ route('login') }}">
                @csrf

                @if ($errors->any())
                    <div class="alert alert-danger rounded-0 small py-2 mb-3">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="mb-3">
                    <label for="login" class="form-label">Username or Email</label>
                    <input type="text" class="form-control login-input @error('login') is-invalid @enderror" id="login"
                        name="login" value="{{ old('login') }}" required>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control login-input @error('password') is-invalid @enderror"
                        id="password" name="password" required>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input bg-dark border-secondary" type="checkbox" id="remember"
                        name="remember" {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label" for="remember">Remember me</label>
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