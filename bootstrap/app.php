<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Kod Rahsia's API authenticates players by a token header, not the session.
        $middleware->validateCsrfTokens(except: ['kod-rahsia/api/*']);

        // House Ledger is the only part of the app with a login.
        $middleware->redirectTo(
            guests: fn () => route('house-ledger.login'),
            users: fn () => route('house-ledger.month.show'),
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
