<?php

namespace App\Http\Middleware;

use App\Support\Visitor;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class TrackVisitor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!\App\Support\FrontendAnalytics::enabled()) {
            return $next($request);
        }

        $id = $request->cookies->get(Visitor::COOKIE);
        if (!Visitor::valid($id)) {
            $id = (string) Str::uuid();
            Cookie::queue(Cookie::forever(Visitor::COOKIE, $id, httpOnly: true));
        }
        $request->attributes->set(Visitor::ATTRIBUTE, $id);

        return $next($request);
    }
}
