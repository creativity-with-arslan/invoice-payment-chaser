<?php

namespace App\Jobs\Middleware;

use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Closure;
use Illuminate\Support\Facades\App;
use Spatie\Permission\PermissionRegistrar;

class SetWorkspaceContext
{
    public function __construct(
        protected int $workspaceId
    ) {}

    public function handle(object $job, Closure $next): mixed
    {
        $workspace = Workspace::query()->findOrFail($this->workspaceId);

        $currentWorkspace = App::make(CurrentWorkspace::class);
        $permissionRegistrar = App::make(PermissionRegistrar::class);

        $currentWorkspace->set($workspace);
        $permissionRegistrar->setPermissionsTeamId($workspace->id);

        try {
            return $next($job);
        } finally {
            $permissionRegistrar->setPermissionsTeamId(null);
            $currentWorkspace->clear();
        }
    }
}
