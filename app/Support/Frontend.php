<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Two frontends share one backend: "classic" (the original look, default) and "gpc"
 * (Gem-Prime's Cut, the test frontend). Classic views live in resources/views-classic
 * and override resources/views file by file; anything missing there falls through.
 */
class Frontend
{
    public const COOKIE = 'cm_frontend';
    public const MODES = ['classic', 'gpc'];

    private static ?string $mode = null;

    public static function detect(Request $request): string
    {
        // The cookie is excluded from encryption (bootstrap/app.php), so it can be read
        // before the middleware stack runs, when the view paths are being decided.
        $value = $request->cookies->get(self::COOKIE);
        if (!in_array($value, self::MODES, true)) {
            $value = config('app.frontend_default') === 'gpc' ? 'gpc' : 'classic';
        }

        return self::$mode = $value;
    }

    public static function mode(): string
    {
        return self::$mode ?? 'classic';
    }

    public static function gpc(): bool
    {
        return self::mode() === 'gpc';
    }

    public static function classicViewPath(): string
    {
        return resource_path('views-classic');
    }
}
