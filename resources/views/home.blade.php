<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Projects by Izwan Salim: portfolio, API Detective, MLBB Draft and Tung Tung Tung Sahur.">
    <title>Izwan Salim · Projects</title>
    @include('partials.fun-head')
    @vite(['resources/css/app.css'])
</head>
{{-- Colours come from the fun pack's --fun-* variables, so they follow the Daylight / Night City toggle. --}}
<body class="min-h-screen bg-[var(--fun-bg)] font-sans text-[var(--fun-ink)] antialiased">
    <main class="mx-auto flex min-h-screen max-w-4xl flex-col px-5 py-10 sm:py-16">
        <nav class="flex items-center justify-between gap-4">
            <a href="{{ route('now') }}" class="text-sm font-medium text-[var(--fun-muted)] hover:text-[var(--fun-hot)]">What I'm doing now →</a>
            @include('partials.theme-toggle')
        </nav>

        <header class="mt-12 sm:mt-16">
            <p class="text-xs font-semibold tracking-[0.3em] text-[var(--fun-muted)] uppercase">Izwan Salim</p>
            <h1 class="mt-3 text-4xl font-semibold tracking-tight sm:text-5xl">Things I've built</h1>
            <p class="mt-4 max-w-xl text-lg text-[var(--fun-muted)]">Pick one to open it.</p>
        </header>

        <ul class="mt-12 grid gap-4 sm:grid-cols-2">
            @foreach ($projects as $project)
                <li>
                    <a href="{{ route($project['route']) }}"
                       class="group flex h-full flex-col rounded-2xl border border-[var(--fun-line)] bg-[var(--fun-surface)] p-6 transition hover:-translate-y-0.5 hover:border-[var(--accent)] focus-visible:outline-2 focus-visible:outline-offset-2"
                       style="--accent: {{ $project['accent'] }}; outline-color: var(--accent)">
                        <span class="flex items-center gap-2 text-xs font-semibold tracking-wider text-[var(--fun-muted)] uppercase">
                            <span class="size-2 rounded-full" style="background: var(--accent)"></span>
                            {{ $project['tag'] }}
                        </span>
                        <span class="mt-3 text-xl font-semibold">{{ $project['title'] }}</span>
                        <span class="mt-2 flex-1 text-[15px] leading-relaxed text-[var(--fun-muted)]">{{ $project['description'] }}</span>
                        <span class="mt-5 inline-flex items-center gap-1.5 font-mono text-sm text-[var(--fun-muted)] transition group-hover:text-[var(--accent)]">
                            {{ parse_url(route($project['route']), PHP_URL_PATH) }}
                            <svg class="size-4 transition group-hover:translate-x-0.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5"/></svg>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>

        <footer class="mt-auto flex flex-wrap items-center justify-between gap-3 pt-16 text-sm text-[var(--fun-muted)]">
            <span class="inline-flex items-center gap-2">© {{ now()->year }} Izwan Salim @include('partials.konami-hint')</span>
            @include('partials.deploy-badge')
        </footer>
    </main>

    @include('partials.fun-scripts')
</body>
</html>
