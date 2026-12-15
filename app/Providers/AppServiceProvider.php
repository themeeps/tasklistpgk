<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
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

        // Superadmins may do everything; for anyone else the policies decide.
        Gate::before(fn (User $user) => $user->isSuperadmin() ? true : null);

        // The user & role management pages.
        Gate::define('manage-users', fn (User $user) => $user->isSuperadmin());

        // The sidebar lists projects on every page: all of them for managers, otherwise the user's own
        // (plus, for supervisors, the rest under "Project lain").
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $projects = match (true) {
                $user === null => collect(),
                $user->role === UserRole::Manager => Project::orderByDesc('projects.id')->get(),
                default => $user->projects()->orderByDesc('projects.id')->get(),
            };
            // Supervisors also get "Project lain": projects they are not a member of.
            $others = $user?->role === UserRole::Supervisor
                ? Project::whereNotIn('id', $projects->modelKeys())->orderByDesc('projects.id')->get()
                : collect();

            $view->with(['sidebarProjects' => $projects, 'sidebarOtherProjects' => $others]);
        });
    }
}
