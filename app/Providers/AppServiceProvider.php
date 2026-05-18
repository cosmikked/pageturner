<?php

namespace App\Providers;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use App\Policies\BookPolicy;
use App\Policies\ReviewPolicy;
use App\Services\AdminTaskNotificationService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Auth\Access\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;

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
        RateLimiter::for('auth-strict', function (Request $request) {
            return Limit::perMinute((int) config('rate_limits.scopes.auth-strict.max_attempts', 10))
                ->by($request->user()?->getAuthIdentifier() ? 'user:'.$request->user()->getAuthIdentifier() : 'ip:'.$request->ip());
        });

        RateLimiter::for('public-catalog', function (Request $request) {
            return Limit::perMinute((int) config('rate_limits.scopes.public-catalog.max_attempts', 30))
                ->by($request->user()?->getAuthIdentifier() ? 'user:'.$request->user()->getAuthIdentifier() : 'ip:'.$request->ip());
        });

        Gate::policy(Book::class, BookPolicy::class);
        Gate::policy(Review::class, ReviewPolicy::class);

        Gate::define('view-admin-dashboard', function (User $user) {
            return $user->isAdmin();
        });

        Gate::define('view-cart', function(?User $user) {
            return !$user || !$user->isAdmin() ? Response::allow() : Response::denyWithStatus(404);
        });

        View::composer('layouts.admin', function ($view) {
            $user = auth()->user();

            if (! $user instanceof User || ! $user->isAdmin()) {
                $view->with('adminNotificationFeed', null);

                return;
            }

            $view->with('adminNotificationFeed', array_merge(
                app(AdminTaskNotificationService::class)->feedForUser($user, 12),
                [
                    'fetch_url' => route('admin.notifications.index'),
                    'mark_all_read_url' => route('admin.notifications.read-all'),
                ],
            ));
        });
    }
}
