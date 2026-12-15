<?php

namespace App\Providers;

use App\Models\Movie;
use App\Models\Series;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // {title} is a movie or a series, depending on the {type} before it.
        Route::bind('title', fn ($id, $route) => match ($route->parameter('type')) {
            'movies' => Movie::findOrFail($id),
            'series' => Series::findOrFail($id),
        });
    }
}
