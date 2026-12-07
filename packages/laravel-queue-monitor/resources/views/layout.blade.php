<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Failures') · Nightshift</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="topbar">
    <div class="wrap">
        <a class="brand" href="{{ route('queue-monitor.index') }}">
            <strong>Nightshift</strong>
            <span>Queue monitor</span>
        </a>
        <nav class="top">
            <a href="{{ route('queue-monitor.index') }}" class="{{ request()->routeIs('queue-monitor.index') ? 'on' : '' }}">Failures</a>
            <a href="{{ route('queue-monitor.index', ['state' => 'open']) }}">Open only</a>
            <form method="post" action="{{ route('queue-monitor.prune') }}">
                @csrf
                <button class="linkish" type="submit">Prune old</button>
            </form>
        </nav>
    </div>
</header>

<main class="wrap page">
    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="flash flash-error">{{ session('error') }}</div>
    @endif

    @yield('content')
</main>

<footer class="wrap foot">
    <span>Nightshift · a demo of mostafawebdev/laravel-queue-monitor</span>
    <span>Every job, queue and exception on this page is invented.</span>
</footer>
</body>
</html>
