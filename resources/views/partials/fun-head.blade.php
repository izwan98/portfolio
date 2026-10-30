{{-- Put inside <head>, as early as possible (before your @vite line) --}}
<script>
    // Apply the saved theme before the page paints, to avoid a white flash
    (function () {
        var saved = null;
        try { saved = localStorage.getItem('fun-theme'); } catch (e) {}
        var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
        document.documentElement.classList.toggle('dark', dark);
        document.documentElement.dataset.theme = dark ? 'night' : 'day';
    })();
</script>
<meta name="fun-terminal" content="{{ route('terminal') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@400;600;700&family=JetBrains+Mono:wght@400;700&display=swap">
<link rel="stylesheet" href="{{ asset('fun/fun.css') }}?v={{ filemtime(public_path('fun/fun.css')) }}">
