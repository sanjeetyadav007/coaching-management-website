<?php

namespace App\Providers;

use App\Models\AppNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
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
        // Belt-and-braces with trustProxies: every URL the app generates
        // (asset links, redirects, mail links) must be https in production,
        // or browsers block the http:// assets as mixed content.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Top navigation notification dropdown (all authenticated pages).
        View::composer('layouts.partials.topnav', function ($view) {
            $user = Auth::user();

            if (! $user) {
                $view->with('topNotifications', collect());
                $view->with('unreadNotificationsCount', 0);

                return;
            }

            $notifications = AppNotification::where('user_id', $user->id)
                ->latest()
                ->limit(5)
                ->get();

            $view->with('topNotifications', $notifications);
            $view->with('unreadNotificationsCount', $notifications->whereNull('read_at')->count());
        });
    }
}
