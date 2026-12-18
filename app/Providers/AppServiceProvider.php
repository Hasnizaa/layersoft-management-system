<?php

namespace App\Providers;

use App\Services\NavigationBadgeService;
use App\Services\NotificationPreferenceService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One instance per request so notification preferences are cached
        // for the duration of a single request only.
        $this->app->scoped(NotificationPreferenceService::class);
        $this->app->scoped(NavigationBadgeService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
