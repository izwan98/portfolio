@extends('layouts.fun')

@section('title', 'terminal · izwansalim.com')
@section('bare', true)
@section('body_class', 'fun-term-page')

@section('content')
@inject('deploy', 'App\Support\DeployInfo')
@php
    // ✏️ EDIT ME: your public contact links
    $contact = [
        'email'    => 'mohdizwansalim@gmail.com',
        'github'   => 'https://github.com/izwan98',
        'linkedin' => 'https://www.linkedin.com/in/izwansalim98',
    ];

    $termData = [
        'home'     => url('/'),
        'now'      => route('now'),
        'contact'  => $contact,
        'deploy'   => $deploy->exists()
            ? ['sha' => $deploy->sha(), 'ago' => $deploy->ago(), 'friday' => $deploy->onFriday()]
            : null,
    ];
@endphp

<div class="fun-term" id="term">
    <div class="fun-term__out" id="out" aria-live="polite"></div>
    <form id="form" autocomplete="off">
        <label for="cmd" class="fun-term__prompt">guest@izwansalim:~$</label>
        <input id="cmd" name="cmd" type="text" spellcheck="false" autocapitalize="off" autofocus
               aria-label="Type a command, or help for a list">
    </form>
</div>

<script>
(function () {
    'use strict';
    // Everything here is pretend. Nothing runs on the server.
    var DATA = @json($termData);
    var out = document.getElementById('out');
    var input = document.getElementById('cmd');
    var history = [];
    var hIndex = 0;

    // print([['text', 'class'], ...]) or print('plain text')
    function print(parts) {
        var line = document.createElement('p');
        line.className = 'fun-term__line';
        (typeof parts === 'string' ? [[parts]] : parts).forEach(function (p) {
            var el;
            if (p[2]) {
                el = document.createElement('a');
                el.href = p[2];
                if (/^https?:/.test(p[2])) { el.target = '_blank'; el.rel = 'noopener'; }
            } else {
                el = document.createElement('span');
            }
            el.textContent = p[0];
            if (p[1]) el.className = 'fun-term__' + p[1];
            line.appendChild(el);
        });
        out.appendChild(line);
    }
    function blank() { print(' '); }

    var FILES = ['about.txt', 'projects/', 'now.txt', 'contact.txt', '.secrets'];

    var COMMANDS = {
        help: function () {
            print([['Commands you can try:', 'sig']]);
            [
                ['whoami', 'who you are, apparently'],
                ['about', 'who I am'],
                ['projects', 'things I have built'],
                ['stack', 'tools I use'],
                ['now', 'what I am up to'],
                ['contact', 'how to reach me'],
                ['deploy', 'when this site last shipped'],
                ['capri', 'say hi to my AI'],
                ['ls / cat', 'look around'],
                ['theme', 'flip light and dark'],
                ['clear', 'clean the screen'],
                ['exit', 'back to the website']
            ].forEach(function (c) {
                print([['  ' + (c[0] + '            ').slice(0, 12), 'prompt'], [c[1], 'dim']]);
            });
        },
        whoami: function () { print('guest. Curious enough to find a hidden terminal, so: a developer, probably.'); },
        about: function () {
            print('Izwan Salim. Web developer at Loki, an ad agency in Malaysia.');
            print('I build campaign sites, web apps and AI-powered experiences, mostly with Laravel.');
        },
        projects: function () {
            print([['Selected work', 'sig']]);
            print('  • AI food recommendation kiosk for a shopping mall food hall');
            print('  • Mood-based food recommendation web app');
            print('  • Bulk email marketing platform, built in Laravel');
            print('  • Live ring engraving preview for jewellery e-commerce');
            print('  • Capri, a self-hosted AI assistant (yes, that one)');
            print([['Full case studies on the ', 'dim'], ['homepage', null, DATA.home], ['.', 'dim']]);
        },
        stack: function () {
            print('Laravel, PHP 8.4, MySQL, JavaScript, Tailwind, Vite');
            print('Nginx on Ubuntu, deployed by GitHub Actions');
        },
        now: function () { print([['Read it here: ', 'dim'], ['/now', null, DATA.now]]); },
        contact: function () {
            var c = DATA.contact;
            print([['email     ', 'prompt'], [c.email, null, 'mailto:' + c.email]]);
            print([['github    ', 'prompt'], [c.github, null, c.github]]);
            print([['linkedin  ', 'prompt'], [c.linkedin, null, c.linkedin]]);
        },
        deploy: function () {
            var d = DATA.deploy;
            if (!d) { print([['No deploy record yet.', 'dim']]); return; }
            print([['✔ ', 'ok'], ['Commit ' + d.sha + ', deployed ' + d.ago + '.']]);
            if (d.friday) print([['  It was a Friday. Nothing broke. Probably.', 'hot']]);
        },
        capri: function () {
            // She answers in person if she can (her line is printed by the capri:appear listener below).
            if (window.Capri && window.Capri.appear({ mode: 'pop', line: 'You rang, choom?' })) return;
            print([['capri> ', 'hot'], ['Yo, choom. I live on this server, but I only talk to Izwan.']]);
            print([['capri> ', 'hot'], ['Nice try poking around, though. Respect.']]);
        },
        ls: function () { print(FILES.join('   ')); },
        cat: function (args) {
            var f = (args[0] || '').replace(/^\.\//, '');
            if (!f) { print('cat: which file? Try ls.'); return; }
            if (f === 'about.txt') return COMMANDS.about();
            if (f === 'now.txt') return COMMANDS.now();
            if (f === 'contact.txt') return COMMANDS.contact();
            if (f === 'projects' || f === 'projects/') { print('cat: projects/: is a directory. Try: projects'); return; }
            if (f === '.secrets') { print([['Access denied. Capri has been notified. 👀', 'hot']]); return; }
            print('cat: ' + f + ': no such file');
        },
        theme: function () {
            var dark = document.documentElement.classList.toggle('dark');
            document.documentElement.dataset.theme = dark ? 'night' : 'day';
            try { localStorage.setItem('fun-theme', dark ? 'dark' : 'light'); } catch (e) {}
            print('Switched to ' + (dark ? 'Night City' : 'daylight') + ' mode.');
        },
        date: function () { print(new Date().toString()); },
        echo: function (args) { print(args.join(' ')); },
        history: function () { history.forEach(function (h, i) { print('  ' + (i + 1) + '  ' + h); }); },
        sudo: function () { print([['Nice try, choom. This incident will be reported.', 'hot']]); },
        rm: function (args) {
            if (args.join(' ').indexOf('-rf') !== -1) {
                print([['Deleting everything…', 'hot']]);
                setTimeout(function () { print('Just kidding. This terminal is fake. Your secrets are safe and so are mine.'); scroll(); }, 900);
            } else {
                print('rm: permission denied');
            }
        },
        git: function (args) {
            if (args[0] === 'push') {
                var d = new Date();
                if (d.getDay() === 5) print([['It is Friday. Step away from the keyboard.', 'hot']]);
                else print([['Pushed. ', 'ok'], ['(Not really. But the real site deploys itself on every push.)', 'dim']]);
            } else {
                print('git: try git push');
            }
        },
        clear: function () { out.innerHTML = ''; },
        exit: function () { print('Logging out…'); setTimeout(function () { location.href = DATA.home; }, 500); }
    };
    COMMANDS.home = COMMANDS.exit;
    COMMANDS.dir = COMMANDS.ls;

    function scroll() { window.scrollTo(0, document.body.scrollHeight); }

    function run(raw) {
        var line = raw.trim();
        print([['guest@izwansalim:~$ ', 'prompt'], [line]]);
        if (!line) return;
        history.push(line);
        hIndex = history.length;
        var parts = line.split(/\s+/);
        var name = parts[0].toLowerCase();
        var fn = COMMANDS[name];
        if (fn) fn(parts.slice(1));
        else print(name + ': command not found. Type help.');
    }

    document.getElementById('form').addEventListener('submit', function (e) {
        e.preventDefault();
        run(input.value);
        input.value = '';
        scroll();
    });

    input.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowUp' && hIndex > 0) {
            e.preventDefault(); input.value = history[--hIndex];
        } else if (e.key === 'ArrowDown') {
            e.preventDefault();
            hIndex = Math.min(hIndex + 1, history.length);
            input.value = history[hIndex] || '';
        } else if (e.key === 'Tab') {
            e.preventDefault();
            var v = input.value.toLowerCase();
            var match = Object.keys(COMMANDS).filter(function (c) { return v && c.indexOf(v) === 0; });
            if (match.length === 1) input.value = match[0] + ' ';
        }
    });

    document.getElementById('term').addEventListener('click', function () {
        if (!window.getSelection().toString()) input.focus();
    });

    /* ---------- Capri haunts the terminal ---------- */
    // She lives here, so she always turns up at least once (read by the cameo script, which loads after this).
    window.CAPRI_CONFIG = { chance: 1, first: [6000, 15000], every: [40000, 80000], max: 4 };
    var term = document.getElementById('term');
    var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function glitch() {
        if (calm) return;
        term.classList.remove('capri-term-glitch');
        void term.offsetWidth; // restart the animation
        term.classList.add('capri-term-glitch');
        setTimeout(function () { term.classList.remove('capri-term-glitch'); }, 360);
    }
    document.addEventListener('capri:appear', function (e) {
        glitch();
        setTimeout(function () {
            print([['capri> ', 'hot'], [e.detail.line]]);
            scroll();
        }, 200);
    });
    // Small flickers now and then, even when she doesn't show.
    (function flickerLater() {
        setTimeout(function () { if (!document.hidden) glitch(); flickerLater(); }, 25000 + Math.random() * 35000);
    })();

    print([['izwansalim.com terminal', 'sig'], [' (everything here is pretend, nothing runs on the server)', 'dim']]);
    print('Type help to see what you can do.');
    blank();
})();
</script>
@endsection
