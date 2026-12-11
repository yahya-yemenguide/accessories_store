<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Keep the standard view directory first; recognize the legacy error
        // templates as a fallback if the hosting copy has not been moved yet.
        if (is_dir(resource_path('errors'))) {
            $paths = (array) config('view.paths', [resource_path('views')]);
            config(['view.paths' => array_values(array_unique([
                ...$paths,
                resource_path('views'),
                resource_path(),
            ]))]);
        }
    }

    public function boot(): void
    {
        // Also support the unnamespaced errors.royal include in legacy views.
        if (is_dir(resource_path('errors'))) {
            View::addLocation(resource_path());
        }
    }
}
