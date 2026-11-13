<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1F5E4A">
    <meta name="description" content="Kod Rahsia: two teams, one clue, a board of Malaysian words. Make a room, share the link and play with friends.">
    <title>Kod Rahsia{{ $code ? ' · '.$code : '' }}</title>
    <script>
        // Follow the site-wide theme choice if one was saved, else the system setting.
        (function () {
            try {
                var t = localStorage.getItem('fun-theme');
                if (t === 'dark' || t === 'light') document.documentElement.dataset.theme = t;
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..100,400..800&family=Bungee&display=swap" rel="stylesheet">
    @vite(['resources/css/kod-rahsia.css', 'resources/js/kod-rahsia/main.js'])
</head>
<body>
<div id="app" class="wrap"
     data-code="{{ $code }}"
     data-base="{{ route('kod-rahsia.index') }}"
     data-home="{{ route('home') }}">
    <noscript>Kod Rahsia needs JavaScript.</noscript>
</div>

<dialog id="help">
    <div class="help">
        <h2 id="helpTitle"></h2>
        <ol id="helpList"></ol>
        <button class="btn" id="helpClose" type="button" style="justify-self:start"></button>
    </div>
</dialog>
</body>
</html>
