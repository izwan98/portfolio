<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Izwan Salim')</title>
    @hasSection('description')<meta name="description" content="@yield('description')">@endif
    @include('partials.fun-head')
</head>
<body class="fun-page @yield('body_class')">
    @hasSection('bare')
        @yield('content')
    @else
        <div class="fun-shell">
            <header class="fun-topbar">
                <a href="{{ url('/') }}" class="fun-home">izwansalim.com</a>
                @include('partials.theme-toggle')
            </header>

            <main>
                @yield('content')
            </main>

            <footer class="fun-footer">
                @include('partials.deploy-badge')
            </footer>
        </div>
    @endif

    @include('partials.fun-scripts')
</body>
</html>
