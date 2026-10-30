@extends('layouts.fun')

@section('title', 'Now · Izwan Salim')
@section('description', 'What Izwan Salim is working on and learning right now.')

@section('content')
{{-- ✏️ EDIT ME: update this page whenever your focus changes --}}
@php($updated = '30 October 2026')
<article class="fun-now">
    <h1>Now</h1>
    <p class="fun-now__updated">What I'm focused on at the moment. Updated {{ $updated }}, from Malaysia.</p>

    <section>
        <h2>At work</h2>
        <ul>
            <li>Building campaign sites and web apps for clients at Loki, mostly in Laravel.</li>
            <li>Working on AI-powered experiences, like interactive kiosks and recommendation apps.</li>
        </ul>
    </section>

    <section>
        <h2>On the side</h2>
        <ul>
            <li>Running this site on my own server, with automatic deploys from GitHub.</li>
            <li>Building Capri, a self-hosted AI assistant that lives in my Discord.</li>
        </ul>
    </section>

    <section>
        <h2>Learning</h2>
        <ul>
            <li>Linux server admin: Nginx, security hardening, systemd.</li>
            <li>AI agents, and which free model APIs are actually usable.</li>
        </ul>
    </section>

    <p class="fun-now__note">
        This is a <a href="https://nownownow.com/about" rel="noopener">now page</a>.
        If you're reading it much later, I'm probably doing something else.
    </p>
</article>
@endsection
