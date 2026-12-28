<?php

namespace App\Providers;

use App\Modules\Attendance\Application\AttendanceService;
use App\Modules\Publication\Application\Publishing;
use Illuminate\Support\Facades\View;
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
        View::composer('registration.index', function ($view): void {
            $view->with('certificates', app(AttendanceService::class)
                ->history(auth()->id(), $view->getData()['conference']));
        });
        View::composer('papers.show', function ($view): void {
            $data = $view->getData();
            $view->with('consent', count($data['finalVersions']) > 0
                ? app(Publishing::class)->currentConsent(auth()->id(), $data['paper']->id)
                : null);
        });
        Gate::policy(Conference::class, ConferencePolicy::class);
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)->by($request->ip() ?? 'local'));
    }
}
