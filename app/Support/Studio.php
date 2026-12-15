<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class Studio
{
    // Read only while loading configuration. Never accept a database from a URL or a request.
    public static function requested(): bool
    {
        return env('APP_ENV') === 'local' && env('CINEMANSO_STUDIO', false) === true;
    }

    public static function active(): bool
    {
        return config('studio.enabled') === true
            && app()->environment('local')
            && !app()->configurationIsCached()
            && !app()->routesAreCached()
            && config('database.default') === 'studio'
            && config('database.connections.studio.driver') === 'sqlite'
            && config('database.connections.studio.database') === database_path('studio.sqlite')
            && !is_link(database_path('studio.sqlite'));
    }

    /** @return list<int> Only the sample account sees this scenario. */
    public static function excludedMovieIds(): array
    {
        return self::active() && auth()->id() === 1
            ? session('studio.excludedMovieIds', [])
            : [];
    }

    public static function asset(string $path): string
    {
        return self::active() ? url('studio/storage/'.ltrim($path, '/')) : asset('storage/'.$path);
    }

    public static function syncGuests(): void
    {
        if (!self::active() || auth()->id() !== 1 || session('studio.empty')) {
            return;
        }

        DB::table('wheel_votes')->upsert(
            collect([2, 3])->map(fn (int $id) => [
                'user_id' => $id, 'ready' => true, 'heartbeat_at' => now(),
            ])->all(),
            ['user_id'],
            ['ready', 'heartbeat_at']
        );
    }
}
