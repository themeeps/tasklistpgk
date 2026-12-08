<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // The sidebar lists the signed-in user's projects on every page.
        View::composer('layouts.app', function ($view) {
            $view->with('sidebarProjects', auth()->user()?->projects()->orderBy('name')->get() ?? collect());
        });
    }
}
