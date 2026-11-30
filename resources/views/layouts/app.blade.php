<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Help centre') · Instawebs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <script src="{{ asset('js/tutorials.js') }}" defer></script>
    @stack('scripts')
</head>
<body>
<a class="visually-hidden-focusable skip-link" href="#main">Skip to content</a>
<header class="bg-white border-bottom">
    <nav class="container py-3 d-flex flex-wrap align-items-center justify-content-between gap-3" aria-label="Main navigation">
        <a class="brand text-decoration-none" href="{{ route('help.index') }}">Instawebs <span class="text-secondary fw-normal">/ Help centre</span></a>
        <div class="d-flex align-items-center gap-3">
            @auth
                <a href="{{ route('help.index') }}" class="nav-link">Browse help</a>
                <a href="{{ route('admin.tutorials.index') }}" class="nav-link">Manage tutorials</a>
                <form action="{{ route('logout') }}" method="post">@csrf<button class="btn btn-outline-secondary btn-sm">Sign out</button></form>
            @else
                <a href="{{ route('login') }}" class="nav-link">Admin login</a>
            @endauth
        </div>
    </nav>
</header>
<main id="main" class="container py-4 py-md-5">
    @if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <p class="fw-semibold mb-1">Please check the following:</p>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>
<footer class="container border-top py-4 mt-4 text-secondary small">
    Instawebs help centre · Practical guides, one step at a time.
</footer>
</body>
</html>
