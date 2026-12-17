<?php

namespace App\Support;

use Illuminate\Support\Str;

/** An anonymous, long-lived id per browser (cookie cm_vid), used only for the frontend analytics. */
class Visitor
{
    public const COOKIE = 'cm_vid';
    public const ATTRIBUTE = 'visitor_id';

    public static function id(): ?string
    {
        return request()->attributes->get(self::ATTRIBUTE);
    }

    public static function valid(mixed $value): bool
    {
        return is_string($value) && Str::isUuid($value);
    }
}
