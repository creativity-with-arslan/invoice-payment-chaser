<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;

class WorkspacePolicy
{
    public function delete(User $user, Workspace $workspace): bool
    {
        return (int) $workspace->owner_id === (int) $user->id
            && $user->can('workspace.delete');
    }
}
