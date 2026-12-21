<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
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

        // Monitor slow database queries (> 500ms) without logging sensitive bindings
        DB::whenQueryingForLongerThan(500, function ($connection, $event) {
            Log::warning('Slow DB query detected', [
                'connection' => $connection->getName(),
                'sql'        => $event->sql ?? 'cumulative',
                'time_ms'    => $event->time ?? null,
            ]);
        });

        if (app()->environment('production') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
