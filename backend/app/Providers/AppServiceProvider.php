<?php

namespace App\Providers;

use App\Events\WorkspaceCreated;
use App\Listeners\EnsureWorkspaceRoles;
use App\Models\Client;
use App\Models\Workspace;
use App\Policies\ClientPolicy;
use App\Policies\WorkspacePolicy;
use App\Support\CurrentWorkspace;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CurrentWorkspace::class, function () {
            return new CurrentWorkspace();
        });
    }

    public function boot(): void
    {
        Event::listen(
            WorkspaceCreated::class,
            EnsureWorkspaceRoles::class
        );

        Gate::policy(Client::class, ClientPolicy::class);
        Gate::policy(Workspace::class, WorkspacePolicy::class);
    }
}
