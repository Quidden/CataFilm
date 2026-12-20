<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>CataFilm</title>
    @auth
        <meta name="api-token" content="{{ session('api_token') }}">
    @endauth
    <link rel="stylesheet" href="{{ mix('css/app.css') }}">
    <script src="{{ mix('js/app.js') }}" defer></script>

    <nav class="navbar navbar-expand-lg navbar-dark bg-1 fg-2 py-0 position-relative" style="z-index: 1030;">
        <div class="container align-items-stretch">
            <a class="navbar-brand d-flex align-items-center" href="{{ url('/') }}">
                <img src="{{ asset('images/CataFilm-logo.png') }}" alt="CataFilm" height="60" class="d-block">
            </a>

            <button class="navbar-toggler my-2" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse align-items-stretch" id="mainNav">
                <ul class="navbar-nav mx-auto align-items-stretch">
                    <li class="nav-item d-flex">
                        <a class="nav-link active" href="{{ url('/') }}">Home</a>
                    </li>
                    <li class="nav-item d-flex">
                        <a class="nav-link active" href="{{ url('/movies') }}">Movies</a>
                    </li>
                    <li class="nav-item d-flex">
                        <a class="nav-link active" href="{{ url('/members') }}">Members</a>
                    </li>
                </ul>

                <ul class="navbar-nav align-items-stretch">
                    @auth
                        <li class="nav-item dropdown d-flex">
                            <a class="nav-link active dropdown-toggle d-flex align-items-center gap-2" href="#"
                                id="profileDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <img src="{{ auth()->user()->image ?: asset('images/placeholder-pfp.png') }}" alt="Avatar"
                                    width="36" height="36"
                                    class="rounded-circle object-fit-cover">
                                <span>Profile</span>
                            </a>

                            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-dark rounded-0 border-secondary bg-1 mt-0 py-0 w-100"
                                style="min-width: 100%;"
                                aria-labelledby="profileDropdown">
                                <li>
                                    <a class="dropdown-item py-2" href="{{ route('profile', auth()->user()->username) }}">
                                        My Profile
                                    </a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider border-secondary my-0">
                                </li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                                        @csrf
                                        <button type="submit" class="dropdown-item py-2 text-danger">
                                            Log Out
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @else
                        <li class="nav-item d-flex">
                            <a class="nav-link active" href="{{ route('login') }}">Log In</a>
                        </li>
                        <li class="nav-item d-flex">
                            <a class="nav-link active" href="{{ route('register') }}">Register</a>
                        </li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

</head>

<body class="bg-dark">
    <img src="{{ asset('images/film-catalog.png') }}" alt="Background" class="side-bg half-transparent-left">
    <img src="{{ asset('images/film-catalog.png') }}" alt="Background" class="side-bg half-transparent-right">

    @yield('content')
</body>

</html>