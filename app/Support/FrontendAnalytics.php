<?php

namespace App\Support;

use App\Models\FrontendEvent;
use App\Models\FrontendStint;
use App\Models\FrontendSwitch;
use Illuminate\Http\Request;
use Throwable;

/**
 * Records how people use each frontend: stints (continuous time on one frontend, kept alive by
 * a JS heartbeat while the tab is visible and in use), crown switches and a few key actions.
 * Analytics never break a page: every write is wrapped and only reported.
 */
class FrontendAnalytics
{
    public const BEAT = 30;          // seconds between heartbeats (resources/js/frontend-analytics.js)
    public const IDLE_GAP = 30 * 60; // a longer silence ends the stint

    private const BOTS = '/bot|crawl|spider|slurp|headless|lighthouse|preview/i';
    private const MOBILE = '/Mobi|Android|iPhone|iPad|iPod/i';

    public static function enabled(): bool
    {
        return config('app.frontend_analytics') === true && !config('studio.enabled');
    }

    public static function heartbeat(Request $request, string $frontend, bool $pageView): void
    {
        if (!self::enabled()) {
            return;
        }
        $visitor = Visitor::id();
        if (!$visitor || preg_match(self::BOTS, (string) $request->userAgent())) {
            return;
        }

        self::safely(function () use ($request, $visitor, $frontend, $pageView) {
            $now = now();
            $stint = self::current($visitor);

            if ($stint && $stint->user_id === auth()->id() && $stint->frontend === $frontend
                && $stint->last_seen_at->diffInSeconds($now) <= self::IDLE_GAP) {
                $stint->active_seconds += (int) min(max($stint->last_seen_at->diffInSeconds($now), 0), self::BEAT);
            } else {
                $stint?->update(['ended_by' => 'idle']);
                $stint = self::start($request, $visitor, $frontend);
            }

            if ($pageView) {
                ++$stint->page_views;
            }
            $stint->last_seen_at = $now;
            $stint->save();
        });
    }

    public static function recordSwitch(Request $request, string $to, ?string $page = null): void
    {
        if (!self::enabled()) {
            return;
        }
        $visitor = Visitor::id();
        $from = Frontend::mode();
        if (!$visitor || $from === $to) {
            return;
        }

        self::safely(function () use ($request, $visitor, $from, $to, $page) {
            $stint = self::current($visitor);
            $seconds = $stint && $stint->user_id === auth()->id() && $stint->frontend === $from ? $stint->active_seconds : null;
            $stint?->update(['ended_by' => 'switch']);

            FrontendSwitch::create([
                'visitor_id'      => $visitor,
                'user_id'         => auth()->id(),
                'from'            => $from,
                'to'              => $to,
                'page'            => $page ? self::page($page) : null,
                'seconds_on_from' => $seconds,
            ]);

            self::start($request, $visitor, $to)->save();
        });
    }

    public static function event(string $type): void
    {
        if (!self::enabled() || !Visitor::id()) {
            return;
        }

        self::safely(fn () => FrontendEvent::create([
            'visitor_id' => Visitor::id(),
            'user_id'    => auth()->id(),
            'frontend'   => Frontend::mode(),
            'type'       => $type,
        ]));
    }

    /** The visitor's open stint, if any. */
    private static function current(string $visitor): ?FrontendStint
    {
        return FrontendStint::where('visitor_id', $visitor)->whereNull('ended_by')->latest('id')->first();
    }

    private static function start(Request $request, string $visitor, string $frontend): FrontendStint
    {
        return new FrontendStint([
            'visitor_id'     => $visitor,
            'user_id'        => auth()->id(),
            'frontend'       => $frontend,
            'is_mobile'      => (bool) preg_match(self::MOBILE, (string) $request->userAgent()),
            'started_at'     => now(),
            'last_seen_at'   => now(),
            'active_seconds' => 0,
            'page_views'     => 0,
        ]);
    }

    /** Route name of the page the crown was clicked on, so /movies/a and /movies/b group together. */
    private static function page(string $url): ?string
    {
        if (str_contains($url, '/livewire/')) {
            return null;
        }

        try {
            $route = app('router')->getRoutes()->match(Request::create($url));
            if ($route->getName()) {
                return $route->getName();
            }
        } catch (Throwable) {
            // not one of our routes
        }

        return null;
    }

    private static function safely(callable $write): void
    {
        try {
            $write();
        } catch (Throwable $e) {
            report($e);
        }
    }
}
