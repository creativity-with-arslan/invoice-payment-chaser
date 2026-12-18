<?php

namespace App\Providers;

use App\Events\WorkspaceCreated;
use App\Listeners\EnsureWorkspaceRoles;
use App\Listeners\UpdateInvoiceEmailLog;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Workspace;
use App\Policies\ClientPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\WorkspacePolicy;
use App\Support\CurrentWorkspace;
use Illuminate\Mail\Events\MessageSent;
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
        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(Client::class, ClientPolicy::class);
        Gate::policy(Workspace::class, WorkspacePolicy::class);

        Event::listen(
            WorkspaceCreated::class,
            EnsureWorkspaceRoles::class
        );

        Event::listen(
            MessageSent::class,
            UpdateInvoiceEmailLog::class
        );
    }
}