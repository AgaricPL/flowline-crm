<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'FlowLine')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter-variable:400,500,600" rel="stylesheet">
    @vite(['resources/css/canvas.css'])
    @yield('scripts')
</head>
<body class="canvas-body">
    @php
        $nav = [
            [
                'label' => 'Dashboard',
                'href' => route('filament.admin.pages.dashboard'),
                'active' => request()->is('admin'),
            ],
            [
                'label' => 'Customers',
                'open' => request()->is('admin/customers', 'admin/customers/*', 'timeline', 'timeline/*'),
                'children' => [
                    [
                        'label' => 'Customers',
                        'href' => route('filament.admin.resources.customers.index'),
                        'active' => request()->is('admin/customers', 'admin/customers/*'),
                    ],
                    [
                        'label' => 'Timeline',
                        'href' => route('timeline.index'),
                        'active' => request()->is('timeline', 'timeline/*'),
                    ],
                ],
            ],
            [
                'label' => 'Interactions',
                'href' => route('filament.admin.resources.interactions.index'),
                'active' => request()->is('admin/interactions', 'admin/interactions/*'),
            ],
            [
                'label' => 'Diagrams',
                'href' => route('processes.index'),
                'active' => request()->is('processes', 'processes/*'),
            ],
        ];
    @endphp
    <div class="app-shell">
        <aside class="app-side">
            <button type="button" class="app-side__toggle" data-menu-toggle aria-expanded="true">Hide menu</button>
            <a class="app-side__brand" href="{{ route('filament.admin.pages.dashboard') }}">FlowLine</a>
            <nav class="app-side__nav" aria-label="Sections">
                @include('layouts.nav', ['nav' => $nav])
            </nav>
            <div class="app-side__foot">
                <p class="app-side__user">{{ auth()->user()->name }}</p>
                <form method="POST" action="{{ route('filament.admin.auth.logout') }}">
                    @csrf
                    <button type="submit">Log out</button>
                </form>
            </div>
        </aside>
        <div class="app-main">
            <nav class="app-topnav" aria-label="Sections">
                @include('layouts.nav', ['nav' => $nav])
            </nav>
            <main class="canvas-main">
                @yield('content')
            </main>
        </div>
    </div>
    <script>
        (() => {
            const shell = document.querySelector('.app-shell');
            const button = document.querySelector('[data-menu-toggle]');
            const key = 'flowline-menu';

            if (!shell || !button) {
                return;
            }

            const paint = () => {
                const closed = shell.classList.contains('is-menu-closed');
                button.setAttribute('aria-expanded', closed ? 'false' : 'true');
                button.setAttribute('aria-label', closed ? 'Show menu' : 'Hide menu');
                button.textContent = closed ? 'Menu' : 'Hide';
            };

            try {
                if (sessionStorage.getItem(key) === 'closed') {
                    shell.classList.add('is-menu-closed');
                }
            } catch (error) {
                // Private browsing can block storage; the menu stays open.
            }

            paint();
            button.addEventListener('click', () => {
                shell.classList.toggle('is-menu-closed');

                try {
                    sessionStorage.setItem(key, shell.classList.contains('is-menu-closed') ? 'closed' : 'open');
                } catch (error) {
                    // Keep the toggle working when storage is blocked.
                }

                paint();
            });
        })();
    </script>
</body>
</html>
