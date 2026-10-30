@extends('layouts.fun')

@section('title', 'Page not found · Izwan Salim')

@section('content')
<div class="fun-404">
    <p class="fun-404__code" aria-hidden="true">404</p>
    <h1 class="fun-404__title">This page got pushed on a Friday.</h1>
    <p>
        There's nothing at <code>/{{ ltrim(request()->path(), '/') }}</code>.
        It may have moved, or the link has a typo.
    </p>

    <div class="fun-404__actions">
        <a href="{{ url('/') }}" class="fun-btn">Go to the homepage</a>
        <a href="{{ route('terminal') }}">Or open the terminal</a>
    </div>
</div>
@endsection
