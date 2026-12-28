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
        RateLimiter::for('api', function (Request $request): array|Limit {
            $apiKey = trim((string) $request->header('API-Key', ''));

            if ($apiKey !== '') {
                return [
                    Limit::perMinute(60)->by('api-key:'.hash('sha256', $apiKey)),
                    Limit::perMinute(120)->by('api-ip:'.$request->ip()),
                ];
            }

            return Limit::perMinute(30)->by('api-ip:'.$request->ip());
        });
    }
}
