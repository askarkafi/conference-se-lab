<?php

namespace App\Providers;

use App\Modules\Conference\Application\ConferencePolicy;
use App\Modules\Conference\Infrastructure\Conference;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Conference::class, ConferencePolicy::class);
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)->by($request->ip() ?? 'local'));
    }
}
