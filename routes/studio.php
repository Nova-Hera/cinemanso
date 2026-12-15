<?php

use App\Http\Controllers\StudioController;
use App\Support\Studio;
use Illuminate\Support\Facades\Route;

// Serve only the local preview clip. No public storage link is needed.
Route::get('/studio/audio/spin.mp3', function () {
    $file = storage_path('app/studio/audio/spin.mp3');
    abort_unless(Studio::active() && is_file($file) && !is_link($file), 404);

    return response()->file($file, [
        'Content-Type' => 'audio/mpeg',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->name('studio.spin');

// In studio, public uploads are served from a private sandbox without a public/storage symlink.
Route::get('/studio/storage/{folder}/{name}', [StudioController::class, 'image'])
    ->where('folder', 'profile-pictures|banners|review-images|posters')
    ->where('name', '[a-zA-Z0-9_-]+\.(?:jpg|png|jpeg|webp|gif|avif)')
    ->name('studio.image');

Route::prefix('studio')->name('studio.')->controller(StudioController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/login', 'login')->name('login');
    Route::post('/ready', 'ready')->name('ready');
    Route::post('/empty', 'emptyRoom')->name('empty');
    Route::post('/reset', 'reset')->name('reset');
});
