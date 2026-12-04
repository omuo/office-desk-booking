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
        foreach ([\App\Models\Department::class, \App\Models\Profile::class, \App\Models\User::class, \App\Models\Setting::class, \App\Models\FloorPlan::class, \App\Models\Desk::class, \App\Models\Booking::class, \App\Models\DeskRelease::class, \App\Models\ClosedDay::class] as $model) {
            $model::observe(\App\Observers\AuditableObserver::class);
        }
    }
}
