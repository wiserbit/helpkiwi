<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Analytics\AnalyticsEventRecorder;
use App\Services\Analytics\NullAnalyticsEventRecorder;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AnalyticsEventRecorder::class, NullAnalyticsEventRecorder::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        Gate::define('access-admin', fn (User $user): bool => (bool) $user->is_admin);

        RateLimiter::for('widget-chat', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        RateLimiter::for('widget-handoff', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('widget-rate', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        RateLimiter::for('demo-crawl', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('demo-chat', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });
    }
}
