<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\Category;
use App\Models\ConcernReport;
use App\Models\Event;
use App\Models\EventApplication;
use App\Models\EventType;
use App\Models\FeatureRequest;
use App\Models\Genre;
use App\Models\OrganizerProfile;
use App\Models\PerformerProfile;
use App\Models\Portfolio;
use App\Models\Specialty;
use App\Models\User;
use App\Observers\ActivityObserver;
use Illuminate\Pagination\Paginator;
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
        Paginator::useBootstrapFive();

        foreach ([
            User::class,
            ConcernReport::class,
            Event::class,
            Booking::class,
            PerformerProfile::class,
            OrganizerProfile::class,
            Portfolio::class,
            EventApplication::class,
            FeatureRequest::class,
            Category::class,
            EventType::class,
            Genre::class,
            Specialty::class,
        ] as $model) {
            $model::observe(ActivityObserver::class);
        }
    }
}
