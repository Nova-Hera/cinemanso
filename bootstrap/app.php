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

        // Read while the view paths are chosen, before the cookie middleware runs.
        $middleware->encryptCookies(except: [\App\Support\Frontend::COOKIE]);

        // Anonymous browser id for the frontend usage stats.
        $middleware->web(append: [\App\Http\Middleware\TrackVisitor::class]);

        // The heartbeat goes out with navigator.sendBeacon, which cannot send the CSRF header.
        // It only adds time to the sender's own stats, and SameSite cookies keep other sites out.
        $middleware->validateCsrfTokens(except: ['analytics/heartbeat']);

        // The app runs behind Caddy (and Cloudflare), so trust X-Forwarded-* to generate https URLs.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
