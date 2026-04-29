<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Session;

class ViewServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Share user data with all views, but don't override if already set by controller
        View::composer('*', function ($view) {
            if (Session::has('user') && !$view->offsetExists('user')) {
                $view->with('user', Session::get('user'));
            }
        });
    }
}
