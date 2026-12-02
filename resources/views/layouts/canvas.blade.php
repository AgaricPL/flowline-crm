<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    @vite(['resources/css/canvas.css'])
    @yield('scripts')
</head>
<body class="canvas-body">
    <header class="canvas-bar">
        <a class="canvas-bar__brand" href="{{ url('/') }}">{{ config('app.name') }}</a>
        <nav class="canvas-bar__nav">
            <a href="{{ url('/admin/customers') }}">Customers</a>
            <a href="{{ url('/processes') }}">Processes</a>
        </nav>
        <span class="canvas-bar__user">{{ auth()->user()->name }}</span>
        <form method="POST" action="{{ route('filament.admin.auth.logout') }}">
            @csrf
            <button type="submit">Log out</button>
        </form>
    </header>
    <main class="canvas-main">
        @yield('content')
    </main>
</body>
</html>
