<?php

namespace App\Providers;

use App\Models\House;
use App\Models\Storefront;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Relations\Relation;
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
        Relation::enforceMorphMap([
            'house' => House::class,
            'vehicle' => Vehicle::class,
            'storefront' => Storefront::class,
        ]);
    }
}
