<?php

namespace App\Providers;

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
        \Illuminate\Support\Facades\View::composer('*', function ($view) {
            $settings = \App\Models\Setting::values();

            $view->with([
                'siteName' => $settings['site_name'] ?? 'StandUp',
                'siteLogo' => $settings['logo'] ?? null,
                'siteIcon' => $settings['favicon'] ?? null,
            ]);
        });
    }
}
