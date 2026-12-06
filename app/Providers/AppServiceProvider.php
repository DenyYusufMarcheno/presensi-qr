<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        if (config('app.env') !== 'testing' && env('FORCE_HTTPS', false)) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        RateLimiter::for('attendance', function (Request $request) {
            $userId = $request->user()?->getAuthIdentifier();

            return Limit::perMinute(6)->by(
                $userId === null ? 'ip:'.$request->ip() : 'user:'.$userId,
            );
        });
    }
}
