<?php

namespace App\Support;

use Illuminate\Http\Request;

/** The preference is public and has no bearing on authentication or authorization. */
final class Frontend
{
    public const COOKIE = 'cm_frontend';
    public const PALETTE = 'cm_gpc_palette';
    public const MODES = ['classic', 'gpc'];

    public static function detect(Request $request): string
    {
        $mode = $request->cookie(self::COOKIE);
        if (in_array($mode, self::MODES, true)) {
            return $mode;
        }

        return config('app.frontend_default') === 'gpc' ? 'gpc' : 'classic';
    }

    public static function mode(): string
    {
        return self::detect(request());
    }

    public static function gpc(): bool
    {
        return self::mode() === 'gpc';
    }

    public static function emperor(): bool
    {
        return self::gpc() && request()->cookie(self::PALETTE) === 'emperor';
    }

    public static function classicViewPath(): string
    {
        return resource_path('views-classic');
    }
}
