<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Ask The Team')</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <script src="https://unpkg.com/htmx.org@2.0.4" defer></script>
    @stack('head')
    <style>
        .navbar-brand { font-weight: 700; letter-spacing: -0.5px; }
        .htmx-indicator { display: none; }
        .htmx-request .htmx-indicator { display: inline-block; }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark bg-dark" style="height:56px;">
        <div class="container-fluid px-3">
            <a class="navbar-brand" href="{{ route('home') }}">Ask The Team</a>
        </div>
    </nav>

    @hasSection('console')
        @yield('console')
    @else
        <main class="container py-5">
            @yield('content')
        </main>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
