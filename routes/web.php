<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;
use \App\Http\Controllers;

Route::get('/', [\App\Http\Controllers\HomeController::class, 'index'])->name('home');

// The crown next to the logo switches between the classic and the Gem-Prime's Cut frontend.
Route::get('frontend/{mode}', function (string $mode) {
    $back = url()->previous();
    // Livewire requests can leave their own endpoint as the previous URL.
    $target = str_contains($back, '/livewire/') ? route('home') : $back;

    \App\Support\FrontendAnalytics::recordSwitch(request(), $mode);

    return redirect()->to($target)
        ->withCookie(cookie()->forever(\App\Support\Frontend::COOKIE, $mode, httpOnly: true));
})->whereIn('mode', \App\Support\Frontend::MODES)->name('frontend.switch');

// Keeps the frontend usage stats (time on each frontend) alive; sent with navigator.sendBeacon.
Route::post('analytics/heartbeat', [\App\Http\Controllers\FrontendAnalyticsController::class, 'heartbeat'])
    ->middleware('throttle:30,1')
    ->name('analytics.heartbeat');

Route::get('movies', function () {
    $status = request('status');
    $sort   = request('sort', 'title');
    $genre  = request('genre');

    $query = \App\Models\Movie::with('reviews');
    if (in_array($status, ['watchlist', 'watching', 'watched'])) {
        $query->where('status', $status);
    }
    $movies = $query->get();
    if (in_array($genre, \App\Models\Movie::GENRES, true)) {
        // Filtered in PHP: MariaDB's JSON_CONTAINS misses a genre stored with other escaping.
        $movies = $movies->filter(fn ($m) => $m->hasGenre($genre));
    }

    $movies = match($sort) {
        'media' => $movies->sortByDesc(
            fn($m) => $m->reviews->avg('rating') ?? -1
        ),
        'mediana' => $movies->sortByDesc(function ($m) {
            $r = $m->reviews->pluck('rating')->sort()->values();
            if ($r->isEmpty()) return -1;
            $c = $r->count(); $mid = (int)($c / 2);
            return $c % 2 === 0 ? ($r[$mid - 1] + $r[$mid]) / 2 : $r[$mid];
        }),
        'moda' => $movies->sortByDesc(
            fn($m) => $m->reviews->isEmpty() ? -1
                : $m->modalRatings()[0]
        ),
        default => $movies->sortBy(fn ($m) => $m->sort_title, SORT_NATURAL),
    };

    return view('movies.index', [
        'movies'        => $movies->values(),
        'currentStatus' => $status,
        'currentSort'   => $sort,
        'currentGenre'  => $genre,
    ]);
})->name('movies.index');

Route::get('movies/{movie:slug}', [\App\Http\Controllers\MovieController::class, 'show'])->name('movies.show');
Route::patch('movies/{movie:slug}/status', [\App\Http\Controllers\MovieController::class, 'updateStatus'])->name('movies.updateStatus');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('reviews/{movie:slug}/{user:username}', function ($movie, $username) {
    return redirect()->route('movies.show', ['movie' => $movie])->withFragment('review-' . rawurlencode($username));
})->name('reviews.movie.user.show');

Route::get('user/{user:username}', [\App\Http\Controllers\UserController::class, 'show'])->name('users.show');

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::post('reviews', [\App\Http\Controllers\ReviewController::class, 'store'])->name('reviews.store');
    Route::put('reviews/{review}', [\App\Http\Controllers\ReviewController::class, 'update'])->name('reviews.update');

    Route::get('wheel', \App\Livewire\Wheel::class)->name('wheel');

    // Auth-gated: the page embeds the Neko password, so it must never be public.
    Route::get('neko', [\App\Http\Controllers\NekoController::class, 'index'])->name('neko');

    // Admin-only (checked in the controller): resets the shared Neko room for
    // everyone. Throttled so a double-click can't hammer the Neko host.
    Route::post('neko/reload', [\App\Http\Controllers\NekoController::class, 'reload'])
        ->middleware('throttle:10,1')
        ->name('neko.reload');

    // Admin-only (checked in the controller): classic vs Gem-Prime's Cut usage.
    Route::get('admin/frontends', [\App\Http\Controllers\FrontendAnalyticsController::class, 'index'])
        ->name('admin.frontends');

    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');
});

if (config('studio.enabled') && app()->environment('local')) {
    require __DIR__.'/studio.php';
}

require __DIR__.'/auth.php';
