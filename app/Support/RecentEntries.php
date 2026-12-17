<?php

namespace App\Support;

use App\Models\Movie;
use App\Models\User;
use Illuminate\Support\Collection;

final class RecentEntries
{
    /** Resolve both kinds in two queries, preserving the order of the session. */
    public static function items(): Collection
    {
        if ($items = request()->attributes->get('cinemanso.recent')) {
            return $items;
        }

        $entries = collect(session('recent_items', []));
        $models = [
            'movie' => Movie::whereIn('id', $entries->where('type', 'movie')->pluck('id'))->get()->keyBy('id'),
            'user' => User::whereIn('id', $entries->where('type', 'user')->pluck('id'))->get()->keyBy('id'),
        ];

        $items = $entries->map(function ($entry) use ($models) {
            $model = $models[$entry['type']][$entry['id']] ?? null;

            return $model ? ['type' => $entry['type'], 'model' => $model] : null;
        })->filter()->values();
        request()->attributes->set('cinemanso.recent', $items);

        return $items;
    }
}
