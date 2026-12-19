<?php

namespace App\Providers;

use App\Modules\Conference\Application\ConferencePolicy;
use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Review\Application\ReviewWorkflow;
use App\Modules\Submission\Contracts\PaperWithdrawn;
use App\Modules\Conference\Contracts\ReviewMinimumChanging;
use Illuminate\Support\Facades\Event;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(PaperWithdrawn::class, [ReviewWorkflow::class, 'withdrawn']);
        Event::listen(ReviewMinimumChanging::class,[ReviewWorkflow::class,'guardMinimum']);
        Gate::policy(Conference::class, ConferencePolicy::class);
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)->by($request->ip() ?? 'local'));
    }
}
