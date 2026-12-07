<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Flags') · Switchboard</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="topbar">
    <div class="wrap">
        <a class="brand" href="{{ route('feature-flags.index') }}">
            <strong>Switchboard</strong>
            <span>Feature flags</span>
        </a>
        <nav class="top">
            <a href="{{ route('feature-flags.index') }}" class="{{ request()->routeIs('feature-flags.*') ? 'on' : '' }}">Flags</a>
            <span class="subtle">cache: {{ config('feature-flags.cache.key') }}</span>
        </nav>
    </div>
</header>

<main class="wrap page">
    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif
    @yield('content')
</main>

<footer class="wrap foot">
    <span>Switchboard · a demo of mostafawebdev/laravel-feature-flags</span>
    <span>Every flag here belongs to an invented shop.</span>
</footer>
</body>
</html>
