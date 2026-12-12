<?php

namespace App\Support;

use Carbon\CarbonInterface;

class ChristmasTheme
{
    // o site é usado no brasil, então a virada de data segue o horário de brasília
    public const TIMEZONE = 'America/Sao_Paulo';

    /**
     * "auto" liga de 1 de dezembro a 6 de janeiro; "on" e "off" forçam.
     */
    public static function active(?CarbonInterface $now = null): bool
    {
        $mode = config('app.christmas_theme', 'auto');

        if ($mode === 'on') {
            return true;
        }

        if ($mode === 'off') {
            return false;
        }

        $now = ($now ?? now())->copy()->setTimezone(self::TIMEZONE);

        return $now->month === 12 || ($now->month === 1 && $now->day <= 6);
    }
}
