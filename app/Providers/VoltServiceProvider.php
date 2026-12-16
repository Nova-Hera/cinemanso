<?php

namespace App\Providers;

use App\Support\Frontend;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Volt\Volt;

class VoltServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $classic = Frontend::detect($this->app['request']) === 'classic';

        // Classic overrides come first, so their views and Volt components win;
        // in GPC mode the classic folder is left out entirely.
        if ($classic) {
            View::getFinder()->prependLocation(Frontend::classicViewPath());
        }

        Volt::mount(array_merge(
            $classic ? [Frontend::classicViewPath().'/livewire'] : [],
            [
                config('livewire.view_path', resource_path('views/livewire')),
                resource_path('views/pages'),
            ],
        ));
    }
}
