<?php

namespace App\Listeners;

use App\Events\WorkspaceCreated;
use App\Services\WorkspaceRoleService;

class EnsureWorkspaceRoles
{
    public function __construct(
        private readonly WorkspaceRoleService $workspaceRoleService
    ) {}

    public function handle(WorkspaceCreated $event): void
    {
        $this->workspaceRoleService->ensureFor(
            $event->workspace
        );
    }
}
