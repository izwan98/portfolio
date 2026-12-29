@extends('house-ledger.layout')

@section('title', 'Sign in · House Ledger')

@section('content')
    <main class="pt-16">
        <h1 class="text-2xl font-semibold tracking-tight">House Ledger</h1>
        <p class="mt-1 text-sm text-ink/60">Sign in to see this month.</p>

        <form method="POST" action="{{ route('house-ledger.login') }}" class="mt-8 space-y-4">
            @csrf

            <label class="block">
                <span class="text-sm font-medium">Email</span>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="mt-1 block h-12 w-full rounded-xl border border-ink/15 bg-white px-3 text-base outline-none focus:border-ink/50">
            </label>

            <label class="block">
                <span class="text-sm font-medium">Password</span>
                <input type="password" name="password" required autocomplete="current-password"
                       class="mt-1 block h-12 w-full rounded-xl border border-ink/15 bg-white px-3 text-base outline-none focus:border-ink/50">
            </label>

            @error('email')
                <p class="text-sm text-red-700" role="alert">{{ $message }}</p>
            @enderror

            <button class="h-12 w-full rounded-xl bg-ink text-base font-semibold text-white active:opacity-80">Sign in</button>
        </form>
    </main>
@endsection
