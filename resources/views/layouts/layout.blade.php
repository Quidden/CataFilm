<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>CataFilm</title>
    <link rel="stylesheet" href="{{ mix('css/app.css') }}">
    <script src="{{ mix('js/app.js') }}" defer></script>

    <nav class="navbar navbar-expand-lg navbar-dark bg-1 fg-2 py-0">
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

                <!-- If isLogged is false then show login and register link (To do)-->
                <div class="navbar-nav align-items-stretch">
                    <a class="nav-link active d-flex align-items-center gap-2" href="{{ url('/profile') }}">
                        <img src="{{ asset('images/placeholder-pfp.png') }}" alt="Avatar" width="36" height="36"
                            class="rounded-circle object-fit-cover border border-secondary">
                        <span>Profile</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

</head>

<body class="bg-dark">
    @yield('content')
</body>

</html>