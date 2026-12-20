@extends('layouts.layout')

@section('content')
    <div class="container d-flex flex-column justify-content-center align-items-center login-wrapper">

        <p class="login-line text-center mb-4">
            Memories, collections, reviews and much more all in one place!
        </p>

        <div class="login-card rounded-2">
            <h2 class="text-center mb-4">Sign Up</h2>

            <form method="POST" action="{{ route('register') }}">
                @csrf

                @if ($errors->any())
                    <div class="alert alert-danger rounded-0 small py-2 mb-3">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control login-input @error('username') is-invalid @enderror"
                        id="username" name="username" value="{{ old('username') }}" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control login-input @error('email') is-invalid @enderror"
                        id="email" name="email" value="{{ old('email') }}" required>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control login-input @error('password') is-invalid @enderror"
                        id="password" name="password" required>
                </div>

                <div class="mb-5">
                    <label for="password_confirmation" class="form-label">Confirm Password</label>
                    <input type="password" class="form-control login-input" id="password_confirmation"
                        name="password_confirmation" required>
                </div>

                <button type="submit" class="btn btn-light w-100 fw-semibold py-2">Sign Up</button>
            </form>

            <p class="text-center mt-4 mb-0 login-footer-text">
                Already have an account?
                <a href="{{ url('/login') }}" class="login-link">Log In</a>
            </p>
        </div>
    </div>
@endsection