<?php

use App\Http\Middleware\EnsureStoreAccess;
use App\Http\Middleware\EnsureUserRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Railway terminates HTTPS at its reverse proxy. Trust its forwarded
        // headers so Laravel generates HTTPS URLs for Vite assets and links.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => EnsureUserRole::class,
            'store.access' => EnsureStoreAccess::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'api/duitku/callback',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
