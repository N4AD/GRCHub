<?php

namespace App\Providers;

use App\Models\Report;
use App\Support\Grc;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Application services use Laravel's automatic dependency injection.
    }

    public function boot(): void
    {
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(Str::lower(is_string($request->input('email')) ? trim($request->input('email')) : '').'|'.$request->ip()),
            Limit::perMinute(20)->by('login-ip|'.$request->ip()),
        ]);

        View::composer('layouts.app', function (ViewInstance $view): void {
            $user = auth()->user();
            if (! $user) {
                $view->with('navCounts', ['total' => 0, 'review' => 0, 'active' => 0, 'overdue' => 0]);

                return;
            }

            $query = Report::query()->visibleTo($user);
            $view->with('navCounts', [
                'total' => (clone $query)->count(),
                'review' => (clone $query)->whereIn('status', ['new', 'review'])->count(),
                'active' => (clone $query)->whereNotIn('status', Grc::DONE_STATUSES)->count(),
                'overdue' => (clone $query)->whereNotIn('status', Grc::DONE_STATUSES)->whereDate('due_date', '<', today())->count(),
            ]);
        });
    }
}
