<?php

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
        $middleware->prepend(\App\Http\Middleware\ProtectStudio::class);

        // Keep the public preference compatible with main. No account data is stored in it.
        $middleware->encryptCookies(except: [\App\Support\Frontend::COOKIE]);

        // Anonymous browser id for the frontend usage stats.
        $middleware->web(append: [\App\Http\Middleware\TrackVisitor::class]);

        // The app runs behind Caddy (and Cloudflare), so trust X-Forwarded-* to generate https URLs.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
