<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f6f4ef">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'House Ledger')</title>
    @vite(['resources/css/house-ledger.css', 'resources/js/house-ledger/main.js'])
</head>
<body class="min-h-screen bg-paper font-sans text-ink antialiased">
    <div class="mx-auto w-full max-w-md px-4 pt-4 {{ auth('ledger')->check() ? 'pb-28' : 'pb-16' }}">
        @yield('content')
    </div>

    @auth('ledger')
        <nav aria-label="Main" class="fixed inset-x-0 bottom-0 border-t border-ink/10 bg-paper pb-[env(safe-area-inset-bottom)]">
            <div class="mx-auto grid max-w-md grid-cols-3">
                @foreach ([
                    ['house-ledger.month.show', 'house-ledger.month.*', 'Month', 'M4 5h12v11H4zM4 8.5h12M7 3v3M13 3v3'],
                    ['house-ledger.review', 'house-ledger.review*', 'Review', 'M4 16V10M8 16V5M12 16V8M16 16V12'],
                    ['house-ledger.settings', 'house-ledger.settings', 'Settings', 'M3 6h8M15 6h2M3 14h2M9 14h8M13 4v4M7 12v4'],
                ] as [$route, $pattern, $label, $path])
                    <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif
                       class="flex h-14 flex-col items-center justify-center gap-0.5 text-xs text-ink/60 active:bg-ink/5 aria-[current=page]:font-semibold aria-[current=page]:text-ink">
                        <svg viewBox="0 0 20 20" class="size-5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </nav>
    @endauth
</body>
</html>
