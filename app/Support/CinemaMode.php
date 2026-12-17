<?php

namespace App\Support;

use Illuminate\View\View;

final class CinemaMode
{
    public static function classic(): bool
    {
        return !Frontend::gpc();
    }

    /** Swap only presentation, including Volt's rendered view, never its PHP actions. */
    public function create(View $view): void
    {
        if (!self::classic() || request()->routeIs('studio.index')) {
            return;
        }

        $root = str_replace('\\', '/', resource_path('views')).'/';
        $path = str_replace('\\', '/', $view->getPath());
        if (!str_starts_with($path, $root) || !str_ends_with($path, '.blade.php')) {
            return;
        }

        $classic = Frontend::classicViewPath().'/'.substr($path, strlen($root));
        if (is_file($classic)) {
            $view->setPath($classic);
        }
    }
}
